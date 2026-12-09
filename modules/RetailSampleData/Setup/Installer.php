<?php
declare(strict_types=1);
namespace Mavenbird\RetailSampleData\Setup;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\CatalogUrlRewrite\Model\ProductUrlRewriteGenerator;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Store\Model\GroupFactory;
use Magento\Store\Model\StoreFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\UrlRewrite\Model\UrlPersistInterface;

/**
 * Builds a "Retail" store that contains every industry store's catalog:
 * Retail/<Industry>/<copied category tree>, with the same products assigned.
 * Industry stores that do not exist or have no categories are skipped. Safe to run again.
 */
class Installer
{
    private const INDUSTRIES = [
        'fashion' => 'Fashion', 'footwear' => 'Footwear', 'jewelry' => 'Jewelry',
        'healthcare' => 'Healthcare', 'medicare' => 'Medicare', 'electronics' => 'Electronics',
        'groceries' => 'Groceries', 'organic' => 'Organic', 'auto_parts' => 'Auto Parts',
        'cosmetics' => 'Cosmetics', 'fitness' => 'Fitness', 'furniture' => 'Furniture', 'wine' => 'Wine',
    ];

    private array $productIds = [];

    public function __construct(
        private CategoryFactory $categories,
        private GroupFactory $groups,
        private StoreFactory $stores,
        private StoreManagerInterface $storeManager,
        private ModuleDataSetupInterface $setup,
        private ProductRepositoryInterface $products,
        private ProductUrlRewriteGenerator $urlGenerator,
        private UrlPersistInterface $urlPersist
    ) {}

    public function install(): void
    {
        $rootId = $this->category('Retail', 1, 1);
        $websiteId = (int) $this->storeManager->getDefaultStoreView()->getWebsiteId();
        $group = $this->groups->create()->load('retail_store', 'code');
        if (!$group->getId()) {
            $group->setCode('retail_store')->setName('Retail Store')->setWebsiteId($websiteId)
                ->setRootCategoryId($rootId)->save();
        }
        $store = $this->stores->create()->load('retail', 'code');
        if (!$store->getId()) {
            $store->setCode('retail')->setName('Retail Store View')->setWebsiteId($websiteId)
                ->setGroupId($group->getId())->setIsActive(true)->save();
        }
        $group->setDefaultStoreId($store->getId())->save();
        $this->storeManager->reinitStores();

        $position = 1;
        foreach (self::INDUSTRIES as $code => $name) {
            $source = $this->stores->create()->load($code, 'code');
            if (!$source->getId()) continue;
            $sourceRoot = (int) $this->groups->create()->load($source->getGroupId())->getRootCategoryId();
            if (!$sourceRoot || !$this->children($sourceRoot)) continue;
            $target = $this->category($name, $rootId, $position++);
            $this->copyTree($sourceRoot, $target);
        }

        $storeId = (int) $store->getId();
        foreach (array_keys($this->productIds) as $productId) {
            $product = $this->products->getById($productId, false, $storeId, true);
            if ((int) $product->getVisibility() === 1) continue;
            $this->urlPersist->replace($this->urlGenerator->generate($product, $rootId));
        }
    }

    private function copyTree(int $sourceId, int $targetId): void
    {
        $this->copyProducts($sourceId, $targetId);
        $position = 1;
        foreach ($this->children($sourceId) as $child) {
            $copy = $this->category((string) $child['name'], $targetId, $position++);
            $this->copyTree((int) $child['id'], $copy);
        }
    }

    private function copyProducts(int $sourceId, int $targetId): void
    {
        $connection = $this->setup->getConnection();
        $table = $this->setup->getTable('catalog_category_product');
        $rows = $connection->fetchAll($connection->select()->from($table, ['product_id', 'position'])
            ->where('category_id = ?', $sourceId));
        if (!$rows) return;
        $insert = [];
        foreach ($rows as $row) {
            $insert[] = ['category_id' => $targetId, 'product_id' => (int) $row['product_id'],
                'position' => (int) $row['position']];
            $this->productIds[(int) $row['product_id']] = true;
        }
        $connection->insertOnDuplicate($table, $insert, ['position']);
    }

    /** @return array<int, array{id:int, name:string}> */
    private function children(int $parentId): array
    {
        $out = [];
        $collection = $this->categories->create()->getCollection()->setStoreId(0)
            ->addAttributeToSelect('name')->addAttributeToFilter('parent_id', $parentId)
            ->setOrder('position', 'ASC');
        foreach ($collection as $category) {
            $out[] = ['id' => (int) $category->getId(), 'name' => (string) $category->getName()];
        }
        return $out;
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
