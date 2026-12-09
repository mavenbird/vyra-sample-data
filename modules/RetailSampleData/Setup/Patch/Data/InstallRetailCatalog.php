<?php
declare(strict_types=1);
namespace Mavenbird\RetailSampleData\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Mavenbird\RetailSampleData\Setup\Installer;

class InstallRetailCatalog implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(private Installer $installer) {}
    public function apply() { $this->installer->install(); return $this; }
    public static function getDependencies(): array { return []; }
    public function getAliases(): array { return []; }
}
