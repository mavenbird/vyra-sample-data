"""Generates fixtures for Mavenbird_FootwearSampleData (catalog.json, products.csv, photorealistic-manifest.json)."""
import csv, json, sys, os

OUT = sys.argv[1]
C = True   # configurable
S = False  # simple

SIZES = {'Men': ['7', '8', '9', '10', '11'], 'Women': ['4', '5', '6', '7', '8'],
         'Kids': ['11K', '12K', '13K', '1', '2'], 'Sports': ['6', '7', '8', '9', '10']}

P = [
 # Men / Sneakers
 ('Men/Sneakers', 'White Leather Court Sneakers', 'clean white leather low-top court sneakers with white rubber cupsole', 79, C),
 ('Men/Sneakers', 'Navy Canvas Low-Tops', 'navy blue canvas low-top lace-up sneakers with white rubber sole', 45, C),
 ('Men/Sneakers', 'Grey Knit Slip-On Sneakers', 'heather grey knit slip-on sneakers with light foam sole', 65, S),
 ('Men/Sneakers', 'Black Suede High-Tops', 'black suede high-top sneakers with gum rubber sole', 89, S),
 ('Men/Sneakers', 'Retro Tan Runner Sneakers', 'retro tan suede and beige mesh runner-style sneakers', 75, S),
 ('Men/Sneakers', 'Olive Canvas Hi-Tops', 'olive green canvas high-top sneakers with off-white sole', 49, S),
 # Men / Formal
 ('Men/Formal Shoes', 'Black Cap-Toe Oxfords', 'polished black leather cap-toe oxford dress shoes', 129, C),
 ('Men/Formal Shoes', 'Brown Brogue Derby Shoes', 'chestnut brown leather wingtip brogue derby shoes', 119, C),
 ('Men/Formal Shoes', 'Cognac Penny Loafers', 'cognac brown leather penny loafers', 109, S),
 ('Men/Formal Shoes', 'Burgundy Leather Monk Straps', 'burgundy leather double monk strap shoes', 135, S),
 ('Men/Formal Shoes', 'Dark Brown Suede Tassel Loafers', 'dark brown suede tassel loafers', 99, S),
 ('Men/Formal Shoes', 'Black Patent Evening Shoes', 'glossy black patent leather plain-toe evening shoes', 125, S),
 # Men / Boots
 ('Men/Boots', 'Tan Suede Chukka Boots', 'tan suede ankle chukka boots with crepe sole', 115, C),
 ('Men/Boots', 'Brown Leather Chelsea Boots', 'dark brown leather chelsea boots with elastic side panels', 139, C),
 ('Men/Boots', 'Wheat Nubuck Work Boots', 'wheat yellow nubuck lace-up work boots with lug sole', 149, S),
 ('Men/Boots', 'Black Leather Combat Boots', 'black leather lace-up combat boots with chunky sole', 145, S),
 ('Men/Boots', 'Waxed Leather Moc-Toe Boots', 'reddish brown waxed leather moc-toe lace-up boots with white wedge sole', 159, S),
 ('Men/Boots', 'Grey Insulated Snow Boots', 'charcoal grey insulated waterproof snow boots with faux-fur collar', 129, S),
 # Men / Sandals & Slides
 ('Men/Sandals & Slides', 'Black Rubber Pool Slides', 'black moulded rubber pool slides', 25, C),
 ('Men/Sandals & Slides', 'Brown Leather Fisherman Sandals', 'brown woven leather closed-toe fisherman sandals', 69, S),
 ('Men/Sandals & Slides', 'Two-Strap Cork Sandals', 'two-strap dark brown leather sandals on a cork footbed', 59, S),
 ('Men/Sandals & Slides', 'Navy Sport Sandals', 'navy webbing hook-and-loop sport sandals with rugged sole', 49, S),
 ('Men/Sandals & Slides', 'Tan Leather Flip-Flops', 'tan leather thong flip-flops with flat sole', 35, S),
 # Women / Heels
 ('Women/Heels', 'Nude Pointed Stiletto Pumps', 'nude beige patent pointed-toe stiletto pumps', 89, C),
 ('Women/Heels', 'Black Suede Block-Heel Pumps', 'black suede round-toe block-heel pumps', 79, C),
 ('Women/Heels', 'Red Satin Slingback Heels', 'red satin slingback kitten heels', 85, S),
 ('Women/Heels', 'Gold Strappy Evening Sandals', 'metallic gold strappy high-heel evening sandals', 95, S),
 ('Women/Heels', 'Tan Cork Wedge Sandals', 'tan leather ankle-strap sandals on a cork wedge heel', 69, S),
 ('Women/Heels', 'Black Leather Mules', 'black leather pointed-toe mules with low block heel', 75, S),
 # Women / Flats
 ('Women/Flats', 'Black Ballet Flats', 'black soft leather ballet flats with small bow', 55, C),
 ('Women/Flats', 'Blush Pointed Flats', 'blush pink suede pointed-toe flats', 59, S),
 ('Women/Flats', 'Tan Woven Loafers', 'tan woven leather loafers', 79, S),
 ('Women/Flats', 'Natural Jute Espadrilles', 'cream canvas espadrilles with natural jute rope sole', 39, S),
 ('Women/Flats', 'Silver Embellished Juttis', 'silver embroidered flat juttis with subtle beadwork', 45, S),
 ('Women/Flats', 'Navy Striped Boat Shoes', 'navy leather boat shoes with white stitching and lace', 69, S),
 # Women / Sneakers
 ('Women/Sneakers', 'White Platform Sneakers', 'white leather platform low-top sneakers', 85, C),
 ('Women/Sneakers', 'Blush Knit Trainers', 'blush pink knit lace-up trainers with white foam sole', 69, C),
 ('Women/Sneakers', 'Cream Canvas Slip-Ons', 'cream canvas slip-on sneakers with white sole', 39, S),
 ('Women/Sneakers', 'Lilac Retro Runners', 'lilac and white suede-mesh retro runner sneakers', 79, S),
 ('Women/Sneakers', 'Black Sock-Knit Sneakers', 'black stretch sock-knit high-collar sneakers', 75, S),
 ('Women/Sneakers', 'Metallic Silver Low-Tops', 'metallic silver leather low-top sneakers', 89, S),
 # Women / Boots
 ('Women/Boots', 'Black Leather Ankle Boots', 'black leather ankle boots with side zip and block heel', 119, C),
 ('Women/Boots', 'Cognac Knee-High Riding Boots', 'cognac brown leather knee-high flat riding boots', 179, C),
 ('Women/Boots', 'Taupe Suede Heeled Booties', 'taupe suede pointed heeled ankle booties', 109, S),
 ('Women/Boots', 'Black Lug-Sole Chelsea Boots', 'black leather chelsea boots with chunky lug sole', 129, S),
 ('Women/Boots', 'Cream Shearling-Lined Boots', 'cream suede mid-calf boots with shearling lining', 139, S),
 ('Women/Boots', 'White Western Ankle Boots', 'off-white leather western ankle boots with stitched shaft', 135, S),
 # Women / Sandals
 ('Women/Sandals', 'Tan Leather Slide Sandals', 'tan leather wide-strap flat slide sandals', 49, C),
 ('Women/Sandals', 'Gold Toe-Ring Sandals', 'gold metallic flat toe-ring sandals', 45, S),
 ('Women/Sandals', 'Black Gladiator Sandals', 'black leather multi-strap flat gladiator sandals', 65, S),
 ('Women/Sandals', 'White Chunky Sport Sandals', 'white chunky-sole strappy sport sandals', 59, S),
 ('Women/Sandals', 'Woven Raffia Slides', 'natural woven raffia flat slides', 39, S),
 ('Women/Sandals', 'Rose Kolhapuri Chappals', 'rose-tan handcrafted leather kolhapuri chappals', 35, S),
 # Kids / Sneakers
 ('Kids/Sneakers', 'Kids Light-Up Sneakers', 'child-sized white and blue sneakers with hook-and-loop straps and light-up sole', 39, C),
 ('Kids/Sneakers', 'Kids Rainbow Canvas High-Tops', 'child-sized white canvas high-tops with muted rainbow trim', 35, C),
 ('Kids/Sneakers', 'Kids Navy Velcro Trainers', 'child-sized navy mesh trainers with two hook-and-loop straps', 32, S),
 ('Kids/Sneakers', 'Kids Pink Glitter Sneakers', 'child-sized soft pink glitter low-top sneakers', 34, S),
 ('Kids/Sneakers', 'Kids Dino Slip-On Sneakers', 'child-sized green slip-on canvas sneakers with small dinosaur print', 29, S),
 # Kids / School Shoes
 ('Kids/School Shoes', 'Kids Black School Shoes', 'child-sized black leather hook-and-loop school shoes', 42, C),
 ('Kids/School Shoes', 'Kids Mary Jane School Shoes', 'child-sized black patent mary jane shoes with buckle strap', 39, S),
 ('Kids/School Shoes', 'Kids Lace-Up Brogues', 'child-sized black leather lace-up brogue school shoes', 45, S),
 ('Kids/School Shoes', 'Kids White PT Shoes', 'child-sized plain white canvas PT shoes', 19, S),
 ('Kids/School Shoes', 'Kids Brown T-Bar Shoes', 'child-sized brown leather t-bar shoes', 38, S),
 # Kids / Sandals & Boots
 ('Kids/Sandals & Boots', 'Kids Yellow Rain Boots', 'child-sized mustard yellow rubber rain boots', 25, C),
 ('Kids/Sandals & Boots', 'Kids Blue Sport Sandals', 'child-sized blue closed-toe sport sandals with straps', 27, S),
 ('Kids/Sandals & Boots', 'Kids Pink Jelly Sandals', 'child-sized translucent pink jelly sandals', 18, S),
 ('Kids/Sandals & Boots', 'Kids Fleece-Lined Snow Boots', 'child-sized red waterproof snow boots with fleece lining', 45, S),
 ('Kids/Sandals & Boots', 'Baby Soft Leather Booties', 'baby soft tan leather crib booties', 22, S),
 # Sports / Running
 ('Sports/Running', 'Cloudstride Road Running Shoes', 'grey and neon-coral mesh road running shoes with thick foam midsole', 119, C),
 ('Sports/Running', 'Tempo Lightweight Racers', 'white and electric blue lightweight racing running shoes', 129, C),
 ('Sports/Running', 'Daily Cushion Trainers', 'black mesh daily running shoes with white cushioned midsole', 99, S),
 ('Sports/Running', 'Trail Grip Running Shoes', 'olive and orange trail running shoes with aggressive lugs', 125, S),
 ('Sports/Running', 'Reflective Night Runners', 'charcoal running shoes with reflective silver overlays', 109, S),
 # Sports / Training & Court
 ('Sports/Training & Court', 'Cross Training Shoes', 'black and white low-profile cross training shoes', 95, C),
 ('Sports/Training & Court', 'White Tennis Court Shoes', 'white and green tennis court shoes with herringbone sole', 99, S),
 ('Sports/Training & Court', 'Indoor Court Badminton Shoes', 'white and blue indoor court shoes with gum sole', 85, S),
 ('Sports/Training & Court', 'Mid-Top Basketball Shoes', 'red and black mid-top basketball shoes', 135, S),
 ('Sports/Training & Court', 'Studded Football Boots', 'black and yellow firm-ground football boots with studs', 89, S),
 # Sports / Hiking & Outdoor
 ('Sports/Hiking & Outdoor', 'Waterproof Hiking Boots', 'brown and grey waterproof mid hiking boots with lug sole', 149, C),
 ('Sports/Hiking & Outdoor', 'Low Hiking Shoes', 'grey and teal low-cut hiking shoes', 115, S),
 ('Sports/Hiking & Outdoor', 'Water Shoes', 'black and blue quick-dry water shoes with drainage holes', 39, S),
 ('Sports/Hiking & Outdoor', 'Insulated Winter Hikers', 'black insulated winter hiking boots with red laces', 165, S),
 ('Sports/Hiking & Outdoor', 'Outdoor Recovery Clogs', 'sage green foam outdoor clogs', 45, S),
 # Accessories / Socks
 ('Accessories/Socks', 'Cushioned Running Socks Pack', 'three pairs white cushioned ankle running socks', 18, S),
 ('Accessories/Socks', 'Merino Hiking Socks', 'grey and orange merino wool crew hiking socks', 22, S),
 ('Accessories/Socks', 'No-Show Liner Socks Pack', 'five pairs beige and black no-show liner socks', 15, S),
 ('Accessories/Socks', 'Ribbed Dress Socks Pack', 'three pairs navy, charcoal and black ribbed dress socks', 19, S),
 ('Accessories/Socks', 'Kids Animal Socks Pack', 'five pairs child-sized colourful animal-print socks', 14, S),
 # Accessories / Shoe Care
 ('Accessories/Shoe Care', 'Leather Shoe Care Kit', 'wooden box shoe care kit with horsehair brushes, polish tins and cloth', 39, S),
 ('Accessories/Shoe Care', 'Suede Cleaning Brush Set', 'suede brush and crepe eraser set', 15, S),
 ('Accessories/Shoe Care', 'Sneaker Cleaning Kit', 'sneaker cleaning kit with foam bottle, brush and microfibre cloth', 24, S),
 ('Accessories/Shoe Care', 'Cedar Shoe Trees', 'pair of natural cedar wood shoe trees', 29, S),
 ('Accessories/Shoe Care', 'Waterproofing Protector Spray', 'plain unbranded aerosol can of shoe waterproofing spray', 12, S),
 # Accessories / Insoles & Laces
 ('Accessories/Insoles & Laces', 'Memory Foam Insoles', 'pair of grey memory foam insoles', 16, S),
 ('Accessories/Insoles & Laces', 'Arch Support Insoles', 'pair of blue and black arch support orthotic insoles', 29, S),
 ('Accessories/Insoles & Laces', 'Waxed Cotton Laces Set', 'four pairs of waxed cotton round laces in black, brown, tan and white', 9, S),
 ('Accessories/Insoles & Laces', 'Flat Sneaker Laces Pack', 'five pairs of flat sneaker laces in assorted colours', 8, S),
 ('Accessories/Insoles & Laces', 'Leather Shoe Horn', 'long brown leather and steel shoe horn', 14, S),
]

def slug(s):
    out = ''.join(ch.lower() if ch.isalnum() else '-' for ch in s)
    while '--' in out: out = out.replace('--', '-')
    return out.strip('-')

HEADER = ['sku','store_view_code','attribute_set_code','product_type','categories','product_websites','name',
          'description','short_description','price','weight','product_online','tax_class_name','visibility',
          'url_key','qty','is_in_stock','additional_attributes','base_image','small_image','thumbnail_image',
          'configurable_variations']

catalog, manifest, rows = [], [], []
for path, name, spec, price, conf in P:
    sku = 'fw-' + slug(name)
    image = '/f/w/' + sku + '_hero-photo.jpg'
    dept = path.split('/')[0]
    item = {'sku': sku, 'name': name, 'spec': spec, 'price': float(price),
            'type': 'configurable' if conf else 'simple', 'department': 'Footwear',
            'category': path, 'image': image}
    if conf: item['sizes'] = SIZES[dept]
    catalog.append(item)
    view = ('Show only the shoe or footwear item, a single pair angled three-quarter view, no feet or legs.'
            if dept != 'Accessories' else 'Show the product alone as a clean studio packshot.')
    manifest.append(dict(item, prompt=(
        'Use case: product-mockup. One premium photorealistic ecommerce hero photograph for a synthetic '
        f'footwear store catalog. Product: {name}. Exact physical specification: {spec}. {view} '
        'Entire product inside the square frame, balanced 75 percent frame coverage, consistent warm ivory '
        'seamless studio backdrop, soft diffused studio light, natural shadows, realistic textures and crisp '
        'detail. No brand names, logos, watermark, text, collage, cartoon, illustration, people, hands or faces.'),
        source=''))
    desc = f'<p>{spec[0].upper() + spec[1:]}.</p><p>Part of our Footwear demo collection.</p>'
    short = spec[0].upper() + spec[1:] + '.'
    base = dict(store_view_code='', attribute_set_code='Footwear', product_websites='base', description=desc,
                short_description=short, price=price, weight=0.9 if dept != 'Accessories' else 0.3,
                product_online=1, tax_class_name='Taxable Goods', qty=100, is_in_stock=1,
                base_image=image, small_image=image, thumbnail_image=image,
                configurable_variations='', additional_attributes='', categories='')
    variations = []
    if conf:
        for size in item['sizes']:
            child = f'{sku}-{size.lower()}'
            rows.append(dict(base, sku=child, product_type='simple', name=f'{name} - {size}',
                             visibility='Not Visible Individually', url_key=child,
                             additional_attributes=f'footwear_size={size}'))
            variations.append(f'sku={child},footwear_size={size}')
    rows.append(dict(base, sku=sku, product_type='configurable' if conf else 'simple', name=name,
                     categories='Footwear/' + path, visibility='Catalog, Search', url_key=sku,
                     configurable_variations='|'.join(variations)))

os.makedirs(os.path.join(OUT, 'fixtures'), exist_ok=True)
os.makedirs(os.path.join(OUT, 'media'), exist_ok=True)
with open(os.path.join(OUT, 'fixtures', 'catalog.json'), 'w', newline='\n') as f: json.dump(catalog, f, indent=2)
with open(os.path.join(OUT, 'media', 'photorealistic-manifest.json'), 'w', newline='\n') as f: json.dump(manifest, f, indent=4)
with open(os.path.join(OUT, 'fixtures', 'products.csv'), 'w', newline='') as f:
    w = csv.DictWriter(f, HEADER, lineterminator='\n'); w.writeheader(); w.writerows(rows)
cats = sorted({p[0] for p in P})
print(len(P), 'products,', sum(1 for p in P if p[4]), 'configurable,', len(rows), 'csv rows,', len(cats), 'categories')
for c in cats: print(' ', c, sum(1 for p in P if p[0] == c))
