<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataConfigurable\Model;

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
     * Install configurable products via import
     *
     * @param array $fixtures
     * @param array $galleryFixtures
     * @return void
     */
    public function install(array $fixtures, array $galleryFixtures = [])
    {
        // Set up gallery fixtures for parent product images
        if (!empty($galleryFixtures)) {
            $this->gallery->setFixtures($galleryFixtures);
        }

        // Collect all SKUs from fixtures for gallery installation
        $allSkus = [];
        $variantSkus = [];

        foreach ($fixtures as $fileName) {
            $resolvedFileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($resolvedFileName)) {
                $this->logger->error('Configurable product fixture not found: ' . $resolvedFileName);
                continue;
            }

            // Extract all SKUs before import
            $allSkus = array_merge($allSkus, $this->extractSkus($resolvedFileName));
            $variantSkus = array_merge($variantSkus, $this->extractVariantSkus($resolvedFileName));

            $this->importProducts($resolvedFileName);
        }

        // Install gallery images for all products after import
        if (!empty($galleryFixtures)) {
            $this->installGallery($allSkus, $variantSkus);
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
     * Extract the SKUs referenced as variants by any parent in the fixture
     *
     * Variants get a different image ordering than parents, because they are swapped
     * into the page by the swatch JS rather than browsed directly — see
     * Gallery::installVariant(). Read them from configurable_variations rather than
     * inferring from visibility, so the parent/variant split comes from one source.
     *
     * @param string $fileName
     * @return array
     */
    private function extractVariantSkus(string $fileName): array
    {
        $skus = [];
        $rows = $this->csvReader->getData($fileName);
        $header = array_shift($rows);

        $variationsIndex = array_search('configurable_variations', $header);

        if ($variationsIndex === false) {
            return $skus;
        }

        foreach ($rows as $row) {
            if (empty($row[$variationsIndex])) {
                continue;
            }

            // sku=variant-a,attr=Value|sku=variant-b,attr=Other
            foreach (explode('|', $row[$variationsIndex]) as $variation) {
                foreach (explode(',', $variation) as $pair) {
                    [$key, $value] = array_pad(explode('=', $pair, 2), 2, '');
                    if (trim($key) === 'sku' && trim($value) !== '') {
                        $skus[] = trim($value);
                    }
                }
            }
        }

        return $skus;
    }

    /**
     * Install gallery images for products
     *
     * @param array $skus
     * @param array $variantSkus SKUs that are swapped in by a swatch selection
     * @return void
     */
    private function installGallery(array $skus, array $variantSkus = []): void
    {
        $isVariant = array_flip($variantSkus);

        foreach ($skus as $sku) {
            try {
                $product = $this->productRepository->get($sku);
                if (isset($isVariant[$sku])) {
                    $this->gallery->installVariant($product);
                } else {
                    $this->gallery->install($product);
                }
            } catch (\Exception $e) {
                $this->logger->warning('Could not install gallery for ' . $sku . ': ' . $e->getMessage());
            }
        }
    }

    /**
     * Import products from CSV file
     *
     * The Import API manages its own transactions which can conflict with DataPatch transactions.
     * We record the transaction level before import and restore it afterward to prevent
     * "Asymmetric transaction rollback" errors.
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
                $this->logger->error('Import validation error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ', Column: ' . $error->getColumnName() . ')');
            }
            return;
        }

        $import->importSource();

        $errors = $import->getErrorAggregator()->getAllErrors();
        if (!empty($errors)) {
            foreach ($errors as $error) {
                $this->logger->error('Import error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ')');
            }
        }

        // Fix asymmetric transaction state if the Import API left transactions open or closed extras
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
