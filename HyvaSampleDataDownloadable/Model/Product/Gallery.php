<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataDownloadable\Model\Product;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ResourceModel\Product\Gallery as GalleryResource;
use Magento\Eav\Model\Config;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;
use Magento\Store\Model\Store;

class Gallery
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
     * @var GalleryResource
     */
    private $galleryResource;

    /**
     * @var Config
     */
    private $eavConfig;

    /**
     * @var MetadataPool
     */
    private $metadataPool;

    /**
     * @var array
     */
    private $images = [];

    /**
     * @param SampleDataContext $sampleDataContext
     * @param GalleryResource $galleryResource
     * @param Config $eavConfig
     * @param MetadataPool $metadataPool
     */
    public function __construct(
        SampleDataContext $sampleDataContext,
        GalleryResource $galleryResource,
        Config $eavConfig,
        MetadataPool $metadataPool
    ) {
        $this->fixtureManager = $sampleDataContext->getFixtureManager();
        $this->csvReader = $sampleDataContext->getCsvReader();
        $this->galleryResource = $galleryResource;
        $this->eavConfig = $eavConfig;
        $this->metadataPool = $metadataPool;
    }

    /**
     * Set fixtures
     *
     * @param array $fixtures
     * @return void
     */
    public function setFixtures(array $fixtures)
    {
        $this->images = [];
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
                $this->images[$data['sku']][] = [
                    'image' => $data['image'],
                    'label' => $data['label'] ?? '',
                ];
            }
        }
    }

    /**
     * Install gallery images for product
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return void
     */
    public function install($product)
    {
        if (!empty($this->images[$product->getSku()])) {
            $this->storeImage($product, $this->images[$product->getSku()]);
        }
    }

    /**
     * Save image information to DB
     *
     * @param \Magento\Catalog\Model\Product $product
     * @param array $images
     * @return void
     */
    private function storeImage($product, array $images)
    {
        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $productId = $product->getData($linkField);
        $baseImage = '';
        $position = 1;
        $mediaAttribute = $this->eavConfig->getAttribute('catalog_product', 'media_gallery');

        foreach ($images as $imageData) {
            $image = is_array($imageData) ? ($imageData['image'] ?? '') : $imageData;
            $label = is_array($imageData) ? trim((string) ($imageData['label'] ?? '')) : '';
            if (empty($image)) {
                continue;
            }

            // First image or image with _hero in name is the base image
            if (strpos($image, '_hero') !== false || empty($baseImage)) {
                $baseImage = $image;
            }

            $id = $this->galleryResource->insertGallery([
                'attribute_id' => $mediaAttribute->getAttributeId(),
                'value' => $image,
            ]);

            $this->galleryResource->insertGalleryValueInStore([
                'value_id' => $id,
                'store_id' => Store::DEFAULT_STORE_ID,
                $linkField => $productId,
                'label' => $label !== '' ? $label : 'Image',
                'position' => $position,
                'disabled' => 0,
            ]);

            $this->galleryResource->bindValueToEntity($id, $productId);
            $position++;
        }

        // Set base image, small image, and thumbnail
        if ($baseImage) {
            $imageAttribute = $product->getResource()->getAttribute('image');
            $smallImageAttribute = $product->getResource()->getAttribute('small_image');
            $thumbnailAttribute = $product->getResource()->getAttribute('thumbnail');
            $adapter = $product->getResource()->getConnection();

            foreach ([$imageAttribute, $smallImageAttribute, $thumbnailAttribute] as $attribute) {
                $table = $attribute->getBackend()->getTable();
                $data = [
                    $linkField => $productId,
                    'attribute_id' => $attribute->getId(),
                    'value' => $baseImage,
                ];
                $adapter->insertOnDuplicate($table, $data, ['value']);
            }
        }
    }
}
