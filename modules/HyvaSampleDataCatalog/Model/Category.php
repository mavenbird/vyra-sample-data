<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Model;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;
use Magento\Store\Model\StoreManagerInterface;

class Category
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
     * @var CategoryFactory
     */
    private $categoryFactory;

    /**
     * @var CategoryRepositoryInterface
     */
    private $categoryRepository;

    /**
     * @var CollectionFactory
     */
    private $categoryCollectionFactory;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var array
     */
    private $categoryCache = [];

    /**
     * @param SampleDataContext $sampleDataContext
     * @param CategoryFactory $categoryFactory
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CollectionFactory $categoryCollectionFactory
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        SampleDataContext $sampleDataContext,
        CategoryFactory $categoryFactory,
        CategoryRepositoryInterface $categoryRepository,
        CollectionFactory $categoryCollectionFactory,
        StoreManagerInterface $storeManager
    ) {
        $this->fixtureManager = $sampleDataContext->getFixtureManager();
        $this->csvReader = $sampleDataContext->getCsvReader();
        $this->categoryFactory = $categoryFactory;
        $this->categoryRepository = $categoryRepository;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->storeManager = $storeManager;
    }

    /**
     * Install sample data categories
     *
     * @param array $fixtures
     * @return void
     */
    public function install(array $fixtures)
    {
        foreach ($fixtures as $fileName) {
            $fileName = $this->fixtureManager->getFixture($fileName);
            if (!file_exists($fileName)) {
                continue;
            }

            $rows = $this->csvReader->getData($fileName);
            $header = array_shift($rows);

            foreach ($rows as $row) {
                $data = [];
                foreach ($row as $key => $value) {
                    $data[$header[$key]] = $value;
                }
                $this->createCategory($data);
            }
        }
    }

    /**
     * Create category from data
     *
     * @param array $data
     * @return void
     */
    private function createCategory(array $data)
    {
        $parentId = $this->getParentId($data['path'] ?? '');
        $existingCategory = $this->getCategoryByUrlKey($data['url_key'], $parentId);

        if ($existingCategory) {
            $this->categoryCache[$data['name']] = (int)$existingCategory->getId();
            return;
        }

        /** @var \Magento\Catalog\Model\Category $category */
        $category = $this->categoryFactory->create();
        $category->setName($data['name']);
        $category->setUrlKey($data['url_key']);
        $category->setIsActive((bool)($data['active'] ?? true));
        $category->setIsAnchor((bool)($data['is_anchor'] ?? true));
        $category->setIncludeInMenu((bool)($data['include_in_menu'] ?? true));
        $category->setParentId($parentId);
        $category->setStoreId($this->storeManager->getStore()->getId());

        if (!empty($data['position'])) {
            $category->setPosition((int)$data['position']);
        }

        if (!empty($data['display_mode'])) {
            $category->setDisplayMode($data['display_mode']);
        }

        $category = $this->categoryRepository->save($category);
        $this->categoryCache[$data['name']] = (int)$category->getId();
    }

    /**
     * Get parent category ID from path
     *
     * @param string $path
     * @return int
     */
    private function getParentId(string $path): int
    {
        if (empty($path)) {
            // Return root category
            return (int)$this->storeManager->getStore()->getRootCategoryId();
        }

        $pathParts = explode('/', $path);
        $parentName = end($pathParts);

        if (isset($this->categoryCache[$parentName])) {
            return $this->categoryCache[$parentName];
        }

        // Look up by name
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('name', $parentName);
        $collection->setPageSize(1);

        $category = $collection->getFirstItem();
        if ($category && $category->getId()) {
            $this->categoryCache[$parentName] = (int)$category->getId();
            return (int)$category->getId();
        }

        return (int)$this->storeManager->getStore()->getRootCategoryId();
    }

    /**
     * Get category by URL key
     *
     * @param string $urlKey
     * @param int $parentId
     * @return \Magento\Catalog\Model\Category|null
     */
    private function getCategoryByUrlKey(string $urlKey, int $parentId)
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToFilter('url_key', $urlKey);
        $collection->addAttributeToFilter('parent_id', $parentId);
        $collection->setPageSize(1);

        $category = $collection->getFirstItem();
        return $category && $category->getId() ? $category : null;
    }
}
