<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataBundle\Setup;

use Magento\Framework\Setup;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var \Mavenbird\HyvaSampleDataBundle\Model\Product
     */
    private $productSetup;

    /**
     * @param \Mavenbird\HyvaSampleDataBundle\Model\Product $productSetup
     */
    public function __construct(
        \Mavenbird\HyvaSampleDataBundle\Model\Product $productSetup
    ) {
        $this->productSetup = $productSetup;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        $this->productSetup->install(
            ['Mavenbird_HyvaSampleDataBundle::fixtures/products.csv'],
            ['Mavenbird_HyvaSampleDataBundle::fixtures/images.csv']
        );
    }
}
