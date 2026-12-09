<?php
declare(strict_types=1);
namespace Mavenbird\ElectronicsSampleData\Setup\Patch\Data;

use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\NonTransactionableInterface;
use Mavenbird\ElectronicsSampleData\Setup\Installer;

/**
 * For stores installed before the bundle/grouped products and photos existed:
 * imports only products that are not in the catalog yet, and photos for products that have none.
 * On a fresh install the first patch already created everything, so this does nothing.
 */
class AddSetsAndPhotos implements DataPatchInterface, NonTransactionableInterface
{
    public function __construct(private Installer $installer) {}
    public function apply() { $this->installer->install(true, true); return $this; }
    public static function getDependencies(): array { return [InstallElectronicsCatalog::class]; }
    public function getAliases(): array { return []; }
}
