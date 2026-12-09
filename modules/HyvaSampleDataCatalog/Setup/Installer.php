<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataCatalog\Setup;

use Magento\Framework\Setup;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var \Mavenbird\HyvaSampleDataCatalog\Model\Category
     */
    private $categorySetup;

    /**
     * @var \Mavenbird\HyvaSampleDataCatalog\Model\Attribute
     */
    private $attributeSetup;

    /**
     * @var \Mavenbird\HyvaSampleDataCatalog\Model\Product
     */
    private $productSetup;

    /**
     * @var \Mavenbird\HyvaSampleDataCatalog\Model\TierPrice
     */
    private $tierPriceSetup;

    /**
     * @param \Mavenbird\HyvaSampleDataCatalog\Model\Category $categorySetup
     * @param \Mavenbird\HyvaSampleDataCatalog\Model\Attribute $attributeSetup
     * @param \Mavenbird\HyvaSampleDataCatalog\Model\Product $productSetup
     * @param \Mavenbird\HyvaSampleDataCatalog\Model\TierPrice $tierPriceSetup
     */
    public function __construct(
        \Mavenbird\HyvaSampleDataCatalog\Model\Category $categorySetup,
        \Mavenbird\HyvaSampleDataCatalog\Model\Attribute $attributeSetup,
        \Mavenbird\HyvaSampleDataCatalog\Model\Product $productSetup,
        \Mavenbird\HyvaSampleDataCatalog\Model\TierPrice $tierPriceSetup
    ) {
        $this->categorySetup = $categorySetup;
        $this->attributeSetup = $attributeSetup;
        $this->productSetup = $productSetup;
        $this->tierPriceSetup = $tierPriceSetup;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        $this->attributeSetup->install(['Mavenbird_HyvaSampleDataCatalog::fixtures/attributes.csv']);
        $this->categorySetup->install(['Mavenbird_HyvaSampleDataCatalog::fixtures/categories.csv']);
        $this->productSetup->install(
            [
                'Mavenbird_HyvaSampleDataCatalog::fixtures/SimpleProduct/products.csv',
                'Mavenbird_HyvaSampleDataCatalog::fixtures/VirtualProduct/products.csv',
            ],
            [
                'Mavenbird_HyvaSampleDataCatalog::fixtures/SimpleProduct/images.csv',
                'Mavenbird_HyvaSampleDataCatalog::fixtures/VirtualProduct/images.csv',
            ]
        );

        // Tier prices come last: the advanced_pricing entity matches on SKU, so
        // the products must already exist.
        $this->tierPriceSetup->install(
            ['Mavenbird_HyvaSampleDataCatalog::fixtures/tier_prices.csv']
        );
    }
}
