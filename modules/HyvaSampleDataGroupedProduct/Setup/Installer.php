<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataGroupedProduct\Setup;

use Magento\Framework\Setup;
use Magento\Framework\Setup\SampleData\Context as SampleDataContext;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var \Mavenbird\HyvaSampleDataGroupedProduct\Model\Product
     */
    private $productSetup;

    /**
     * @param \Mavenbird\HyvaSampleDataGroupedProduct\Model\Product $productSetup
     * @param SampleDataContext $sampleDataContext
     */
    public function __construct(
        \Mavenbird\HyvaSampleDataGroupedProduct\Model\Product $productSetup,
        SampleDataContext $sampleDataContext
    ) {
        $this->productSetup = $productSetup;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        $this->productSetup->install(
            ['Mavenbird_HyvaSampleDataGroupedProduct::fixtures/products.csv'],
            ['Mavenbird_HyvaSampleDataGroupedProduct::fixtures/images.csv']
        );
    }
}
