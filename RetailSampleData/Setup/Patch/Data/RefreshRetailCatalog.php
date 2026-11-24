<?php
declare(strict_types=1);
namespace Mavenbird\RetailSampleData\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Mavenbird\RetailSampleData\Setup\Installer;

/**
 * Copies products added after the first Retail install (bundles, grouped products, Furniture, Wine)
 * into the Retail store. Existing categories and assignments are reused.
 */
class RefreshRetailCatalog implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(private Installer $installer) {}
    public function apply() { $this->installer->install(); return $this; }
    public static function getDependencies(): array { return [InstallRetailCatalog::class]; }
    public function getAliases(): array { return []; }
}
