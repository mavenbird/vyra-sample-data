"""Writes the shared Installer and the AddSetsAndPhotos data patch into every industry module.
Run after build.py / build_furniture.py / add_sets.py.  Usage: install_patches.py <app/code/Mavenbird>"""
import os, sys

BASE = sys.argv[1]
TOOLS = os.path.dirname(os.path.abspath(__file__))
MODULES = {  # module -> the patch AddSetsAndPhotos runs after
    'FashionSampleData': 'AddFashionDigitalProducts',
    'FootwearSampleData': 'InstallFootwearCatalog', 'HealthcareSampleData': 'InstallHealthcareCatalog',
    'ElectronicsSampleData': 'InstallElectronicsCatalog', 'GroceriesSampleData': 'InstallGroceriesCatalog',
    'AutoPartsSampleData': 'InstallAutoPartsCatalog', 'CosmeticsSampleData': 'InstallCosmeticsCatalog',
    'FitnessSampleData': 'InstallFitnessCatalog', 'MedicareSampleData': 'InstallMedicareCatalog',
    'OrganicSampleData': 'InstallOrganicCatalog', 'FurnitureSampleData': 'InstallFurnitureCatalog',
    'WineSampleData': 'InstallWineCatalog',
}
PATCH = """<?php
declare(strict_types=1);
namespace Mavenbird\\{mod}\\Setup\\Patch\\Data;

use Magento\\Framework\\Setup\\Patch\\DataPatchInterface;
use Magento\\Framework\\Setup\\Patch\\NonTransactionableInterface;
use Mavenbird\\{mod}\\Setup\\Installer;

/**
 * For stores installed before the bundle/grouped products and photos existed:
 * imports only products that are not in the catalog yet, and photos for products that have none.
 * On a fresh install the first patch already created everything, so this does nothing.
 */
class AddSetsAndPhotos implements DataPatchInterface, NonTransactionableInterface
{{
    public function __construct(private Installer $installer) {{}}
    public function apply() {{ $this->installer->install(true, true); return $this; }}
    public static function getDependencies(): array {{ return [{first}::class]; }}
    public function getAliases(): array {{ return []; }}
}}
"""
tpl = open(os.path.join(TOOLS, 'Installer.php.tpl'), encoding='utf-8').read()
for mod, first in MODULES.items():
    d = os.path.join(BASE, mod)
    with open(f'{d}/Setup/Installer.php', 'w', newline='\n', encoding='utf-8') as f:
        f.write(tpl.replace('__MODULE__', mod))
    with open(f'{d}/Setup/Patch/Data/AddSetsAndPhotos.php', 'w', newline='\n', encoding='utf-8') as f:
        f.write(PATCH.format(mod=mod, first=first))
    print('updated', mod)
