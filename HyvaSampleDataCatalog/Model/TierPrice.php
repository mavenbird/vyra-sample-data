<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\SampleData\FixtureManager;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\ImportFactory;
use Magento\ImportExport\Model\Import\Source\CsvFactory;
use Magento\Framework\App\ResourceConnection;
use Mavenbird\HyvaSampleDataCatalog\Model\Import\CsvRewriter;
use Psr\Log\LoggerInterface;

/**
 * Install tier prices (quantity discounts) for Mavenbird sample data.
 *
 * Tier prices do NOT travel in products.csv. Magento imports them through a
 * separate `advanced_pricing` entity whose columns are sku,
 * tier_price_website, tier_price_customer_group, tier_price_qty, tier_price
 * and tier_price_value_type.
 *
 * Two things about that entity are easy to get wrong and fail silently:
 *
 * 1. It only writes on BEHAVIOR_APPEND or BEHAVIOR_REPLACE. With the
 *    BEHAVIOR_ADD_UPDATE every other Mavenbird product import uses,
 *    AdvancedPricing::saveAndReplaceAdvancedPrices() collects nothing and
 *    reports no error — the import "succeeds" and no tier price exists.
 *    APPEND is used here; it is safe because sample data is always created
 *    fresh and the catalog reset truncates catalog_product_entity_tier_price.
 *
 * 2. tier_price_value_type is 'Fixed' or 'Discount' — 'Discount' being the
 *    percentage form, stored in `percentage_value` rather than `value`.
 *    Anything else is treated as Fixed.
 *
 * Customer groups are resolved by CODE (`Wholesale`), not by id, so no
 * per-database id is baked into the fixture.
 *
 * tier_price_website must be a website CODE (`base`). Magento's
 * Validator\Website only accepts a real code or the exact string
 * "All Websites [<base currency>]" — the currency suffix comes from
 * getAllWebsitesValue(), so a bare "All Websites" is rejected and the
 * suffixed form would hardcode a currency. The file is passed through
 * CsvRewriter so `base` becomes the Mavenbird website in --keep-luma mode, exactly
 * as for the product CSVs.
 */
class TierPrice
{
    /**
     * @var FixtureManager
     */
    private FixtureManager $fixtureManager;

    /**
     * @var ImportFactory
     */
    private ImportFactory $importFactory;

    /**
     * @var CsvFactory
     */
    private CsvFactory $csvSourceFactory;

    /**
     * @var Filesystem
     */
    private Filesystem $filesystem;

    /**
     * @var ResourceConnection
     */
    private ResourceConnection $resourceConnection;

    /**
     * @var CsvRewriter
     */
    private CsvRewriter $csvRewriter;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param FixtureManager $fixtureManager
     * @param ImportFactory $importFactory
     * @param CsvFactory $csvSourceFactory
     * @param Filesystem $filesystem
     * @param ResourceConnection $resourceConnection
     * @param CsvRewriter $csvRewriter
     * @param LoggerInterface $logger
     */
    public function __construct(
        FixtureManager $fixtureManager,
        ImportFactory $importFactory,
        CsvFactory $csvSourceFactory,
        Filesystem $filesystem,
        ResourceConnection $resourceConnection,
        CsvRewriter $csvRewriter,
        LoggerInterface $logger
    ) {
        $this->fixtureManager = $fixtureManager;
        $this->importFactory = $importFactory;
        $this->csvSourceFactory = $csvSourceFactory;
        $this->filesystem = $filesystem;
        $this->resourceConnection = $resourceConnection;
        $this->csvRewriter = $csvRewriter;
        $this->logger = $logger;
    }

    /**
     * Import tier prices from the given fixtures.
     *
     * @param array $fixtures
     * @return void
     */
    public function install(array $fixtures): void
    {
        foreach ($fixtures as $fileName) {
            $resolvedFileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($resolvedFileName)) {
                $this->logger->error('Tier price fixture not found: ' . $resolvedFileName);
                continue;
            }
            $this->importTierPrices($resolvedFileName);
        }
    }

    /**
     * Run the advanced_pricing import for one file.
     *
     * @param string $fileName
     * @return void
     */
    private function importTierPrices(string $fileName): void
    {
        // Rewrites the website code when installing onto a separate website
        $fileName = $this->csvRewriter->rewriteIfNeeded($fileName);

        $connection = $this->resourceConnection->getConnection();
        $transactionLevelBefore = $connection->getTransactionLevel();

        $import = $this->importFactory->create();
        $import->setData([
            'entity' => 'advanced_pricing',
            // MUST be APPEND — see the class docblock. ADD_UPDATE writes nothing.
            'behavior' => Import::BEHAVIOR_APPEND,
            'validation_strategy' => 'validation-stop-on-errors',
            'allowed_error_count' => 0,
            '_import_multiple_value_separator' => Import::DEFAULT_GLOBAL_MULTI_VALUE_SEPARATOR,
        ]);

        $directory = $this->filesystem->getDirectoryRead(DirectoryList::ROOT);
        $source = $this->csvSourceFactory->create([
            'file' => $fileName,
            'directory' => $directory
        ]);

        if (!$import->validateSource($source)) {
            foreach ($import->getErrorAggregator()->getAllErrors() as $error) {
                $this->logger->error('Tier price import validation error: ' . $error->getErrorMessage() .
                    ' (Row: ' . $error->getRowNumber() . ', Column: ' . $error->getColumnName() . ')');
            }
            return;
        }

        $import->importSource();

        foreach ($import->getErrorAggregator()->getAllErrors() as $error) {
            $this->logger->error('Tier price import error: ' . $error->getErrorMessage() .
                ' (Row: ' . $error->getRowNumber() . ')');
        }

        // Restore transaction level in both directions — the Import API may
        // leave transactions open or close extras, conflicting with the
        // surrounding DataPatch transaction.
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
