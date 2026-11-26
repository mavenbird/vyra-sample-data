<?php
declare(strict_types=1);
namespace Mavenbird\FashionSampleData\Setup\Patch\Data;

use Magento\Catalog\Api\CategoryLinkManagementInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\CatalogUrlRewrite\Model\ProductUrlRewriteGenerator;
use Magento\UrlRewrite\Model\UrlPersistInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Magento\Store\Model\StoreManagerInterface;

class ExpandFashionAssortment implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(
        private CategoryFactory $categories,
        private ProductRepositoryInterface $products,
        private CategoryLinkManagementInterface $links,
        private StoreManagerInterface $stores,
        private ProductUrlRewriteGenerator $urlGenerator,
        private UrlPersistInterface $urlPersist
    ) {}

    public function apply()
    {
        $store = $this->stores->getStore('fashion');
        $rootId = (int) $store->getRootCategoryId();
        $assortment = json_decode(file_get_contents(dirname(__DIR__, 3) . '/fixtures/assortment.json'),
            true, 512, JSON_THROW_ON_ERROR);
        $paths = [];
        foreach ($assortment as $sku => $path) {
            // Products from other sample data (Luma MH01…, Jewelry np-…) are optional: skip if not installed.
            try {
                $product = $this->products->get($sku, false, 0, true);
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                continue;
            }
            $parentId = $rootId;
            $key = '';
            foreach (explode('/', $path) as $name) {
                $key .= '/' . $name;
                if (!isset($paths[$key])) {
                    $category = $this->categories->create()->getCollection()->setStoreId(0)
                        ->addAttributeToFilter('parent_id', $parentId)
                        ->addAttributeToFilter('name', $name)->getFirstItem();
                    if (!$category->getId()) {
                        $parent = $this->categories->create()->setStoreId(0)->load($parentId);
                        $category = $this->categories->create()->setStoreId(0)->setName($name)
                            ->setParentId($parentId)->setPath($parent->getPath())
                            ->setIsActive(true)->setIsAnchor(true)->setIncludeInMenu(true);
                        $category->save();
                    }
                    $paths[$key] = (int) $category->getId();
                }
                $parentId = $paths[$key];
            }
            $ids = array_map('intval', $product->getCategoryIds());
            if (!in_array($parentId, $ids, true)) {
                $ids[] = $parentId;
                $this->links->assignProductToCategories($sku, $ids);
            }
            $scopedProduct = $this->products->get($sku, false, (int) $store->getId(), true);
            $this->urlPersist->replace($this->urlGenerator->generate($scopedProduct, $rootId));
        }
        return $this;
    }

    public static function getDependencies(): array { return [InstallFashionCatalog::class]; }
    public function getAliases(): array { return []; }
}
