"""Adds one bundle and one grouped product per department to industry sample-data modules.
Reuses existing simple products (as options / associated items) and their photos.
Re-runnable: previously generated set rows are replaced.
Usage: add_sets.py <module dir> [<module dir> ...]"""
import csv, json, os, re, sys

BUNDLE_COLS = ['bundle_values', 'bundle_price_type', 'bundle_price_view', 'bundle_sku_type',
               'bundle_weight_type', 'shipment_type', 'associated_skus']

def slug(s):
    return re.sub(r'-+', '-', re.sub(r'[^a-z0-9]', '-', s.lower())).strip('-')

def process(d):
    cat_path, csv_path = f'{d}/fixtures/catalog.json', f'{d}/fixtures/products.csv'
    config = json.load(open(f'{d}/fixtures/config.json', encoding='utf-8'))
    root = config['root']
    catalog = [c for c in json.load(open(cat_path, encoding='utf-8')) if c['type'] not in ('bundle', 'grouped')]
    with open(csv_path, encoding='utf-8', newline='') as f:
        reader = csv.DictReader(f); header = list(reader.fieldnames); rows = list(reader)
    rows = [r for r in rows if r['product_type'] not in ('bundle', 'grouped')]
    header += [c for c in BUNDLE_COLS if c not in header]
    pre = catalog[0]['sku'].split('-')[0]
    attr_set = rows[0]['attribute_set_code']
    by_sku = {r['sku']: r for r in rows}

    # department -> subcategory -> simple catalog items
    depts = {}
    for c in catalog:
        if c['type'] != 'simple' or '/' not in c['category']: continue
        dept = c['category'].split('/')[0]
        depts.setdefault(dept, {}).setdefault(c['category'], []).append(c)

    new_rows, new_items = [], []
    for dept, subs in depts.items():
        groups = [(path, items) for path, items in subs.items() if len(items) >= 2][:3]
        if not groups: continue
        image = groups[0][1][0]['image']
        base = {k: '' for k in header}
        base.update(attribute_set_code=attr_set, product_websites='base', product_online=1,
                    tax_class_name='Taxable Goods', visibility='Catalog, Search', qty=0, is_in_stock=1,
                    weight=0, categories=f'{root}/{dept}', base_image=image, small_image=image,
                    thumbnail_image=image)
        if 'additional_images' in base: base['additional_images'] = ''

        # Bundle: one radio option per subcategory, 3 choices each, price = sum of chosen items.
        names = [p.split('/')[-1] for p, _ in groups]
        values = []
        for path, items in groups:
            label = path.split('/')[-1]
            for i, item in enumerate(items[:3]):
                values.append(f'name={label},type=radio,required=1,sku={item["sku"]},price=0,'
                              f'default={1 if i == 0 else 0},default_qty=1,price_type=fixed')
        name = f'Build Your Own {dept} Set'
        sku = f'{pre}-bundle-{slug(dept)}'
        text = f'Pick one item each from {", ".join(names[:-1]) + " and " + names[-1] if len(names) > 1 else names[0]} to build your own {dept.lower()} set.'
        desc = f'<p>{text}</p><p><strong>How it works:</strong> the price is the sum of the items you pick, and every item is also sold separately.</p>'
        new_rows.append(dict(base, sku=sku, product_type='bundle', name=name, url_key=sku, price='',
                             description=desc, short_description=text, bundle_values='|'.join(values),
                             bundle_price_type='dynamic', bundle_price_view='Price range',
                             bundle_sku_type='dynamic', bundle_weight_type='dynamic', shipment_type='together'))
        new_items.append({'sku': sku, 'name': name, 'type': 'bundle', 'department': root, 'category': dept,
                          'image': image, 'price': 0.0})

        # Grouped: first item of each of up to 4 subcategories.
        picks = [items[0] for _, items in list(subs.items())[:4]]
        if len(picks) < 2: picks = groups[0][1][:3]
        name = f'{dept} Essentials Collection'
        sku = f'{pre}-set-{slug(dept)}'
        listed = ', '.join(p['name'] for p in picks)
        text = f'A ready-made {dept.lower()} collection: {listed}.'
        desc = f'<p>{text}</p><p>Buy the whole collection or set the quantity for each item.</p>'
        image = picks[0]['image']
        new_rows.append(dict(base, sku=sku, product_type='grouped', name=name, url_key=sku, price='',
                             description=desc, short_description=text, base_image=image, small_image=image,
                             thumbnail_image=image, associated_skus=','.join(f'{p["sku"]}=1' for p in picks)))
        new_items.append({'sku': sku, 'name': name, 'type': 'grouped', 'department': root, 'category': dept,
                          'image': image, 'price': 0.0})

    for r in new_rows:
        for k in r: r[k] = '' if r[k] is None else r[k]
    with open(csv_path, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, header, lineterminator='\n'); w.writeheader(); w.writerows(rows + new_rows)
    with open(cat_path, 'w', newline='\n', encoding='utf-8') as f:
        json.dump(catalog + new_items, f, indent=2, ensure_ascii=False); f.write('\n')

    xml_path = f'{d}/etc/module.xml'
    xml = open(xml_path, encoding='utf-8').read()
    for m in ('Magento_BundleImportExport', 'Magento_GroupedImportExport'):
        if m not in xml:
            xml = xml.replace('        </sequence>', f'            <module name="{m}"/>\n        </sequence>')
    open(xml_path, 'w', newline='\n', encoding='utf-8').write(xml)
    b = sum(1 for i in new_items if i['type'] == 'bundle')
    print(f'{os.path.basename(d)}: +{b} bundle, +{len(new_items) - b} grouped, total visible {len(catalog) + len(new_items)}')

for d in sys.argv[1:]:
    process(d.rstrip('/'))
