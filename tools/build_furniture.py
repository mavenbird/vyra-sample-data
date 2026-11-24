"""Builds Mavenbird_FurnitureSampleData from the Hyva Koti sample data (simple + configurable products, photos)."""
import csv, json, os, re, shutil, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import build  # reuses module_files/write/INSTALLER (build.py runs on import, harmless)

KOTI, BASE = sys.argv[1], sys.argv[2]  # vendor/hyva-themes/koti-sample, app/code/Mavenbird
MOD, ROOT, ATTR, PRE = 'FurnitureSampleData', 'Furniture', 'furniture_option', 'fn-'
d = os.path.join(BASE, MOD)

def read(path):
    with open(os.path.join(KOTI, path), encoding='utf-8', newline='') as f: return list(csv.DictReader(f))

products = read('koti-sample-data-catalog/src/fixtures/SimpleProduct/products.csv') + \
           read('koti-sample-data-configurable/src/fixtures/products.csv')
images = {}
for r in read('koti-sample-data-catalog/src/fixtures/SimpleProduct/images.csv') + \
         read('koti-sample-data-configurable/src/fixtures/images.csv'):
    images.setdefault(r['sku'], []).append(r['image'])

def category(value):
    for c in value.split(','):
        c = c.replace('Default Category/', '', 1)
        if c and 'Test Scenarios' not in c: return c
    return ''

def clean(text):
    return re.sub(r'^Test scenario:[^.]*\.\s*', '', text)

# Child -> option label from parent configurable_variations (multi-attribute values joined by " / ").
child_option, options = {}, []
for p in products:
    if p['product_type'] != 'configurable': continue
    for v in p['configurable_variations'].split('|'):
        parts = dict(x.split('=', 1) for x in v.split(','))
        sku = parts.pop('sku')
        label = ' / '.join(parts.values()).replace('-', ' ').title() if 'gift_card_amount' not in parts \
            else parts['gift_card_amount']
        child_option[sku] = label
        if label not in options: options.append(label)

header = build.HEADER + ['special_price', 'additional_images']
rows, catalog, missing = [], [], 0
for p in products:
    sku, conf = PRE + p['sku'], p['product_type'] == 'configurable'
    imgs = [i for i in images.get(p['sku'], [])]
    for i in imgs:
        src = os.path.join(KOTI, 'koti-sample-data-media/catalog/product' + i)
        if os.path.isfile(src):
            dst = os.path.join(d, 'media/catalog/product' + i)
            os.makedirs(os.path.dirname(dst), exist_ok=True); shutil.copyfile(src, dst)
        else: missing += 1
    child = p['sku'] in child_option
    row = {k: '' for k in header}
    row.update(sku=sku, attribute_set_code=ROOT, product_type=p['product_type'], product_websites='base',
               name=p['name'], description=p['description'], short_description=clean(p['short_description']),
               price=p['price'], special_price=p.get('special_price', ''), weight=p['weight'] or 1,
               product_online=1, tax_class_name='Taxable Goods', visibility=p['visibility'],
               url_key=PRE + p['url_key'], qty=100, is_in_stock=1,
               base_image=imgs[0] if imgs else '', small_image=imgs[0] if imgs else '',
               thumbnail_image=imgs[0] if imgs else '', additional_images=','.join(imgs[1:]))
    if child:
        row['additional_attributes'] = f'{ATTR}={child_option[p["sku"]]}'
    else:
        row['categories'] = f'{ROOT}/' + category(p['categories'])
    if conf:
        row['configurable_variations'] = '|'.join(
            f'sku={PRE}{v.split(",")[0][4:]},{ATTR}={child_option[v.split(",")[0][4:]]}'
            for v in p['configurable_variations'].split('|'))
    rows.append(row)
    if not child:
        catalog.append({'sku': sku, 'name': p['name'], 'price': float(p['price']), 'type': p['product_type'],
                        'department': ROOT, 'category': category(p['categories']),
                        'image': imgs[0] if imgs else '', 'images': imgs})
# Children need their gallery copied too: give the installer every image via the catalog entries.
child_imgs = sorted({i for p in products if p['sku'] in child_option for i in images.get(p['sku'], [])})
if catalog: catalog[0]['images'] = catalog[0]['images'] + [i for i in child_imgs if i not in catalog[0]['images']]

build.module_files(MOD, 'Furniture demo catalog (from Hyva Koti sample data)', build.IMPORT_SEQ,
                   'InstallFurnitureCatalog', '$this->installer->install();')
build.write(f'{d}/Setup/Installer.php', build.INSTALLER.replace('__MODULE__', MOD))
build.write(f'{d}/fixtures/config.json', json.dumps({'root': ROOT, 'store_code': 'furniture', 'attribute_set': ROOT,
            'attribute': {'code': ATTR, 'label': 'Option', 'options': options}}, indent=4, ensure_ascii=False) + '\n')
build.write(f'{d}/fixtures/catalog.json', json.dumps(catalog, indent=2, ensure_ascii=False) + '\n')
with open(f'{d}/fixtures/products.csv', 'w', newline='', encoding='utf-8') as f:
    w = csv.DictWriter(f, header, lineterminator='\n'); w.writeheader(); w.writerows(rows)
tree = {}
for c in catalog: tree[c['category']] = tree.get(c['category'], 0) + 1
build.write(f'{d}/README.md', f"""# Mavenbird Furniture Sample Data

Furniture catalog taken from the Hyva Koti sample data (`vendor/hyva-themes/koti-sample`):
its simple and configurable products, descriptions, prices and photos. Same installer as the other
Mavenbird industry modules. SKUs and URL keys are prefixed `{PRE}` so they never clash with Koti itself.

- Store view `furniture`, root category **Furniture** (Koti's category tree beneath it)
- {len(catalog)} catalog-visible products ({sum(1 for c in catalog if c['type'] == 'configurable')} configurable on `{ATTR}`)
- Koti's own attributes (material, colour, style, …) are not created; variants use one `{ATTR}` attribute

| Category | Products |
|---|---|
""" + '\n'.join(f'| {p} | {n} |' for p, n in tree.items()) + """

## Install
```bash
bin/magento module:enable Mavenbird_FurnitureSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=furniture`.

Koti sample data is © Hyva Themes; check its license (vendor/hyva-themes/koti-sample) before redistributing.
""")
print(f'Furniture: {len(catalog)} products, {len(rows)} rows, {len(tree)} categories, {len(options)} options, missing images {missing}')
