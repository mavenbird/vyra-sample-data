<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataGroupedProduct\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;
use Magento\ImportExport\Model\ImportFactory;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\Import\Source\CsvFactory;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Mavenbird\HyvaSampleDataCatalog\Model\Import\CsvRewriter;
use Mavenbird\HyvaSampleDataCatalog\Model\Product\Gallery;
use Magento\CatalogImportExport\Model\Import\Product\Type\AbstractType;
use Psr\Log\LoggerInterface;

class Product
{
    /**
     * @var \Magento\Framework\Setup\SampleData\FixtureManager
     */
    private $fixtureManager;

    /**
     * @var \Magento\Framework\File\Csv
     */
    private $csvReader;

    /**
     * @var ImportFactory
     */
    private $importFactory;

    /**
     * @var CsvFactory
     */
    private $csvSourceFactory;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var ResourceConnection
     */
    private $resourceConnection;

    /**
     * @var Gallery
     */
    private $gallery;

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var CsvRewriter
     */
    private $csvRewriter;

    /**
     * @param SampleDataContext $sampleDataContext
     * @param ImportFactory $importFactory
     * @param CsvFactory $csvSourceFactory
     * @param Filesystem $filesystem
     * @param LoggerInterface $logger
     * @param ResourceConnection $resourceConnection
     * @param Gallery $gallery
     * @param ProductRepositoryInterface $productRepository
     * @param CsvRewriter $csvRewriter
     */
    public function __construct(
        SampleDataContext $sampleDataContext,
        ImportFactory $importFactory,
        CsvFactory $csvSourceFactory,
        Filesystem $filesystem,
        LoggerInterface $logger,
        ResourceConnection $resourceConnection,
        Gallery $gallery,
        ProductRepositoryInterface $productRepository,
        CsvRewriter $csvRewriter
    ) {
        $this->fixtureManager = $sampleDataContext->getFixtureManager();
        $this->csvReader = $sampleDataContext->getCsvReader();
        $this->importFactory = $importFactory;
        $this->csvSourceFactory = $csvSourceFactory;
        $this->filesystem = $filesystem;
        $this->logger = $logger;
        $this->resourceConnection = $resourceConnection;
        $this->gallery = $gallery;
        $this->productRepository = $productRepository;
        $this->csvRewriter = $csvRewriter;
    }

    /**
     * Install grouped products via Import API
     *
     * Single CSV import: children listed first, then grouped parents. The Import API's
     * internal $newSku cache sees the children when processing grouped rows, so
     * associations are created correctly in one pass.
     *
     * @param array $fixtures Product fixture files (children + grouped parents in one CSV)
     * @param array $galleryFixtures Fixtures for product images
     * @return void
     */
    public function install(array $fixtures, array $galleryFixtures = [])
    {
        if (!empty($galleryFixtures)) {
            $this->gallery->setFixtures($galleryFixtures);
        }

        $allSkus = [];

        foreach ($fixtures as $fileName) {
            $resolvedFileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($resolvedFileName)) {
                $this->logger->error('Grouped product fixture not found: ' . $resolvedFileName);
                continue;
            }

            $this->ensureAttributeOptions($resolvedFileName);
            $allSkus = array_merge($allSkus, $this->extractSkus($resolvedFileName));
            $this->importProducts($resolvedFileName);
        }

        // Install gallery images for all products after import
        if (!empty($galleryFixtures)) {
            $this->installGallery($allSkus);
        }
    }

    /**
     * Extract all product SKUs from CSV file
     *
     * @param string $fileName
     * @return array
     */
    private function extractSkus(string $fileName): array
    {
        $skus = [];
        $rows = $this->csvReader->getData($fileName);
        $header = array_shift($rows);

        $skuIndex = array_search('sku', $header);
        if ($skuIndex === false) {
            return $skus;
        }

        foreach ($rows as $row) {
            if (!empty($row[$skuIndex])) {
                $skus[] = $row[$skuIndex];
            }
        }

        return $skus;
    }

    /**
     * Install gallery images for products
     *
     * @param array $skus
     * @return void
     */
    private function installGallery(array $skus): void
    {
        foreach ($skus as $sku) {
            try {
                $product = $this->productRepository->get($sku);
                $this->gallery->install($product);
            } catch (\Exception $e) {
                $this->logger->warning('Could not install gallery for ' . $sku . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Ensure all attribute options referenced in the CSV exist before import.
     *
     * @param string $fileName
     * @return void
     */
    private function ensureAttributeOptions(string $fileName): void
    {
        $rows = $this->csvReader->getData($fileName);
        $header = array_shift($rows);

        $attrIndex = array_search('additional_attributes', $header);
        if ($attrIndex === false) {
            return;
        }

        $valuesByAttribute = [];
        foreach ($rows as $row) {
            $attrsString = $row[$attrIndex] ?? '';
            if (empty($attrsString)) {
                continue;
            }
            foreach (explode(',', $attrsString) as $pair) {
                if (strpos($pair, '=') === false) {
                    continue;
                }
                [$code, $value] = explode('=', $pair, 2);
                $code = trim($code);
                $value = trim($value);
                if ($code === '' || $value === '') {
                    continue;
                }
                // Split pipe-separated values (multiselect attributes)
                foreach (explode('|', $value) as $singleValue) {
                    $singleValue = trim($singleValue);
                    if ($singleValue !== '') {
                        $valuesByAttribute[$code][$singleValue] = true;
                    }
                }
            }
        }

        $connection = $this->resourceConnection->getConnection();
        $attrTable = $connection->getTableName('eav_attribute');
        $optionTable = $connection->getTableName('eav_attribute_option');
        $optionValueTable = $connection->getTableName('eav_attribute_option_value');

        foreach ($valuesByAttribute as $attrCode => $values) {
            $attrRow = $connection->fetchRow(
                "SELECT attribute_id, frontend_input FROM {$attrTable}"
                . " WHERE attribute_code = :code AND entity_type_id = 4",
                [':code' => $attrCode]
            );
            if (!$attrRow || !in_array($attrRow['frontend_input'], ['select', 'multiselect'])) {
                continue;
            }
            $attributeId = (int)$attrRow['attribute_id'];

            $existing = $connection->fetchCol(
                "SELECT v.value FROM {$optionTable} o"
                . " JOIN {$optionValueTable} v ON o.option_id = v.option_id"
                . " WHERE o.attribute_id = :attr_id AND v.store_id = 0",
                [':attr_id' => $attributeId]
            );
            $existingMap = array_flip($existing);

            foreach (array_keys($values) as $optionValue) {
                if (isset($existingMap[$optionValue])) {
                    continue;
                }
                $connection->insert($optionTable, [
                    'attribute_id' => $attributeId,
                    'sort_order' => 0,
                ]);
                $optionId = (int)$connection->lastInsertId($optionTable);
                $connection->insert($optionValueTable, [
                    'option_id' => $optionId,
                    'store_id' => 0,
                    'value' => $optionValue,
                ]);
                $existingMap[$optionValue] = true;
            }
        }
    }

    /**
     * Import products from CSV file
     *
     * Uses BEHAVIOR_APPEND instead of BEHAVIOR_ADD_UPDATE to prevent the
     * LinkProcessor from deleting grouped associations. After the Grouped
     * type handler's saveData() creates catalog_product_link entries,
     * LinkProcessor::saveLinksData() runs and with ADD_UPDATE behavior
     * unconditionally deletes ALL links for every product in the batch
     * (no link_type_id filter), wiping out the just-created associations.
     *
     * @param string $fileName
     * @return void
     */
    private function importProducts(string $fileName)
    {
        $fileName = $this->csvRewriter->rewriteIfNeeded($fileName);

        $connection = $this->resourceConnection->getConnection();
        $transactionLevelBefore = $connection->getTransactionLevel();

        // Clear static import attribute cache to prevent __destruct() race condition.
        // AbstractType::__destruct() clears $commonAttributesCache. When multiple imports
        // run in the same PHP process (setup:upgrade), PHP's cyclic GC can destroy old type
        // handlers mid-initialization of the new import, wiping the freshly-populated cache.
        // Clearing caches first, then forcing GC, ensures old handlers' __destruct() is a
        // no-op — the caches they clear are already empty.
        AbstractType::$commonAttributesCache = [];
        AbstractType::$invAttributesCache = [];
        AbstractType::$attributeCodeToId = [];
        gc_collect_cycles();

        $import = $this->importFactory->create();

        $import->setData([
            'entity' => 'catalog_product',
            'behavior' => Import::BEHAVIOR_APPEND,
            'validation_strategy' => 'validation-stop-on-errors',
            'allowed_error_count' => 100,
            '_import_multiple_value_separator' => Import::DEFAULT_GLOBAL_MULTI_VALUE_SEPARATOR,
        ]);

        $directory = $this->filesystem->getDirectoryRead(DirectoryList::ROOT);
        $source = $this->csvSourceFactory->create([
            'file' => $fileName,
            'directory' => $directory
        ]);

        $validationResult = $import->validateSource($source);

        if (!$validationResult) {
            $errors = $import->getErrorAggregator()->getAllErrors();
            foreach ($errors as $error) {
                $this->logger->error('Grouped import validation error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ', Column: ' . $error->getColumnName() . ')');
            }
            return;
        }

        $import->importSource();

        $errors = $import->getErrorAggregator()->getAllErrors();
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->logger->error('Grouped import error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ')');
            }
        }

        $transactionLevelAfter = $connection->getTransactionLevel();
        while ($transactionLevelAfter > $transactionLevelBefore) {
            $connection->commit();
            $transactionLevelAfter--;
        }
        while ($transactionLevelAfter < $transactionLevelBefore) {
            $connection->beginTransaction();
            $transactionLevelAfter++;
        }
    }
}
