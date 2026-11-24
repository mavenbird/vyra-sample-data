<?php
declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup\Patch\Data;

use Magento\Catalog\Model\CategoryFactory;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Store\Model\GroupFactory;
use Magento\Store\Model\StoreFactory;
use Magento\Store\Model\StoreManagerInterface;

class CreateIndustryStores implements DataPatchInterface
{
    public function __construct(
        private CategoryFactory $categoryFactory,
        private GroupFactory $groupFactory,
        private StoreFactory $storeFactory,
        private StoreManagerInterface $storeManager
    ) {
    }

    public function apply()
    {
        $websiteId = (int) $this->storeManager->getDefaultStoreView()->getWebsiteId();
        $industries = [
            'fashion' => 'Fashion', 'furniture' => 'Furniture', 'footwear' => 'Footwear',
            'healthcare' => 'Healthcare', 'electronics' => 'Electronics', 'groceries' => 'Groceries',
            'auto_parts' => 'Auto Parts', 'cosmetics' => 'Cosmetics', 'fitness' => 'Fitness',
            'jewelry' => 'Jewelry', 'medicare' => 'Medicare', 'organic' => 'Organic', 'wine' => 'Wine',
        ];
        foreach ($industries as $code => $name) {
            $group = $this->groupFactory->create()->load($code . '_store', 'code');
            if (!$group->getId()) {
                $root = $this->categoryFactory->create()->getCollection()
                    ->addAttributeToFilter('parent_id', 1)
                    ->addAttributeToFilter('name', $name)->getFirstItem();
                if (!$root->getId()) {
                    $root = $this->categoryFactory->create();
                    $root->setStoreId(0)->setName($name)->setPath('1')->setParentId(1)
                        ->setIsActive(true)->setIncludeInMenu(true)->setIsAnchor(true)->save();
                }
                $group->setCode($code . '_store')->setName($name . ' Store')
                    ->setWebsiteId($websiteId)->setRootCategoryId($root->getId())->save();
            }
            $store = $this->storeFactory->create()->load($code, 'code');
            if (!$store->getId()) {
                $store->setCode($code)->setName($name . ' Store View')->setWebsiteId($websiteId)
                    ->setGroupId($group->getId())->setIsActive(true)->save();
            }
            if ((int) $store->getGroupId() !== (int) $group->getId()) {
                throw new \RuntimeException('Store code already belongs to another store: ' . $code);
            }
            $group->setDefaultStoreId($store->getId())->save();
            if ($code === 'jewelry') {
                $this->moveJewelryCategories((int) $group->getRootCategoryId());
            }
        }
        $this->storeManager->reinitStores();
        return $this;
    }

    private function moveJewelryCategories(int $rootId): void
    {
        $keys = ['necklaces', 'earrings', 'rings', 'bracelets-bangles',
            'anklets-body-jewelry', 'mens-jewelry', 'sets-gifting'];
        $categories = $this->categoryFactory->create()->getCollection()
            ->addAttributeToFilter('parent_id', 2)->addAttributeToFilter('url_key', ['in' => $keys])
            ->setOrder('position', 'ASC');
        $afterId = 0;
        foreach ($categories as $category) {
            $this->categoryFactory->create()->setStoreId(0)->load($category->getId())->move($rootId, $afterId);
            $afterId = (int) $category->getId();
        }
    }

    public static function getDependencies(): array
    {
        return [
            \Mavenbird\HyvaSampleDataBundle\Setup\Patch\Data\InstallBundleSampleData::class,
            \Mavenbird\HyvaSampleDataGroupedProduct\Setup\Patch\Data\InstallGroupedSampleData::class,
            \Mavenbird\HyvaSampleDataSwatches\Setup\Patch\Data\InstallSwatchesSampleData::class,
        ];
    }

    public function getAliases(): array
    {
        return [];
    }
}
