"""One-off: moves Mavenbird_FashionSampleData onto the shared installer format.
- catalog.json / products.csv categories become the sub-category paths from assortment.json (e.g. Men/Tops)
- writes fixtures/config.json for the shared Installer
Re-runnable.  Usage: convert_fashion.py <app/code/Mavenbird>"""
import csv, json, os, sys

d = os.path.join(sys.argv[1], 'FashionSampleData')
assortment = json.load(open(f'{d}/fixtures/assortment.json', encoding='utf-8'))

catalog = json.load(open(f'{d}/fixtures/catalog.json', encoding='utf-8'))
for item in catalog:
    if item['sku'] in assortment:
        item['category'] = assortment[item['sku']]
with open(f'{d}/fixtures/catalog.json', 'w', newline='\n', encoding='utf-8') as f:
    json.dump(catalog, f, indent=2, ensure_ascii=False); f.write('\n')

with open(f'{d}/fixtures/products.csv', encoding='utf-8', newline='') as f:
    reader = csv.DictReader(f); header = reader.fieldnames; rows = list(reader)
for r in rows:
    if r['categories'] and r['sku'] in assortment:
        r['categories'] = 'Fashion/' + assortment[r['sku']]
with open(f'{d}/fixtures/products.csv', 'w', newline='', encoding='utf-8') as f:
    w = csv.DictWriter(f, header, lineterminator='\n'); w.writeheader(); w.writerows(rows)

with open(f'{d}/fixtures/config.json', 'w', newline='\n', encoding='utf-8') as f:
    json.dump({'root': 'Fashion', 'store_code': 'fashion', 'attribute_set': 'Fashion',
               'attribute': {'code': 'fashion_size', 'label': 'Size', 'options': ['S', 'M', 'L']}}, f, indent=4)
    f.write('\n')
print('Fashion converted:', len(catalog), 'products')
