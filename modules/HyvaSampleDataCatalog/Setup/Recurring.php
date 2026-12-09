<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup;

use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Schema-recurring cleanup and multi-website setup for catalog sample data.
 *
 * When the var/.mavenbird-sample-data-reset flag file exists, this class truncates all
 * product-related tables, removes custom categories/attributes/attribute sets,
 * and clears patch_list entries so that DataPatches re-run on the next
 * setup:upgrade invocation.
 *
 * When the var/mavenbird-sample-data-config.json file exists (--keep-luma mode),
 * this class creates a separate website/store/store-view with its own root
 * category and sets the current store so all subsequent DataPatches install
 * into the Mavenbird website instead of the default.
 *
 * Without either file this class exits immediately (two filesystem stats).
 */
class Recurring implements InstallSchemaInterface
{
    private const CONFIG_FILE = 'mavenbird-sample-data-config.json';

    private Filesystem $filesystem;
    private StoreManagerInterface $storeManager;
    private ReinitableConfigInterface $reinitableConfig;

    public function __construct(
        Filesystem $filesystem,
        StoreManagerInterface $storeManager,
        ReinitableConfigInterface $reinitableConfig,
    ) {
        $this->filesystem = $filesystem;
        $this->storeManager = $storeManager;
        $this->reinitableConfig = $reinitableConfig;
    }

    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        $varDir = $this->filesystem->getDirectoryRead(DirectoryList::VAR_DIR);

        if ($varDir->isExist('.mavenbird-sample-data-reset')) {
            $this->cleanDatabase($setup);
        }

        $config = $this->readConfig($varDir);
        if ($config !== null) {
            $this->setupMavenbirdWebsite($setup, $config);
        }
    }

    /**
     * Read the keep-luma config JSON, or return null if it doesn't exist.
     */
    private function readConfig(\Magento\Framework\Filesystem\Directory\ReadInterface $varDir): ?array
    {
        if (!$varDir->isExist(self::CONFIG_FILE)) {
            return null;
        }
        $json = $varDir->readFile(self::CONFIG_FILE);
        $config = json_decode($json, true);
        return is_array($config) ? $config : null;
    }

    /**
     * Create a separate Mavenbird website, store group, store view, and root category,
     * then set the current store so all subsequent DataPatches use it.
     */
    private function setupMavenbirdWebsite(SchemaSetupInterface $setup, array $config): void
    {
        $connection = $setup->getConnection();

        $websiteCode = $config['website_code'] ?? 'mavenbird_web';
        $storeCode = $config['store_code'] ?? 'mavenbird_store';
        $storeViewCode = $config['store_view_code'] ?? 'mavenbird';
        $rootCategoryName = $config['root_category_name'] ?? 'Mavenbird';

        // Create root category
        $rootCategoryId = $this->createRootCategory($setup, $rootCategoryName);

        // Create website
        $websiteTable = $setup->getTable('store_website');
        $websiteId = (int) $connection->fetchOne(
            "SELECT website_id FROM {$websiteTable} WHERE code = ?",
            [$websiteCode],
        );
        if (!$websiteId) {
            // Clear the default flag on the existing default website
            $connection->update($websiteTable, ['is_default' => 0], ['is_default = ?' => 1]);

            $connection->insert($websiteTable, [
                'code' => $websiteCode,
                'name' => 'Mavenbird',
                'sort_order' => 10,
                'default_group_id' => 0,
                'is_default' => 1,
            ]);
            $websiteId = (int) $connection->lastInsertId($websiteTable);
        }

        // Create store group
        $groupTable = $setup->getTable('store_group');
        $groupId = (int) $connection->fetchOne(
            "SELECT group_id FROM {$groupTable} WHERE code = ?",
            [$storeCode],
        );
        if (!$groupId) {
            $connection->insert($groupTable, [
                'website_id' => $websiteId,
                'name' => 'Mavenbird Store',
                'code' => $storeCode,
                'root_category_id' => $rootCategoryId,
                'default_store_id' => 0,
            ]);
            $groupId = (int) $connection->lastInsertId($groupTable);

            // Set default group on website
            $connection->update(
                $websiteTable,
                ['default_group_id' => $groupId],
                ['website_id = ?' => $websiteId],
            );
        }

        // Create store view
        $storeTable = $setup->getTable('store');
        $storeId = (int) $connection->fetchOne(
            "SELECT store_id FROM {$storeTable} WHERE code = ?",
            [$storeViewCode],
        );
        if (!$storeId) {
            $connection->insert($storeTable, [
                'code' => $storeViewCode,
                'website_id' => $websiteId,
                'group_id' => $groupId,
                'name' => 'Mavenbird Default Store View',
                'sort_order' => 0,
                'is_active' => 1,
            ]);
            $storeId = (int) $connection->lastInsertId($storeTable);

            // Set default store view on group
            $connection->update(
                $groupTable,
                ['default_store_id' => $storeId],
                ['group_id = ?' => $groupId],
            );
        }

        // Link the Mavenbird website to the default stock (MSI)
        $salesChannelTable = $setup->getTable('inventory_stock_sales_channel');
        $existingLink = $connection->fetchOne(
            "SELECT stock_id FROM {$salesChannelTable} WHERE type = 'website' AND code = ?",
            [$websiteCode],
        );
        if (!$existingLink) {
            $connection->insert($salesChannelTable, [
                'type' => 'website',
                'code' => $websiteCode,
                'stock_id' => 1,
            ]);
        }

        // Currency is intentionally left alone: prices in the fixtures are plain
        // numbers and display in the instance's own base/default currency.

        // Create SalesSequence tables and metadata for the new store.
        // Magento's SalesSequence module creates sequence_{entity}_{storeId} tables
        // when a store view is created through the Admin UI, but direct DB inserts
        // (like we do here) bypass that mechanism. Without these tables, order creation
        // fails with "str_replace(): Passing null to parameter #3" in Zend_Db_Adapter
        // because Sequence::getNextValue() tries to INSERT into a non-existent table.
        $this->createSalesSequences($setup, $storeId);

        // Create the per-store category/product index table for the new store.
        // Magento's flat/index tables are created per store view by the indexer,
        // but DataPatches (e.g. Wishlist) may query them before any reindex runs.
        $this->createCategoryProductIndexTable($setup, $storeId);

        // Reinitialise StoreManager so it picks up the new entities
        $this->storeManager->reinitStores();

        // Set current store so all subsequent DataPatches use the Mavenbird store
        $this->storeManager->setCurrentStore($storeViewCode);
    }

    /**
     * Create a root category for the Mavenbird store (sibling of "Default Category").
     *
     * Root categories have parent_id=1 (the invisible "Root Catalog").
     */
    private function createRootCategory(SchemaSetupInterface $setup, string $name): int
    {
        $connection = $setup->getConnection();
        $isCommerce = $this->isCommerce($setup);

        $categoryTable = $setup->getTable('catalog_category_entity');
        $entityIdColumn = $isCommerce ? 'row_id' : 'entity_id';

        // Check if root category already exists by name
        $varcharTable = $setup->getTable('catalog_category_entity_varchar');
        $categoryEntityTypeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_entity_type'), ['entity_type_id'])
                ->where('entity_type_code = ?', 'catalog_category'),
        );
        $nameAttributeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_attribute'), ['attribute_id'])
                ->where('entity_type_id = ?', $categoryEntityTypeId)
                ->where('attribute_code = ?', 'name'),
        );

        // Find existing root category with this name (parent_id=1)
        $existingId = (int) $connection->fetchOne(
            "SELECT ce.entity_id FROM {$categoryTable} ce"
            . " JOIN {$varcharTable} cv ON ce.{$entityIdColumn} = cv.{$entityIdColumn}"
            . " WHERE ce.parent_id = 1 AND cv.attribute_id = ? AND cv.store_id = 0 AND cv.value = ?",
            [$nameAttributeId, $name],
        );
        if ($existingId) {
            return $existingId;
        }

        // Determine next child position under Root Catalog (entity_id=1)
        $childCount = (int) $connection->fetchOne(
            "SELECT children_count FROM {$categoryTable} WHERE entity_id = 1",
        );

        if ($isCommerce) {
            // Commerce: use sequence table for entity_id
            $sequenceTable = $setup->getTable('sequence_catalog_category');
            $connection->insert($sequenceTable, []);
            $entityId = (int) $connection->lastInsertId($sequenceTable);

            $connection->insert($categoryTable, [
                'entity_id' => $entityId,
                'row_id' => $entityId,
                'created_in' => 1,
                'updated_in' => 2147483647,
                'attribute_set_id' => $this->getCategoryAttributeSetId($setup, $categoryEntityTypeId),
                'parent_id' => 1,
                'path' => '1/' . $entityId,
                'position' => $childCount + 1,
                'level' => 1,
                'children_count' => 0,
            ]);
        } else {
            $connection->insert($categoryTable, [
                'attribute_set_id' => $this->getCategoryAttributeSetId($setup, $categoryEntityTypeId),
                'parent_id' => 1,
                'path' => '1',  // Temporary, update after we know entity_id
                'position' => $childCount + 1,
                'level' => 1,
                'children_count' => 0,
            ]);
            $entityId = (int) $connection->lastInsertId($categoryTable);

            // Fix path to include the new entity_id
            $connection->update(
                $categoryTable,
                ['path' => '1/' . $entityId],
                ['entity_id = ?' => $entityId],
            );
        }

        // Update Root Catalog children_count
        $connection->update(
            $categoryTable,
            ['children_count' => $childCount + 1],
            ['entity_id = ?' => 1],
        );

        // Set essential EAV attributes
        $entityIdValue = $entityId;  // For Commerce, row_id = entity_id for new inserts

        $this->setCategoryVarcharAttribute($connection, $varcharTable, $entityIdColumn, $entityIdValue, $nameAttributeId, $name);

        $urlKeyAttributeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_attribute'), ['attribute_id'])
                ->where('entity_type_id = ?', $categoryEntityTypeId)
                ->where('attribute_code = ?', 'url_key'),
        );
        if ($urlKeyAttributeId) {
            $urlKey = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $name));
            $this->setCategoryVarcharAttribute($connection, $varcharTable, $entityIdColumn, $entityIdValue, $urlKeyAttributeId, $urlKey);
        }

        $intTable = $setup->getTable('catalog_category_entity_int');
        $isActiveAttributeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_attribute'), ['attribute_id'])
                ->where('entity_type_id = ?', $categoryEntityTypeId)
                ->where('attribute_code = ?', 'is_active'),
        );
        if ($isActiveAttributeId) {
            $connection->insertOnDuplicate(
                $intTable,
                [$entityIdColumn => $entityIdValue, 'attribute_id' => $isActiveAttributeId, 'store_id' => 0, 'value' => 1],
                ['value'],
            );
        }

        $includeInMenuAttributeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_attribute'), ['attribute_id'])
                ->where('entity_type_id = ?', $categoryEntityTypeId)
                ->where('attribute_code = ?', 'include_in_menu'),
        );
        if ($includeInMenuAttributeId) {
            $connection->insertOnDuplicate(
                $intTable,
                [$entityIdColumn => $entityIdValue, 'attribute_id' => $includeInMenuAttributeId, 'store_id' => 0, 'value' => 1],
                ['value'],
            );
        }

        return $entityId;
    }

    /**
     * Create SalesSequence tables and metadata for a new store view.
     *
     * Magento creates sequence_{entity}_{storeId} tables (e.g. sequence_order_3)
     * when a store view is added via the Admin UI. Direct DB inserts bypass this,
     * so we must create the tables and their sales_sequence_meta / sales_sequence_profile
     * rows ourselves. Without them, order creation fails with a null table name error
     * inside Zend_Db_Adapter_Abstract::_quoteIdentifier().
     */
    private function createSalesSequences(SchemaSetupInterface $setup, int $storeId): void
    {
        $connection = $setup->getConnection();
        $entityTypes = ['order', 'invoice', 'shipment', 'creditmemo'];

        $metaTable = $setup->getTable('sales_sequence_meta');
        $profileTable = $setup->getTable('sales_sequence_profile');

        foreach ($entityTypes as $entityType) {
            $sequenceTableName = $setup->getTable(sprintf('sequence_%s_%d', $entityType, $storeId));

            // Skip if metadata already exists for this entity+store combination
            $existingMetaId = (int) $connection->fetchOne(
                sprintf(
                    "SELECT meta_id FROM %s WHERE entity_type = '%s' AND store_id = %d",
                    $metaTable,
                    $entityType,
                    $storeId
                )
            );
            if ($existingMetaId) {
                continue;
            }

            // Create the sequence table if it doesn't exist
            if (!$connection->isTableExists($sequenceTableName)) {
                $connection->query(sprintf(
                    "CREATE TABLE %s (
                        sequence_value INT UNSIGNED NOT NULL AUTO_INCREMENT,
                        PRIMARY KEY (sequence_value)
                    ) AUTO_INCREMENT = 1 ENGINE = INNODB",
                    $sequenceTableName
                ));
            }

            // Insert meta row
            $connection->insert($metaTable, [
                'entity_type' => $entityType,
                'store_id' => $storeId,
                'sequence_table' => $sequenceTableName,
            ]);
            $metaId = (int) $connection->lastInsertId($metaTable);

            // Insert profile row with default values (same as Magento defaults)
            $connection->insert($profileTable, [
                'meta_id' => $metaId,
                'prefix' => null,
                'suffix' => null,
                'start_value' => 1,
                'step' => 1,
                'max_value' => 4294967295,
                'warning_value' => 4294966295,
                'is_active' => 1,
            ]);
        }
    }

    /**
     * Create the per-store category/product index table for a new store view.
     *
     * Magento's indexer creates catalog_category_product_index_store{N} tables
     * on reindex, but DataPatches (e.g. Wishlist) may query them before any
     * reindex runs. Clone the structure from store 1's table.
     */
    private function createCategoryProductIndexTable(SchemaSetupInterface $setup, int $storeId): void
    {
        $connection = $setup->getConnection();
        $sourceTable = $setup->getTable('catalog_category_product_index_store1');
        $targetTable = $setup->getTable('catalog_category_product_index_store' . $storeId);

        if (!$connection->isTableExists($sourceTable) || $connection->isTableExists($targetTable)) {
            return;
        }

        $connection->query(sprintf('CREATE TABLE %s LIKE %s', $targetTable, $sourceTable));
    }

    private function setCategoryVarcharAttribute(
        \Magento\Framework\DB\Adapter\AdapterInterface $connection,
        string $table,
        string $entityIdColumn,
        int $entityIdValue,
        int $attributeId,
        string $value,
    ): void {
        $connection->insertOnDuplicate(
            $table,
            [$entityIdColumn => $entityIdValue, 'attribute_id' => $attributeId, 'store_id' => 0, 'value' => $value],
            ['value'],
        );
    }

    private function getCategoryAttributeSetId(SchemaSetupInterface $setup, int $entityTypeId): int
    {
        return (int) $setup->getConnection()->fetchOne(
            $setup->getConnection()->select()
                ->from($setup->getTable('eav_attribute_set'), ['attribute_set_id'])
                ->where('entity_type_id = ?', $entityTypeId)
                ->where('attribute_set_name = ?', 'Default')
                ->limit(1),
        );
    }

    private function cleanDatabase(SchemaSetupInterface $setup): void
    {
        $connection = $setup->getConnection();
        $connection->query('SET FOREIGN_KEY_CHECKS = 0');

        $truncateTables = [
            // Product entity + EAV
            'catalog_product_entity',
            'catalog_product_entity_datetime',
            'catalog_product_entity_decimal',
            'catalog_product_entity_gallery',
            'catalog_product_entity_int',
            'catalog_product_entity_text',
            'catalog_product_entity_tier_price',
            'catalog_product_entity_varchar',
            // Media gallery
            'catalog_product_entity_media_gallery',
            'catalog_product_entity_media_gallery_value',
            'catalog_product_entity_media_gallery_value_to_entity',
            // Product links
            'catalog_product_link',
            'catalog_product_link_attribute_decimal',
            'catalog_product_link_attribute_int',
            'catalog_product_link_attribute_varchar',
            // Product options and relations
            'catalog_product_option',
            'catalog_product_relation',
            // Configurable product
            'catalog_product_super_attribute',
            'catalog_product_super_attribute_label',
            'catalog_product_super_link',
            // Bundle product
            'catalog_product_bundle_option',
            'catalog_product_bundle_option_value',
            'catalog_product_bundle_selection',
            // Website and category assignments
            'catalog_product_website',
            'catalog_category_product',
            // Inventory
            'cataloginventory_stock_item',
            'cataloginventory_stock_status',
            'inventory_source_item',
            // URL rewrites
            'url_rewrite',
            // Downloadable product
            'downloadable_link',
            'downloadable_link_price',
            'downloadable_link_title',
            'downloadable_sample',
            'downloadable_sample_title',
        ];

        foreach ($truncateTables as $table) {
            $connection->truncateTable($setup->getTable($table));
        }

        // Commerce (EE) uses sequence tables for entity ID generation
        $sequenceTables = [
            'sequence_product',
            'sequence_product_bundle_option',
            'sequence_product_bundle_selection',
        ];
        foreach ($sequenceTables as $table) {
            $fullName = $setup->getTable($table);
            if ($connection->isTableExists($fullName)) {
                $connection->truncateTable($fullName);
            }
        }

        // Delete categories except root (id=1) and default category (id=2)
        $categoryTable = $setup->getTable('catalog_category_entity');
        $connection->delete($categoryTable, 'entity_id > 2');
        $connection->update($categoryTable, ['children_count' => 0], 'entity_id = 2');

        $isCommerce = $this->isCommerce($setup);

        if ($isCommerce) {
            // Commerce: entity_id comes from sequence table, not AUTO_INCREMENT on this table.
            // ALTER TABLE AUTO_INCREMENT on catalog_category_entity fails due to FK index constraints.
            $sequenceTable = $setup->getTable('sequence_catalog_category');
            $connection->delete($sequenceTable, 'sequence_value > 2');
            $this->resetAutoIncrement($connection, $sequenceTable, 'sequence_value');
        } else {
            $this->resetAutoIncrement($connection, $categoryTable, 'entity_id');
        }

        // Delete category EAV values for removed categories (preserves root/default attributes)
        $categoryEavTables = [
            'catalog_category_entity_datetime',
            'catalog_category_entity_decimal',
            'catalog_category_entity_int',
            'catalog_category_entity_text',
            'catalog_category_entity_varchar',
        ];
        $categoryEavColumn = $isCommerce ? 'row_id' : 'entity_id';
        foreach ($categoryEavTables as $table) {
            $tableName = $setup->getTable($table);
            $connection->delete($tableName, "$categoryEavColumn > 2");
            $this->resetAutoIncrement($connection, $tableName, 'value_id');
        }

        $this->ensureDefaultCategoryAttributes($setup, $isCommerce);

        // Delete custom attribute sets (keep Default)
        $entityTypeId = $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_entity_type'), ['entity_type_id'])
                ->where('entity_type_code = ?', 'catalog_product')
        );

        $attributeSetTable = $setup->getTable('eav_attribute_set');
        $connection->delete($attributeSetTable, [
            'entity_type_id = ?' => $entityTypeId,
            'attribute_set_name != ?' => 'Default',
        ]);
        $this->resetAutoIncrement($connection, $attributeSetTable, 'attribute_set_id');

        // Delete user-defined product attributes (preserve ones from default Magento)
        $attributeTable = $setup->getTable('eav_attribute');
        $defaultAttributes = ['color', 'cost', 'is_tailwindcss_jit_enabled', 'manufacturer'];
        $connection->delete($attributeTable, [
            'entity_type_id = ?' => $entityTypeId,
            'is_user_defined = ?' => 1,
            'attribute_code NOT IN (?)' => $defaultAttributes,
        ]);
        $this->resetAutoIncrement($connection, $attributeTable, 'attribute_id');

        // Clear patch_list entries so DataPatches re-run
        $patchListTable = $setup->getTable('patch_list');
        $connection->delete($patchListTable, [
            'patch_name LIKE ?' => 'Mavenbird\\\\HyvaSampleData%',
        ]);
        $this->resetAutoIncrement($connection, $patchListTable, 'patch_id');

        // Clean up Mavenbird website/store/storeview/root-category if they exist
        $this->cleanMavenbirdEntities($setup);

        $connection->query('SET FOREIGN_KEY_CHECKS = 1');

        // Flush the in-memory config cache so the deleted catalog/price/scope
        // and website-scoped currency entries don't survive into DataPatches or
        // the RecurringData reindexer in the same setup:upgrade run.
        // Without this, a previous --keep-luma run's catalog/price/scope=1 is
        // still in memory when the price indexer runs, causing it to iterate
        // over all websites and fail on the now-deleted Mavenbird website ID.
        $this->reinitableConfig->reinit();

        // Reload stores from DB so DataPatches don't use stale cached state
        // (e.g. a previous --keep-luma run may have left the Mavenbird store as
        // the default; after cleanup that store's root category no longer
        // exists, causing CategoryRepository::save() to throw
        // "No such entity with id = <old_root_category_id>").
        $this->storeManager->reinitStores();
    }

    /**
     * Remove Mavenbird website, store group, and store view if present.
     *
     * This is DB-driven — checks for the 'mavenbird' website code regardless of
     * whether --keep-luma was passed. Ensures clean state before reinstall.
     *
     * The Mavenbird root category (entity_id > 2) is already removed by the
     * "DELETE WHERE entity_id > 2" statement earlier in cleanDatabase().
     */
    private function cleanMavenbirdEntities(SchemaSetupInterface $setup): void
    {
        $connection = $setup->getConnection();
        $websiteTable = $setup->getTable('store_website');

        // Remove MSI sales channel link
        $salesChannelTable = $setup->getTable('inventory_stock_sales_channel');
        $connection->delete($salesChannelTable, [
            'type = ?' => 'website',
            'code = ?' => 'mavenbird_web',
        ]);

        // Remove store view
        $storeTable = $setup->getTable('store');
        $connection->delete($storeTable, ['code = ?' => 'mavenbird']);

        // Remove store group
        $groupTable = $setup->getTable('store_group');
        $connection->delete($groupTable, ['code = ?' => 'mavenbird_store']);

        // Remove website and restore the 'base' website as default
        $connection->delete($websiteTable, ['code = ?' => 'mavenbird_web']);
        $connection->update($websiteTable, ['is_default' => 1], ['code = ?' => 'base']);

        // Clean up core_config_data rows written by setupMavenbirdWebsite().
        // Without this, orphaned website-scoped rows (e.g. currency/options/*)
        // reference a non-existent website ID on the next normal install and
        // cause "The website with id N that was requested wasn't found."
        //
        // We delete ALL website-scoped rows whose scope_id no longer matches any
        // existing website, not just rows for the currently-known mavenbird_web id.
        // A prior partial run may have deleted the Mavenbird website without cleaning
        // its config rows; a scope_id=... delete keyed on the current mavenbird_web
        // id would miss orphans in that case.
        $configTable = $setup->getTable('core_config_data');
        $connection->query(sprintf(
            "DELETE cfg FROM %s cfg"
            . " LEFT JOIN %s w ON cfg.scope_id = w.website_id"
            . " WHERE cfg.scope = 'websites' AND w.website_id IS NULL",
            $configTable,
            $websiteTable,
        ));
        // Same rationale for store-scoped rows: the Mavenbird store is deleted above,
        // so any core_config_data rows with scope='stores' whose scope_id no
        // longer matches a real store must also be removed.  Magento's bootstrap
        // iterates all scoped config rows via ScopeCodeResolver and throws
        // "The store that was requested wasn't found." on orphan scope_ids.
        $storeTable = $setup->getTable('store');
        $connection->query(sprintf(
            "DELETE cfg FROM %s cfg"
            . " LEFT JOIN %s s ON cfg.scope_id = s.store_id"
            . " WHERE cfg.scope = 'stores' AND s.store_id IS NULL",
            $configTable,
            $storeTable,
        ));
        // Reset website-level pricing (enabled by setupMavenbirdWebsite() for EUR
        // support). Leaving catalog/price/scope=1 with no website-scoped
        // currency config confuses Magento's price/currency loading.
        $connection->delete($configTable, [
            'scope = ?'    => 'default',
            'scope_id = ?' => 0,
            'path = ?'     => 'catalog/price/scope',
        ]);
    }

    private function isCommerce(SchemaSetupInterface $setup): bool
    {
        return $setup->getConnection()->tableColumnExists(
            $setup->getTable('catalog_category_entity'),
            'row_id'
        );
    }

    /**
     * Reset AUTO_INCREMENT to one past the current maximum value in the given column.
     */
    private function resetAutoIncrement(
        \Magento\Framework\DB\Adapter\AdapterInterface $connection,
        string $tableName,
        string $column,
    ): void {
        $nextId = (int) $connection->fetchOne(
            sprintf('SELECT COALESCE(MAX(%s), 0) + 1 FROM %s', $column, $tableName)
        );
        $connection->query(sprintf('ALTER TABLE %s AUTO_INCREMENT = %d', $tableName, $nextId));
    }

    /**
     * Ensure Root Catalog (id=1) and Default Category (id=2) have essential EAV attributes.
     *
     * On some Magento instances these category entities exist but lack EAV attribute values
     * (e.g. no name in catalog_category_entity_varchar). Without a name the Import API's
     * CategoryProcessor cannot match product CSV category paths like
     * "Default Category/Living Room/Seating" and creates a duplicate category tree.
     */
    private function ensureDefaultCategoryAttributes(SchemaSetupInterface $setup, bool $isCommerce): void
    {
        $connection = $setup->getConnection();
        $entityIdColumn = $isCommerce ? 'row_id' : 'entity_id';

        $categoryEntityTypeId = (int) $connection->fetchOne(
            $connection->select()
                ->from($setup->getTable('eav_entity_type'), ['entity_type_id'])
                ->where('entity_type_code = ?', 'catalog_category')
        );
        if (!$categoryEntityTypeId) {
            return;
        }

        // Look up attribute IDs dynamically
        $attributeTable = $setup->getTable('eav_attribute');
        $attributeIds = [];
        foreach (['name', 'url_key', 'is_active', 'include_in_menu'] as $code) {
            $attributeIds[$code] = (int) $connection->fetchOne(
                $connection->select()
                    ->from($attributeTable, ['attribute_id'])
                    ->where('entity_type_id = ?', $categoryEntityTypeId)
                    ->where('attribute_code = ?', $code)
            );
        }

        $varcharTable = $setup->getTable('catalog_category_entity_varchar');
        $intTable = $setup->getTable('catalog_category_entity_int');

        // Root Catalog (entity_id=1): name
        if ($attributeIds['name']) {
            $connection->insertOnDuplicate(
                $varcharTable,
                [$entityIdColumn => 1, 'attribute_id' => $attributeIds['name'], 'store_id' => 0, 'value' => 'Root Catalog'],
                ['value']
            );
        }

        // Default Category (entity_id=2): name, url_key
        if ($attributeIds['name']) {
            $connection->insertOnDuplicate(
                $varcharTable,
                [$entityIdColumn => 2, 'attribute_id' => $attributeIds['name'], 'store_id' => 0, 'value' => 'Default Category'],
                ['value']
            );
        }
        if ($attributeIds['url_key']) {
            $connection->insertOnDuplicate(
                $varcharTable,
                [$entityIdColumn => 2, 'attribute_id' => $attributeIds['url_key'], 'store_id' => 0, 'value' => 'default-category'],
                ['value']
            );
        }

        // Default Category (entity_id=2): is_active, include_in_menu
        if ($attributeIds['is_active']) {
            $connection->insertOnDuplicate(
                $intTable,
                [$entityIdColumn => 2, 'attribute_id' => $attributeIds['is_active'], 'store_id' => 0, 'value' => 1],
                ['value']
            );
        }
        if ($attributeIds['include_in_menu']) {
            $connection->insertOnDuplicate(
                $intTable,
                [$entityIdColumn => 2, 'attribute_id' => $attributeIds['include_in_menu'], 'store_id' => 0, 'value' => 0],
                ['value']
            );
        }
    }
}
