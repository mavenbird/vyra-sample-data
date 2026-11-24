import csv, json, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from industries import INDUSTRIES
from industries_extra import EXTRA
from wine import WINE
INDUSTRIES = INDUSTRIES + [WINE]

BASE = sys.argv[-1]  # app/code/Mavenbird

def slug(s):
    out = ''.join(ch.lower() if ch.isalnum() else '-' for ch in s)
    while '--' in out: out = out.replace('--', '-')
    return out.strip('-')

HEADER = ['sku','store_view_code','attribute_set_code','product_type','categories','product_websites','name',
          'description','short_description','price','weight','product_online','tax_class_name','visibility',
          'url_key','qty','is_in_stock','additional_attributes','base_image','small_image','thumbnail_image',
          'configurable_variations']

INSTALLER = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'Installer.php.tpl')).read()

def write(path, text):
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w', newline='\n') as f: f.write(text)

def module_files(mod, desc, sequence, patch, patch_body):
    d = os.path.join(BASE, mod)
    write(f'{d}/registration.php', "<?php\nuse Magento\\Framework\\Component\\ComponentRegistrar;\n"
          f"ComponentRegistrar::register(ComponentRegistrar::MODULE, 'Mavenbird_{mod}', __DIR__);\n")
    write(f'{d}/composer.json', json.dumps({'name': 'mavenbird/' + slug(mod.replace('SampleData', '')) + '-sample-data',
          'description': desc, 'type': 'magento2-module', 'license': 'OSL-3.0',
          'autoload': {'files': ['registration.php'], 'psr-4': {f'Mavenbird\\{mod}\\': ''}}}, indent=4) + '\n')
    seq = ''.join(f'            <module name="{m}"/>\n' for m in sequence)
    write(f'{d}/etc/module.xml', '<?xml version="1.0"?>\n<config xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" '
          'xsi:noNamespaceSchemaLocation="urn:magento:framework:Module/etc/module.xsd">\n'
          f'    <module name="Mavenbird_{mod}">\n        <sequence>\n{seq}        </sequence>\n    </module>\n</config>\n')
    write(f'{d}/Setup/Patch/Data/{patch}.php', f"""<?php
declare(strict_types=1);
namespace Mavenbird\\{mod}\\Setup\\Patch\\Data;

use Magento\\Framework\\Setup\\Patch\\DataPatchInterface;
use Magento\\Framework\\Setup\\Patch\\NonTransactionableInterface;
use Mavenbird\\{mod}\\Setup\\Installer;

class {patch} implements DataPatchInterface, NonTransactionableInterface
{{
    public function __construct(private Installer $installer) {{}}
    public function apply() {{ {patch_body} return $this; }}
    public static function getDependencies(): array {{ return []; }}
    public function getAliases(): array {{ return []; }}
}}
""")
    return d

IMPORT_SEQ = ['Magento_CatalogImportExport', 'Magento_ConfigurableImportExport']
summary = []
for ind in (INDUSTRIES if __name__ == '__main__' else []):
    mod, root, code, pre = ind['module'], ind['root'], ind['code'], ind['prefix']
    cats = dict(ind['cats']); cats.update(EXTRA.get(mod, {}))
    catalog, manifest, rows = [], [], []
    seen = set()
    for path, items in cats.items():
        for it in items:
            name, spec, price = it[:3]
            vkey = it[3] if len(it) > 3 else None
            sku = f'{pre}-' + slug(name)
            assert sku not in seen, sku; seen.add(sku)
            image = f'/{pre[0]}/{pre[1]}/{sku}_hero-photo.jpg'
            item = {'sku': sku, 'name': name, 'spec': spec, 'price': float(price),
                    'type': 'configurable' if vkey else 'simple', 'department': root, 'category': path, 'image': image}
            if vkey: item['variants'] = ind['variants'][vkey]
            catalog.append(item)
            manifest.append(dict(item, prompt=(
                f'Use case: product-mockup. One premium photorealistic ecommerce hero photograph for a synthetic '
                f'{root.lower()} store catalog. Product: {name}. Exact physical specification: {spec}. Show ONLY the '
                'item(s) described, correct colour and material, as a clean studio packshot. Entire product inside the '
                'square frame, balanced 75 percent frame coverage, consistent warm ivory seamless studio backdrop, soft '
                'diffused studio light, natural shadows, realistic textures and crisp detail. No brand names, logos, '
                'watermark, readable text, collage, cartoon, illustration, people, hands or faces. Screens off.'),
                source=''))
            text = spec[0].upper() + spec[1:]
            base = dict(store_view_code='', attribute_set_code=root, product_websites='base',
                        description=f'<p>{text}.</p><p>Part of our {root} demo collection. Demo product, not for sale.</p>',
                        short_description=f'{text}.', price=price, weight=1, product_online=1,
                        tax_class_name='Taxable Goods', qty=100, is_in_stock=1, base_image=image, small_image=image,
                        thumbnail_image=image, configurable_variations='', additional_attributes='', categories='')
            variations = []
            for v in (ind['variants'][vkey] if vkey else []):
                child = f'{sku}-{slug(v)}'
                rows.append(dict(base, sku=child, product_type='simple', name=f'{name} - {v}',
                                 visibility='Not Visible Individually', url_key=child,
                                 additional_attributes=f"{ind['attr']}={v}"))
                variations.append(f"sku={child},{ind['attr']}={v}")
            rows.append(dict(base, sku=sku, product_type='configurable' if vkey else 'simple', name=name,
                             categories=f'{root}/{path}', visibility='Catalog, Search', url_key=sku,
                             configurable_variations='|'.join(variations)))
    options = []
    for vals in ind['variants'].values():
        for v in vals:
            if v not in options: options.append(v)
    d = module_files(mod, f'{root} demo catalog', IMPORT_SEQ, f'Install{mod.replace("SampleData", "")}Catalog',
                     '$this->installer->install();')
    write(f'{d}/Setup/Installer.php', INSTALLER.replace('__MODULE__', mod))
    write(f'{d}/fixtures/config.json', json.dumps({'root': root, 'store_code': code, 'attribute_set': root,
          'attribute': {'code': ind['attr'], 'label': ind['label'], 'options': options}}, indent=4) + '\n')
    write(f'{d}/fixtures/catalog.json', json.dumps(catalog, indent=2) + '\n')
    write(f'{d}/media/photorealistic-manifest.json', json.dumps(manifest, indent=4) + '\n')
    os.makedirs(f'{d}/media/catalog/product/{pre[0]}/{pre[1]}', exist_ok=True)
    with open(f'{d}/fixtures/products.csv', 'w', newline='') as f:
        w = csv.DictWriter(f, HEADER, lineterminator='\n'); w.writeheader(); w.writerows(rows)
    tree = {}
    for c in catalog: tree[c['category']] = tree.get(c['category'], 0) + 1
    lines = '\n'.join(f'| {p} | {n} |' for p, n in tree.items())
    nconf = sum(1 for c in catalog if c['type'] == 'configurable')
    write(f'{d}/README.md', f"""# Mavenbird {root} Sample Data

{root} demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `{code}` (reuses the {root} root from `CreateIndustryStores` if present)
- {len(catalog)} catalog-visible products ({nconf} configurable on `{ind['attr']}` – {ind['label']})
- Attribute set `{root}`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
{lines}

## Install
```bash
bin/magento module:enable Mavenbird_{mod}
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store={code}`.

## Photos
Place `media/catalog/product/{pre[0]}/{pre[1]}/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%Install{mod.replace("SampleData", "")}Catalog';` then `bin/magento setup:upgrade`.
""")
    summary.append(f'{mod}: {len(catalog)} products, {nconf} configurable, {len(rows)} rows, {len(tree)} categories')
print('\n'.join(summary))
