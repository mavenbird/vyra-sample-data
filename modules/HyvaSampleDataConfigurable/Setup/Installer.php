<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataConfigurable\Setup;

use Magento\Framework\Setup;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var \Mavenbird\HyvaSampleDataConfigurable\Model\Product
     */
    private $productSetup;

    /**
     * @param \Mavenbird\HyvaSampleDataConfigurable\Model\Product $productSetup
     */
    public function __construct(
        \Mavenbird\HyvaSampleDataConfigurable\Model\Product $productSetup
    ) {
        $this->productSetup = $productSetup;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        $this->productSetup->install(
            ['Mavenbird_HyvaSampleDataConfigurable::fixtures/products.csv'],
            ['Mavenbird_HyvaSampleDataConfigurable::fixtures/images.csv']
        );
    }
}
