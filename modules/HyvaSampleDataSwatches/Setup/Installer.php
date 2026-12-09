<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Mavenbird\HyvaSampleDataSwatches\Setup;

use Magento\Framework\Setup;
use Mavenbird\HyvaSampleDataSwatches\Model\Swatches;

class Installer implements Setup\SampleData\InstallerInterface
{
    /**
     * @var Swatches
     */
    private Swatches $swatches;

    /**
     * @param Swatches $swatches
     */
    public function __construct(Swatches $swatches)
    {
        $this->swatches = $swatches;
    }

    /**
     * {@inheritdoc}
     */
    public function install()
    {
        $this->swatches->install();
    }
}
