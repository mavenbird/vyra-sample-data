<?php
declare(strict_types=1);
namespace Mavenbird\ElectronicsSampleData\Setup;

use Magento\Catalog\Model\CategoryFactory;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\State;
use Magento\Framework\Filesystem;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\ImportExport\Model\Import;
use Magento\ImportExport\Model\ImportFactory;
use Magento\ImportExport\Model\Import\Source\CsvFactory;
use Magento\Store\Model\GroupFactory;
use Magento\Store\Model\StoreFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Installs the industry store, category tree, attribute set, configurable attribute and products.
 * Settings come from fixtures/config.json; products from fixtures/products.csv.
 * Photos in media/catalog/product are imported when present; rows without a photo import without images.
 * Safe to run again: categories/attributes are reused and the import is add/update.
 */
class Installer
{
    public function __construct(
        private CategoryFactory $categories,
        private GroupFactory $groups,
        private StoreFactory $stores,
        private StoreManagerInterface $storeManager,
        private EavSetupFactory $eavSetupFactory,
        private ModuleDataSetupInterface $setup,
        private ImportFactory $imports,
        private CsvFactory $csv,
        private Filesystem $filesystem,
        private State $state
    ) {}

    /** @return array<string, true> SKUs that already have a base image */
    private function skusWithImage(): array
    {
        $c = $this->setup->getConnection();
        $entity = $this->setup->getTable('catalog_product_entity');
        $link = $c->tableColumnExists($entity, 'row_id') ? 'row_id' : 'entity_id';
        $attributeId = (int) $c->fetchOne($c->select()->from(['a' => $this->setup->getTable('eav_attribute')], ['attribute_id'])
            ->join(['t' => $this->setup->getTable('eav_entity_type')], 't.entity_type_id = a.entity_type_id', [])
            ->where('t.entity_type_code = ?', 'catalog_product')->where('a.attribute_code = ?', 'image'));
        return array_fill_keys($c->fetchCol($c->select()->from(['p' => $entity], ['sku'])
            ->join(['i' => $this->setup->getTable('catalog_product_entity_varchar')],
                "i.$link = p.$link AND i.store_id = 0 AND i.attribute_id = $attributeId", [])
            ->where('i.value IS NOT NULL')->where('i.value <> ?', 'no_selection')), true);
    }

    public function install(bool $withImages = true, bool $onlyMissing = false): void
    {
        try { $this->state->getAreaCode(); }
        catch (\Magento\Framework\Exception\LocalizedException $e) { $this->state->setAreaCode('adminhtml'); }
        $module = dirname(__DIR__);
        $config = json_decode(file_get_contents($module . '/fixtures/config.json'), true, 512, JSON_THROW_ON_ERROR);
        $catalog = json_decode(file_get_contents($module . '/fixtures/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
        $rootName = $config['root'];
        $code = $config['store_code'];

        $rootId = $this->category($rootName, 1, 1);
        $websiteId = (int) $this->storeManager->getDefaultStoreView()->getWebsiteId();
        $group = $this->groups->create()->load($code . '_store', 'code');
        if (!$group->getId()) {
            $group->setCode($code . '_store')->setName($rootName . ' Store')->setWebsiteId($websiteId)
                ->setRootCategoryId($rootId)->save();
        } elseif ((int) $group->getRootCategoryId() !== $rootId) {
            throw new \RuntimeException("Existing $rootName store uses a different root category.");
        }
        $store = $this->stores->create()->load($code, 'code');
        if (!$store->getId()) {
            $store->setCode($code)->setName($rootName . ' Store View')->setWebsiteId($websiteId)
                ->setGroupId($group->getId())->setIsActive(true)->save();
        } elseif ((int) $store->getGroupId() !== (int) $group->getId()) {
            throw new \RuntimeException("$rootName store-view code is already in use.");
        }
        $group->setDefaultStoreId($store->getId())->save();
        $this->storeManager->reinitStores();

        $ids = [];
        foreach ($catalog as $item) {
            $parentId = $rootId;
            $key = '';
            foreach (explode('/', $item['category']) as $name) {
                $key .= '/' . $name;
                if (!isset($ids[$key])) {
                    $ids[$key] = $this->category($name, $parentId, count($ids) + 1);
                }
                $parentId = $ids[$key];
            }
        }

        $eav = $this->eavSetupFactory->create(['setup' => $this->setup]);
        $setName = $config['attribute_set'];
        $setId = (int) $eav->getAttributeSet('catalog_product', $setName, 'attribute_set_id');
        if (!$setId) {
            $eav->addAttributeSet('catalog_product', $setName);
            $setId = (int) $eav->getAttributeSet('catalog_product', $setName, 'attribute_set_id');
        }
        $connection = $this->setup->getConnection();
        $attributes = $connection->fetchAll($connection->select()
            ->from(['a' => $this->setup->getTable('eav_entity_attribute')], ['attribute_id', 'sort_order'])
            ->join(['g' => $this->setup->getTable('eav_attribute_group')],
                'g.attribute_group_id = a.attribute_group_id', ['attribute_group_name'])
            ->where('a.attribute_set_id = ?', $eav->getDefaultAttributeSetId('catalog_product')));
        $groups = $connection->fetchPairs($connection->select()
            ->from($this->setup->getTable('eav_attribute_group'), ['attribute_group_name', 'attribute_group_id'])
            ->where('attribute_set_id = ?', $setId));
        foreach ($attributes as $attribute) {
            $name = $attribute['attribute_group_name'];
            if (!isset($groups[$name])) {
                $eav->addAttributeGroup('catalog_product', $setId, $name);
                $groups[$name] = $eav->getAttributeGroupId('catalog_product', $setId, $name);
            }
            $eav->addAttributeToSet('catalog_product', $setId, $groups[$name],
                $attribute['attribute_id'], $attribute['sort_order']);
        }
        $attr = $config['attribute'];
        if (!$eav->getAttributeId('catalog_product', $attr['code'])) {
            $eav->addAttribute('catalog_product', $attr['code'], [
                'type' => 'int', 'label' => $attr['label'], 'input' => 'select', 'required' => false,
                'user_defined' => true, 'global' => 1, 'visible' => true, 'filterable' => true,
                'used_in_product_listing' => true, 'is_configurable' => true,
                'option' => ['values' => $attr['options']],
            ]);
        }
        $eav->addAttributeToSet('catalog_product', $setId, 'General', $attr['code']);

        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $available = [];
        if ($withImages) {
            foreach ($catalog as $item) {
                foreach ($item['images'] ?? [$item['image']] as $image) {
                    $file = $module . '/media/catalog/product' . $image;
                    if (!isset($available[$image]) && is_file($file)) {
                        $media->create('import' . dirname($image));
                        $media->writeFile('import' . $image, file_get_contents($file));
                        $available[$image] = true;
                    }
                }
            }
        }

        $var = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        $var->create($code . '-import');
        $input = fopen($module . '/fixtures/products.csv', 'r');
        $outputPath = $var->getAbsolutePath($code . '-import/products.csv');
        $output = fopen($outputPath, 'w');
        $header = fgetcsv($input, 0, ',', '"', '');
        fputcsv($output, $header, ',', '"', '');
        $imageColumns = array_intersect_key(array_flip($header), array_flip(['base_image', 'small_image', 'thumbnail_image']));
        $existingSkus = array_flip($connection->fetchCol(
            $connection->select()->from($this->setup->getTable('catalog_product_entity'), ['sku'])
        ));
        $skuColumn = array_search('sku', $header, true);
        $variationsColumn = array_search('configurable_variations', $header, true);
        $categoriesColumn = array_search('categories', $header, true);
        $galleryColumn = array_search('additional_images', $header, true);
        $withImage = $onlyMissing ? $this->skusWithImage() : [];
        $assign = [];
        $newRows = 0;
        while (($row = fgetcsv($input, 0, ',', '"', '')) !== false) {
            // $onlyMissing: import only new products (e.g. bundles/grouped added later) and
            // existing products that have no photo yet but whose photo is now available.
            if ($onlyMissing && isset($existingSkus[$row[$skuColumn]])
                && (isset($withImage[$row[$skuColumn]]) || !isset($available[$row[reset($imageColumns)]]))) {
                continue;
            }
            // Categories are linked by ID after import: the import's category cache is built once per
            // process and misses categories created after it (e.g. by another module in the same upgrade).
            if ($row[$categoriesColumn] !== '') {
                $path = substr($row[$categoriesColumn], strlen($rootName) + 1);
                if (!isset($ids['/' . $path])) throw new \RuntimeException("Unknown category $path");
                $assign[$row[$skuColumn]] = $ids['/' . $path];
                $row[$categoriesColumn] = '';
            }
            if (isset($existingSkus[$row[$skuColumn]])) {
                $row[$variationsColumn] = '';
            }
            foreach ($imageColumns as $index) {
                if (!isset($available[$row[$index]])) $row[$index] = '';
            }
            if ($galleryColumn !== false && $row[$galleryColumn] !== '') {
                $row[$galleryColumn] = implode(',', array_filter(explode(',', $row[$galleryColumn]),
                    fn($image) => isset($available[$image])));
            }
            $newRows++;
            fputcsv($output, $row, ',', '"', '');
        }
        fclose($input); fclose($output);
        if (!$newRows) return;
        $import = $this->imports->create()->setData([
            'entity' => 'catalog_product', 'behavior' => Import::BEHAVIOR_ADD_UPDATE,
            'validation_strategy' => 'validation-stop-on-errors', 'allowed_error_count' => 0,
            'import_images_file_dir' => BP . '/pub/media/import',
        ]);
        $source = $this->csv->create(['file' => $outputPath,
            'directory' => $this->filesystem->getDirectoryRead(DirectoryList::ROOT)]);
        $valid = $import->validateSource($source);
        if ($valid) $valid = $import->importSource();
        $errors = $import->getErrorAggregator()->getAllErrors();
        if (!$valid || $errors) {
            throw new \RuntimeException(implode("\n", array_map(
                fn($error) => 'Row ' . $error->getRowNumber() . ': ' . $error->getErrorMessage(), $errors
            )) ?: "$rootName import failed.");
        }
        $this->assignCategories($assign);
    }

    /** @param array<string, int> $assign sku => category id */
    private function assignCategories(array $assign): void
    {
        if (!$assign) return;
        $connection = $this->setup->getConnection();
        $productIds = $connection->fetchPairs($connection->select()
            ->from($this->setup->getTable('catalog_product_entity'), ['sku', 'entity_id'])
            ->where('sku IN (?)', array_keys($assign)));
        $rows = [];
        foreach ($assign as $sku => $categoryId) {
            if (isset($productIds[$sku])) {
                $rows[] = ['category_id' => $categoryId, 'product_id' => (int) $productIds[$sku], 'position' => 0];
            }
        }
        if ($rows) {
            $connection->insertOnDuplicate($this->setup->getTable('catalog_category_product'), $rows, ['position']);
        }
    }

    private function category(string $name, int $parentId, int $position): int
    {
        $category = $this->categories->create()->getCollection()->setStoreId(0)
            ->addAttributeToFilter('name', $name)->addAttributeToFilter('parent_id', $parentId)->getFirstItem();
        if (!$category->getId()) {
            $parent = $this->categories->create()->setStoreId(0)->load($parentId);
            $category = $this->categories->create()->setStoreId(0)->setName($name)
                ->setParentId($parentId)->setPath($parent->getPath())->setPosition($position)
                ->setIsActive(true)->setIsAnchor(true)->setIncludeInMenu(true);
            $category->save();
        }
        return (int) $category->getId();
    }
}
