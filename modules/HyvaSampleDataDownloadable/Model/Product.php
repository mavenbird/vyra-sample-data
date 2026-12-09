<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataDownloadable\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;
use Magento\ImportExport\Model\ImportFactory;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\Import\Source\CsvFactory;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Mavenbird\HyvaSampleDataCatalog\Model\Import\CsvRewriter;
use Mavenbird\HyvaSampleDataDownloadable\Model\Product\Gallery;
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
     * Install downloadable products via Import API
     *
     * @param array $productFixtures
     * @param array $galleryFixtures
     * @param array $linkFixtures
     * @return void
     */
    public function install(array $productFixtures, array $galleryFixtures, array $linkFixtures = [])
    {
        if (!empty($galleryFixtures)) {
            $this->gallery->setFixtures($galleryFixtures);
        }

        $allSkus = [];

        foreach ($productFixtures as $fileName) {
            $resolvedFileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($resolvedFileName)) {
                $this->logger->error('Downloadable product fixture not found: ' . $resolvedFileName);
                continue;
            }

            $this->ensureAttributeOptions($resolvedFileName);
            $allSkus = array_merge($allSkus, $this->extractSkus($resolvedFileName));
            $this->importProducts($resolvedFileName);
        }

        // Fix stock status — Import API doesn't populate cataloginventory_stock_item
        // with correct is_in_stock for downloadable products
        $this->fixStockStatus($allSkus);

        // Install downloadable links via direct SQL after import
        // (fallback: skips products that already have links from import)
        if (!empty($linkFixtures)) {
            $this->installLinks($linkFixtures);
        }

        // Install gallery images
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
     * Fix stock status for downloadable products after import.
     *
     * The Import API doesn't correctly populate cataloginventory_stock_item
     * for downloadable products, leaving them invisible on the storefront.
     *
     * @param array $skus
     * @return void
     */
    private function fixStockStatus(array $skus): void
    {
        $connection = $this->resourceConnection->getConnection();
        $productTable = $connection->getTableName('catalog_product_entity');
        $stockTable = $connection->getTableName('cataloginventory_stock_item');

        foreach ($skus as $sku) {
            $productId = $connection->fetchOne(
                "SELECT entity_id FROM {$productTable} WHERE sku = :sku",
                [':sku' => $sku]
            );
            if (!$productId) {
                continue;
            }

            $connection->insertOnDuplicate($stockTable, [
                'product_id' => (int)$productId,
                'stock_id' => 1,
                'qty' => 9999,
                'is_in_stock' => 1,
                'manage_stock' => 0,
            ], ['qty', 'is_in_stock', 'manage_stock']);
        }
    }

    /**
     * Install downloadable links from links.csv via direct SQL
     *
     * Uses direct DB inserts (same pattern as Gallery.php) to avoid triggering
     * the staging system that intercepts $product->save().
     *
     * @param array $linkFixtures
     * @return void
     */
    private function installLinks(array $linkFixtures): void
    {
        $connection = $this->resourceConnection->getConnection();
        $linkTable = $connection->getTableName('downloadable_link');
        $titleTable = $connection->getTableName('downloadable_link_title');
        $priceTable = $connection->getTableName('downloadable_link_price');

        foreach ($linkFixtures as $fileName) {
            $resolvedFileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($resolvedFileName)) {
                continue;
            }

            $rows = $this->csvReader->getData($resolvedFileName);
            $header = array_shift($rows);

            foreach ($rows as $row) {
                $data = [];
                foreach ($row as $key => $value) {
                    $data[$header[$key]] = $value;
                }

                $sku = $data['sku'] ?? '';
                $title = $data['title'] ?? '';
                $file = $data['file'] ?? '';

                if (empty($sku) || empty($title) || empty($file)) {
                    continue;
                }

                try {
                    $product = $this->productRepository->get($sku);
                    $productId = (int)$product->getId();

                    // Check if link already exists for this product
                    $existingLink = $connection->fetchOne(
                        "SELECT link_id FROM {$linkTable} WHERE product_id = :product_id",
                        [':product_id' => $productId]
                    );

                    if ($existingLink) {
                        continue;
                    }

                    // Insert downloadable link
                    $connection->insert($linkTable, [
                        'product_id' => $productId,
                        'sort_order' => 0,
                        'number_of_downloads' => 0,
                        'is_shareable' => 2, // Use config
                        'link_url' => null,
                        'link_file' => $file,
                        'link_type' => 'file',
                        'sample_url' => null,
                        'sample_file' => null,
                        'sample_type' => null,
                    ]);

                    $linkId = (int)$connection->lastInsertId($linkTable);

                    // Insert link title (store_id 0 = default/admin)
                    $connection->insert($titleTable, [
                        'link_id' => $linkId,
                        'store_id' => 0,
                        'title' => $title,
                    ]);

                    // Insert link price (website_id 0 = all websites)
                    $connection->insert($priceTable, [
                        'link_id' => $linkId,
                        'website_id' => 0,
                        'price' => 0.0000,
                    ]);

                    // Set links_purchased_separately = 0 on the product
                    $product->getResource()->getConnection()->insertOnDuplicate(
                        $product->getResource()->getAttribute('links_purchased_separately')->getBackend()->getTable(),
                        [
                            'entity_id' => $productId,
                            'attribute_id' => $product->getResource()->getAttribute('links_purchased_separately')->getId(),
                            'store_id' => 0,
                            'value' => 0,
                        ],
                        ['value']
                    );
                } catch (\Exception $e) {
                    $this->logger->error(
                        'Failed to install downloadable link for ' . $sku . ': ' . $e->getMessage()
                    );
                }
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
            'behavior' => Import::BEHAVIOR_ADD_UPDATE,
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
                $this->logger->error('Downloadable import validation error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ', Column: ' . $error->getColumnName() . ')');
            }
            return;
        }

        $import->importSource();

        $errors = $import->getErrorAggregator()->getAllErrors();
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->logger->error('Downloadable import error: ' . $error->getErrorMessage() .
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
