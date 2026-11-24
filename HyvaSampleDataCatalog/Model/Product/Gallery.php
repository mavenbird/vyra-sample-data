<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Model\Product;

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
     * Install gallery images for a product that is swapped in by a swatch selection
     *
     * A configurable variant is never browsed directly — it is swapped into the page
     * by the swatch JS, and the listing and the detail page each pick a *different*
     * image out of the variant:
     *
     * - The LISTING calls swatches/ajax/media, which returns the gallery entry that
     *   carries the `image` (base) role — Swatches\Helper\Data::isMainImage().
     * - The DETAIL page replaces the gallery with the variant's entries sorted by
     *   position and activates the first slide — the theme's configurable-options.phtml
     *   (sortImagesByPosition) and gallery.phtml (gallery-slide-dyn-0).
     *
     * So the two are set independently: base role = hero, so a swatch click in the
     * listing grid shows the clean studio shot, and gallery position 1 = inhabited,
     * so the same click on the detail page opens the lived-in shot.
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return void
     */
    public function installVariant($product)
    {
        if (!empty($this->images[$product->getSku()])) {
            $this->storeImage($product, $this->images[$product->getSku()], true);
        }
    }

    /**
     * Save image information to DB
     *
     * @param \Magento\Catalog\Model\Product $product
     * @param array $images
     * @param bool $isSwatchVariant Order and role images for swatch swapping
     * @return void
     */
    private function storeImage($product, array $images, bool $isSwatchVariant = false)
    {
        if ($isSwatchVariant) {
            $images = $this->leadWithInhabited($images);
        }

        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $productId = $product->getData($linkField);
        $baseImage = '';
        $heroImage = '';
        $position = 1;
        $mediaAttribute = $this->eavConfig->getAttribute('catalog_product', 'media_gallery');

        foreach ($images as $imageData) {
            $image = is_array($imageData) ? ($imageData['image'] ?? '') : $imageData;
            $label = is_array($imageData) ? trim((string) ($imageData['label'] ?? '')) : '';
            if (empty($image)) {
                continue;
            }

            // Track hero image for small_image and thumbnail
            if (strpos($image, '_hero') !== false) {
                $heroImage = $image;
            }
            // Prefer _inhabited for base image, fallback to _hero, then first image
            if (strpos($image, '_inhabited') !== false) {
                $baseImage = $image;
            } elseif (empty($baseImage) && strpos($image, '_hero') !== false) {
                $baseImage = $image;
            } elseif (empty($baseImage)) {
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

        // Set base image (product detail page), small image (grid), and thumbnail (cart)
        if ($baseImage) {
            $imageAttribute = $product->getResource()->getAttribute('image');
            $smallImageAttribute = $product->getResource()->getAttribute('small_image');
            $thumbnailAttribute = $product->getResource()->getAttribute('thumbnail');
            $adapter = $product->getResource()->getConnection();

            // Use hero for small_image and thumbnail, fallback to baseImage if no hero
            $smallThumbnailImage = $heroImage ?: $baseImage;

            // A swatch variant carries the hero as its base role, because that is the
            // image the listing grid swaps in. Everything else prefers the inhabited
            // shot, which is what its detail page opens on.
            $mainImage = $isSwatchVariant ? $smallThumbnailImage : $baseImage;

            // Set base image (listing swatch swap for variants, detail page otherwise)
            $table = $imageAttribute->getBackend()->getTable();
            $adapter->insertOnDuplicate($table, [
                $linkField => $productId,
                'attribute_id' => $imageAttribute->getId(),
                'value' => $mainImage,
            ], ['value']);

            // Set small_image (product grid) - uses hero
            $table = $smallImageAttribute->getBackend()->getTable();
            $adapter->insertOnDuplicate($table, [
                $linkField => $productId,
                'attribute_id' => $smallImageAttribute->getId(),
                'value' => $smallThumbnailImage,
            ], ['value']);

            // Set thumbnail (cart) - uses hero
            $table = $thumbnailAttribute->getBackend()->getTable();
            $adapter->insertOnDuplicate($table, [
                $linkField => $productId,
                'attribute_id' => $thumbnailAttribute->getId(),
                'value' => $smallThumbnailImage,
            ], ['value']);
        }
    }

    /**
     * Move the inhabited image to the front so it is saved at gallery position 1
     *
     * The detail page activates the lowest-positioned entry of a swapped-in variant,
     * so position 1 decides what a swatch click shows there. Products without an
     * inhabited image are returned untouched and keep leading with the hero.
     *
     * @param array $images
     * @return array
     */
    private function leadWithInhabited(array $images): array
    {
        $inhabited = [];
        $rest = [];

        foreach ($images as $imageData) {
            $image = is_array($imageData) ? ($imageData['image'] ?? '') : $imageData;
            if (strpos((string) $image, '_inhabited') !== false) {
                $inhabited[] = $imageData;
            } else {
                $rest[] = $imageData;
            }
        }

        return array_merge($inhabited, $rest);
    }
}
