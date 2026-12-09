<?php
declare(strict_types=1);
namespace Mavenbird\FashionSampleData\Setup\Patch\Data;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Action;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Magento\Store\Model\StoreManagerInterface;

class AddFashionDigitalProducts implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(
        private ExpandFashionAssortment $assortment,
        private ProductRepositoryInterface $products,
        private Action $attributes,
        private StoreManagerInterface $stores
    ) {}

    public function apply()
    {
        $this->assortment->apply();
        $storeId = (int) $this->stores->getStore('fashion')->getId();
        foreach ([25, 50, 100] as $amount) {
            try {
                $product = $this->products->get('gc-' . $amount);
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                continue; // gift cards come from the Jewelry sample data; skip if not installed
            }
            $description = '<p>Demo gift-card product for the Fashion catalog. '
                . 'This virtual sample does not issue a redeemable code or store-credit balance.</p>';
            $this->attributes->updateAttributes([(int) $product->getId()], [
                'name' => 'Demo e-Gift Card ' . $amount,
                'description' => $description,
                'short_description' => $description,
            ], $storeId);
        }
        return $this;
    }

    public static function getDependencies(): array { return [ExpandFashionAssortment::class]; }
    public function getAliases(): array { return []; }
}
