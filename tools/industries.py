# Product data for industry sample-data modules.
# Each industry: module, root (store/root category name), code (store code), prefix (sku prefix, 2 letters),
# attr (configurable attribute code), label, variants {key: [values]}, noun (prompt hint),
# cats {path: [(name, spec, price[, variantKey]) ...]}

INDUSTRIES = [
{
 'module': 'HealthcareSampleData', 'root': 'Healthcare', 'code': 'healthcare', 'prefix': 'hc',
 'attr': 'healthcare_size', 'label': 'Size', 'variants': {'s': ['S', 'M', 'L'], 'g': ['S', 'M', 'L', 'XL']},
 'cats': {
  'Medical Devices/Monitors': [
   ('Digital Blood Pressure Monitor', 'white upper-arm digital blood pressure monitor with grey cuff', 45),
   ('Fingertip Pulse Oximeter', 'compact white and blue fingertip pulse oximeter', 25),
   ('Infrared Forehead Thermometer', 'white non-contact infrared forehead thermometer', 29),
   ('Digital Stick Thermometer', 'slim white digital stick thermometer with case', 9),
   ('Blood Glucose Monitor Kit', 'compact glucose meter kit in zip case with lancing device', 35),
   ('Smart Body Weight Scale', 'white glass digital bathroom scale', 39)],
  'Medical Devices/Respiratory': [
   ('Compact Nebulizer Machine', 'white portable compressor nebulizer with mask and tubing', 59),
   ('Mesh Pocket Nebulizer', 'small handheld white mesh nebulizer', 69),
   ('Steam Inhaler', 'white facial steam inhaler with mask', 32),
   ('Peak Flow Meter', 'clear plastic peak flow meter', 15),
   ('Spacer Chamber for Inhalers', 'clear spacer chamber with mouthpiece', 12),
   ('Cool Mist Humidifier', 'white tabletop cool mist humidifier', 49)],
  'First Aid/Kits & Dressings': [
   ('Home First Aid Kit', 'red zip first aid pouch open with bandages and supplies', 29),
   ('Travel First Aid Pouch', 'small red travel first aid pouch', 15),
   ('Sterile Gauze Pads Box', 'box of sterile gauze pads with a few pads beside it', 8),
   ('Assorted Fabric Plasters', 'box of assorted fabric plasters spilled beside it', 6),
   ('Elastic Crepe Bandage', 'rolled beige elastic crepe bandage with clips', 5),
   ('Instant Cold Packs', 'two white instant cold compress packs', 9)],
  'First Aid/Hot & Cold Therapy': [
   ('Rubber Hot Water Bottle', 'ribbed red rubber hot water bottle with knitted cover', 14),
   ('Reusable Gel Ice Pack', 'blue reusable gel ice pack', 10),
   ('Electric Heating Pad', 'grey fleece electric heating pad with controller', 35),
   ('Microwave Wheat Neck Wrap', 'grey fabric wheat-filled neck wrap', 19),
   ('Cold Therapy Knee Wrap', 'blue gel knee wrap with strap', 22),
   ('Eye Mask Cooling Gel', 'blue cooling gel eye mask', 8)],
  'Mobility & Support/Braces & Supports': [
   ('Knee Support Brace', 'black neoprene knee support brace', 24, 's'),
   ('Wrist Support Splint', 'black wrist splint with metal stay', 18, 's'),
   ('Lumbar Back Support Belt', 'black lumbar back support belt', 32, 's'),
   ('Ankle Compression Sleeve', 'grey ankle compression sleeve', 14, 's'),
   ('Posture Corrector', 'black adjustable posture corrector harness', 25),
   ('Cervical Neck Collar', 'beige foam cervical neck collar', 16)],
  'Mobility & Support/Mobility Aids': [
   ('Adjustable Walking Stick', 'black aluminium adjustable walking stick', 22),
   ('Folding Walking Frame', 'silver folding walking frame', 65),
   ('Lightweight Wheelchair', 'black and silver folding lightweight wheelchair', 299),
   ('Shower Chair Stool', 'white shower stool with aluminium legs', 45),
   ('Toilet Seat Raiser', 'white raised toilet seat', 35),
   ('Reaching Grabber Tool', 'grey reacher grabber tool', 12)],
  'Daily Care/Hygiene': [
   ('Nitrile Examination Gloves', 'box of blue nitrile gloves', 12, 'g'),
   ('Disposable Face Masks Box', 'box of light blue three-ply face masks', 9),
   ('Hand Sanitizer Gel', 'clear pump bottle of hand sanitizer gel', 6),
   ('Antiseptic Wipes Pack', 'resealable pack of antiseptic wipes', 4),
   ('Adult Incontinence Pads', 'pack of adult incontinence pads', 14),
   ('Bedside Commode Liners', 'roll of disposable liners', 10)],
  'Daily Care/Oral & Personal Care': [
   ('Electric Toothbrush', 'white rechargeable electric toothbrush on charger', 39),
   ('Water Flosser', 'white countertop water flosser', 49),
   ('Denture Care Kit', 'denture box with brush and cleaning tablets', 12),
   ('Pill Organiser Weekly', 'seven-day colourful pill organiser', 8),
   ('Pill Cutter and Crusher', 'white pill cutter with crusher', 6),
   ('Compression Travel Socks', 'pair of navy compression socks', 16, 's')],
 }},
{
 'module': 'ElectronicsSampleData', 'root': 'Electronics', 'code': 'electronics', 'prefix': 'el',
 'attr': 'electronics_colour', 'label': 'Colour', 'variants': {'c': ['Black', 'White', 'Blue']},
 'cats': {
  'Audio/Headphones': [
   ('Wireless Over-Ear Headphones', 'matte over-ear wireless headphones with cushioned earcups', 129, 'c'),
   ('Noise Cancelling Headphones', 'premium noise cancelling headphones folded', 199, 'c'),
   ('True Wireless Earbuds', 'true wireless earbuds with open charging case', 79, 'c'),
   ('Sport Neckband Earphones', 'black neckband wireless earphones', 39),
   ('Wired Studio Headphones', 'black wired studio monitor headphones with coiled cable', 89),
   ('Kids Volume-Limited Headphones', 'small colourful kids headphones', 25)],
  'Audio/Speakers': [
   ('Portable Bluetooth Speaker', 'cylindrical fabric portable bluetooth speaker', 59, 'c'),
   ('Smart Home Speaker', 'round fabric smart home speaker', 99),
   ('Bookshelf Speakers Pair', 'pair of walnut wood bookshelf speakers', 149),
   ('Soundbar with Subwoofer', 'black soundbar with compact subwoofer', 229),
   ('Waterproof Shower Speaker', 'small round waterproof speaker with strap', 29),
   ('Party Speaker with Lights', 'tall black party speaker with LED ring lights', 179)],
  'Computers/Laptops & Tablets': [
   ('14-inch Ultrabook Laptop', 'slim silver 14-inch laptop open, screen off', 899),
   ('15-inch Everyday Laptop', 'grey 15-inch laptop open, screen off', 649),
   ('Gaming Laptop 16-inch', 'black gaming laptop with RGB keyboard, screen off', 1399),
   ('10-inch Android Tablet', 'grey 10-inch tablet, screen off', 249),
   ('Kids Tablet with Bumper Case', 'tablet in bright blue foam bumper case, screen off', 129),
   ('2-in-1 Convertible Laptop', 'silver convertible laptop folded in tent mode, screen off', 799)],
  'Computers/Accessories': [
   ('Wireless Ergonomic Mouse', 'grey ergonomic wireless mouse', 35),
   ('Mechanical Keyboard', 'black tenkeyless mechanical keyboard', 79),
   ('USB-C Docking Hub', 'aluminium USB-C hub with multiple ports', 45),
   ('Laptop Stand Aluminium', 'aluminium adjustable laptop stand', 39),
   ('1080p Webcam', 'black HD webcam with clip', 49),
   ('Portable SSD 1TB', 'small grey portable SSD drive with cable', 99)],
  'Phones & Wearables/Smartphones': [
   ('6.5-inch Smartphone', 'modern smartphone front and back view, screen off', 499, 'c'),
   ('Compact 5G Smartphone', 'compact smartphone, screen off', 399),
   ('Rugged Outdoor Phone', 'rugged black and orange smartphone, screen off', 349),
   ('Senior Big-Button Phone', 'simple big-button mobile phone', 59),
   ('Foldable Smartphone', 'foldable smartphone half-open, screen off', 1199),
   ('Refurbished Starter Phone', 'basic black smartphone, screen off', 149)],
  'Phones & Wearables/Wearables': [
   ('Fitness Tracker Band', 'black fitness tracker band, screen off', 49, 'c'),
   ('Smartwatch 44mm', 'square smartwatch with silicone strap, screen off', 249, 'c'),
   ('Kids GPS Watch', 'colourful kids smartwatch, screen off', 79),
   ('Smart Ring', 'matte titanium smart ring', 199),
   ('Sport GPS Watch', 'round black sports GPS watch, screen off', 299),
   ('Sleep Headband', 'soft grey sleep tracking headband', 89)],
  'Home & Entertainment/TV & Video': [
   ('43-inch 4K Smart TV', 'slim 43-inch television on stand, screen off', 399),
   ('55-inch QLED TV', 'thin-bezel 55-inch television on stand, screen off', 699),
   ('Streaming Media Stick', 'small black streaming stick with remote', 39),
   ('Mini Projector', 'compact white mini projector', 149),
   ('TV Wall Mount', 'black tilting TV wall mount bracket', 35),
   ('Universal Remote', 'black universal remote control', 19)],
  'Home & Entertainment/Power & Cables': [
   ('20000mAh Power Bank', 'slim grey power bank with cable', 39, 'c'),
   ('65W USB-C Charger', 'white compact 65W USB-C charger', 35),
   ('Wireless Charging Pad', 'round black wireless charging pad', 25),
   ('Braided USB-C Cable 2m', 'coiled braided USB-C cable', 12),
   ('Surge Protector Strip', 'white six-outlet surge protector strip', 29),
   ('Smart Plug Twin Pack', 'two white smart plugs', 25)],
 }},
{
 'module': 'GroceriesSampleData', 'root': 'Groceries', 'code': 'groceries', 'prefix': 'gr',
 'attr': 'grocery_pack_size', 'label': 'Pack Size', 'variants': {'w': ['500 g', '1 kg', '2 kg'], 'v': ['500 ml', '1 L', '2 L']},
 'cats': {
  'Fresh/Fruits': [
   ('Red Apples', 'crisp red apples in a pile', 3, 'w'), ('Bananas Bunch', 'bunch of ripe yellow bananas', 2),
   ('Navel Oranges', 'navel oranges, one halved', 4, 'w'), ('Seedless Green Grapes', 'bunch of green grapes', 4),
   ('Alphonso Mangoes', 'ripe golden mangoes', 8), ('Fresh Strawberries Punnet', 'punnet of strawberries', 4)],
  'Fresh/Vegetables': [
   ('Vine Tomatoes', 'red tomatoes on the vine', 3), ('Red Onions', 'red onions in a pile', 2, 'w'),
   ('Baby Spinach', 'bowl of fresh baby spinach', 2), ('Carrots Bunch', 'bunch of carrots with green tops', 2),
   ('Broccoli Crown', 'fresh green broccoli crown', 2), ('Potatoes', 'washed potatoes in a pile', 3, 'w')],
  'Dairy & Eggs/Milk & Yogurt': [
   ('Whole Milk', 'plain unbranded white milk bottle', 2, 'v'), ('Greek Yogurt', 'tub of thick Greek yogurt with spoon', 3),
   ('Salted Butter Block', 'block of butter partly unwrapped', 3), ('Fresh Paneer', 'block of paneer with cubes cut', 4),
   ('Free-Range Eggs Dozen', 'carton of a dozen brown eggs', 4), ('Cheddar Cheese Block', 'wedge of cheddar cheese', 5)],
  'Bakery/Bread & Bakes': [
   ('Sourdough Loaf', 'round crusty sourdough loaf', 4), ('Whole Wheat Sandwich Bread', 'sliced whole wheat loaf', 3),
   ('Butter Croissants Pack', 'four butter croissants', 4), ('Multigrain Bagels', 'six seeded bagels', 4),
   ('Chocolate Chip Muffins', 'four chocolate chip muffins', 5), ('Pita Bread Pack', 'stack of pita breads', 2)],
  'Pantry/Rice, Flour & Grains': [
   ('Basmati Rice', 'clear bag of long-grain basmati rice', 5, 'w'), ('Whole Wheat Atta', 'plain paper bag of wheat flour', 4, 'w'),
   ('Rolled Oats', 'jar of rolled oats', 3), ('Red Lentils', 'jar of red lentils', 3),
   ('Chickpeas', 'jar of dried chickpeas', 3), ('Quinoa', 'jar of white quinoa', 6)],
  'Pantry/Oils, Spices & Sauces': [
   ('Extra Virgin Olive Oil', 'glass bottle of olive oil, plain label', 9, 'v'), ('Sunflower Cooking Oil', 'plain bottle of sunflower oil', 5, 'v'),
   ('Turmeric Powder', 'jar of turmeric powder', 2), ('Garam Masala', 'jar of garam masala', 3),
   ('Tomato Ketchup', 'plain bottle of tomato ketchup', 2), ('Pasta Sauce', 'jar of tomato basil pasta sauce', 3)],
  'Snacks & Beverages/Snacks': [
   ('Salted Potato Chips', 'bowl of potato chips', 2), ('Roasted Mixed Nuts', 'bowl of mixed nuts', 7),
   ('Digestive Biscuits', 'stack of digestive biscuits', 2), ('Dark Chocolate Bar', 'dark chocolate bar partly unwrapped', 3),
   ('Popcorn Kernels', 'jar of popcorn kernels with popped corn', 3), ('Granola Bars Pack', 'six granola bars', 4)],
  'Snacks & Beverages/Beverages': [
   ('Assam Black Tea', 'tin of loose black tea', 5), ('Ground Coffee', 'plain bag of ground coffee', 8),
   ('Orange Juice', 'plain carton of orange juice with glass', 3, 'v'), ('Sparkling Water', 'glass bottles of sparkling water', 4),
   ('Green Tea Bags', 'box of green tea bags', 4), ('Hot Chocolate Mix', 'tin of hot chocolate powder', 5)],
 }},
{
 'module': 'AutoPartsSampleData', 'root': 'Auto Parts', 'code': 'auto_parts', 'prefix': 'ap',
 'attr': 'auto_fitment', 'label': 'Fitment', 'variants': {'f': ['Hatchback', 'Sedan', 'SUV']},
 'cats': {
  'Engine/Filters': [
   ('Engine Oil Filter', 'spin-on oil filter', 9, 'f'), ('Panel Air Filter', 'pleated panel air filter', 14, 'f'),
   ('Cabin Pollen Filter', 'pleated cabin filter', 12), ('Inline Fuel Filter', 'metal inline fuel filter', 15),
   ('Performance Cone Air Filter', 'red cone air filter', 39), ('Filter Wrench', 'steel oil filter wrench', 10)],
  'Engine/Ignition & Belts': [
   ('Iridium Spark Plugs Set', 'four iridium spark plugs', 32), ('Ignition Coil', 'black ignition coil pack', 45),
   ('Serpentine Drive Belt', 'ribbed serpentine belt coiled', 25), ('Timing Belt Kit', 'timing belt with tensioner pulleys', 89),
   ('Spark Plug Wire Set', 'set of ignition leads', 35), ('Glow Plugs Set', 'four diesel glow plugs', 39)],
  'Brakes & Suspension/Brakes': [
   ('Ceramic Front Brake Pads', 'set of ceramic brake pads', 45, 'f'), ('Vented Brake Disc', 'vented brake rotor disc', 59, 'f'),
   ('Brake Fluid DOT 4', 'plain bottle of brake fluid', 9), ('Brake Caliper', 'remanufactured brake caliper', 79),
   ('Rear Brake Shoes', 'pair of drum brake shoes', 35), ('Brake Cleaner Spray', 'plain aerosol of brake cleaner', 7)],
  'Brakes & Suspension/Suspension': [
   ('Front Shock Absorber', 'gas shock absorber strut', 69, 'f'), ('Coil Spring', 'red coil suspension spring', 49),
   ('Control Arm', 'lower control arm with bushings', 55), ('Stabilizer Link', 'pair of stabilizer links', 25),
   ('Ball Joint', 'suspension ball joint', 19), ('Strut Mount Kit', 'strut top mount with bearing', 29)],
  'Electrical & Lighting/Batteries & Electrical': [
   ('12V Car Battery', 'black 12V car battery', 119, 'f'), ('Jump Starter Pack', 'portable jump starter with clamps', 79),
   ('Battery Charger', 'smart battery charger with clamps', 49), ('Alternator', 'remanufactured alternator', 149),
   ('Starter Motor', 'starter motor', 129), ('Fuse Assortment Kit', 'box of assorted blade fuses', 9)],
  'Electrical & Lighting/Lighting': [
   ('LED Headlight Bulbs', 'pair of LED headlight bulbs', 39), ('Halogen H4 Bulbs', 'pair of halogen bulbs', 15),
   ('Tail Light Assembly', 'red tail light assembly', 79), ('LED Fog Lights', 'pair of round fog lights', 49),
   ('Interior LED Kit', 'set of small LED interior bulbs', 15), ('Work Light Bar', 'LED light bar', 59)],
  'Care & Accessories/Fluids & Care': [
   ('Fully Synthetic Engine Oil 5W-30', 'plain jug of motor oil', 35), ('Coolant Antifreeze', 'plain jug of green coolant', 15),
   ('Windscreen Washer Fluid', 'plain jug of blue washer fluid', 6), ('Car Shampoo', 'plain bottle of car shampoo', 9),
   ('Microfibre Cloths Pack', 'stack of microfibre cloths', 10), ('Tyre Shine Spray', 'plain spray bottle', 8)],
  'Care & Accessories/Interior & Tools': [
   ('All-Weather Floor Mats', 'set of black rubber floor mats', 45, 'f'), ('Seat Covers Set', 'grey fabric seat covers', 69, 'f'),
   ('Wiper Blades Pair', 'pair of flat wiper blades', 22), ('Digital Tyre Inflator', 'portable tyre inflator', 49),
   ('Socket Wrench Set', 'socket set in case', 59), ('Phone Car Mount', 'black dashboard phone mount', 19)],
 }},
{
 'module': 'CosmeticsSampleData', 'root': 'Cosmetics', 'code': 'cosmetics', 'prefix': 'co',
 'attr': 'cosmetics_shade', 'label': 'Shade', 'variants': {'sh': ['Light', 'Medium', 'Deep'], 'lip': ['Nude', 'Rose', 'Red']},
 'cats': {
  'Makeup/Face': [
   ('Liquid Foundation', 'glass bottle of liquid foundation', 29, 'sh'), ('Concealer Wand', 'concealer tube with doe-foot', 18, 'sh'),
   ('Pressed Powder Compact', 'open powder compact with puff', 22, 'sh'), ('Cream Blush Stick', 'pink cream blush stick', 16),
   ('Highlighter Palette', 'four-pan highlighter palette', 24), ('Setting Spray', 'plain mist bottle', 19)],
  'Makeup/Eyes': [
   ('Volumizing Mascara', 'black mascara tube with wand', 15), ('Gel Eyeliner Pencil', 'black eyeliner pencil', 9),
   ('Neutral Eyeshadow Palette', 'twelve-pan neutral eyeshadow palette', 32), ('Brow Pencil', 'brown brow pencil with spoolie', 12),
   ('Liquid Eyeliner Pen', 'black liquid eyeliner pen', 13), ('Kajal Kohl Stick', 'black kajal stick', 7)],
  'Makeup/Lips': [
   ('Matte Lipstick', 'lipstick bullet in gold case', 18, 'lip'), ('Lip Gloss', 'clear tube of shimmering lip gloss', 14, 'lip'),
   ('Lip Liner Pencil', 'rose lip liner pencil', 9), ('Tinted Lip Balm', 'tinted lip balm stick', 8),
   ('Liquid Lip Colour', 'liquid lipstick tube', 16), ('Lip Scrub', 'small jar of sugar lip scrub', 10)],
  'Skincare/Cleansers & Toners': [
   ('Gentle Foaming Cleanser', 'pump bottle of foaming cleanser', 15), ('Micellar Water', 'clear bottle of micellar water', 12),
   ('Hydrating Toner', 'glass bottle of toner', 18), ('Clay Face Mask', 'jar of green clay mask', 20),
   ('Exfoliating Face Scrub', 'tube of face scrub', 14), ('Makeup Remover Pads', 'pack of round cotton pads', 6)],
  'Skincare/Serums & Moisturisers': [
   ('Vitamin C Serum', 'amber dropper bottle serum', 29), ('Hyaluronic Acid Serum', 'clear dropper bottle serum', 26),
   ('Daily Moisturiser SPF 30', 'tube of moisturiser', 22), ('Night Repair Cream', 'frosted jar of night cream', 34),
   ('Eye Cream', 'small tube of eye cream', 24), ('Sheet Masks Pack', 'five sheet mask sachets', 12)],
  'Haircare/Hair': [
   ('Argan Oil Shampoo', 'pump bottle of shampoo', 14), ('Repair Conditioner', 'bottle of conditioner', 14),
   ('Hair Serum', 'small bottle of hair serum', 18), ('Deep Hair Mask', 'jar of hair mask', 20),
   ('Dry Shampoo', 'plain aerosol of dry shampoo', 10), ('Wooden Paddle Brush', 'wooden paddle hairbrush', 16)],
  'Fragrance & Bath/Fragrance': [
   ('Floral Eau de Parfum', 'faceted glass perfume bottle', 59), ('Woody Eau de Toilette', 'square dark glass cologne bottle', 49),
   ('Citrus Body Mist', 'spray bottle body mist', 18), ('Rollerball Perfume Oil', 'small rollerball bottle', 22),
   ('Fragrance Discovery Set', 'five mini perfume vials in box', 35), ('Solid Perfume Tin', 'small round tin of solid perfume', 15)],
  'Fragrance & Bath/Bath & Body': [
   ('Shea Body Butter', 'jar of body butter', 16), ('Coffee Body Scrub', 'jar of coffee body scrub', 14),
   ('Lavender Bath Salts', 'jar of purple bath salts', 12), ('Moisturising Body Wash', 'pump bottle of body wash', 10),
   ('Hand Cream Trio', 'three small hand cream tubes', 18), ('Makeup Brush Set', 'eight makeup brushes in a pouch', 29)],
 }},
{
 'module': 'FitnessSampleData', 'root': 'Fitness', 'code': 'fitness', 'prefix': 'fi',
 'attr': 'fitness_size', 'label': 'Size / Weight', 'variants': {'s': ['S', 'M', 'L'], 'kg': ['5 kg', '10 kg', '15 kg']},
 'cats': {
  'Strength/Weights': [
   ('Hex Rubber Dumbbells', 'pair of black hex rubber dumbbells', 39, 'kg'), ('Cast Iron Kettlebell', 'black cast iron kettlebell', 35, 'kg'),
   ('Adjustable Dumbbell Set', 'adjustable dumbbell set with tray', 299), ('Weight Plates Pair', 'pair of black bumper plates', 59, 'kg'),
   ('Olympic Barbell', 'chrome olympic barbell', 179), ('Ankle Weights Pair', 'pair of ankle weights', 19)],
  'Strength/Benches & Racks': [
   ('Adjustable Weight Bench', 'black adjustable weight bench', 189), ('Squat Rack Stand', 'black squat rack stands', 249),
   ('Pull-Up Doorway Bar', 'doorway pull-up bar', 29), ('Dip Station', 'black dip station', 99),
   ('Dumbbell Rack', 'two-tier dumbbell rack', 79), ('Wall Mounted Pull-Up Bar', 'wall mounted pull-up bar', 59)],
  'Cardio/Machines': [
   ('Folding Treadmill', 'compact folding treadmill, screen off', 699), ('Upright Exercise Bike', 'upright exercise bike', 349),
   ('Magnetic Rowing Machine', 'rowing machine', 449), ('Elliptical Cross Trainer', 'elliptical trainer', 549),
   ('Mini Stepper', 'mini stepper with bands', 59), ('Under-Desk Bike', 'compact pedal exerciser', 49)],
  'Cardio/Accessories': [
   ('Speed Skipping Rope', 'black speed jump rope', 12), ('Weighted Jump Rope', 'weighted jump rope', 19),
   ('Agility Ladder', 'yellow agility ladder coiled with cones', 22), ('Heart Rate Chest Strap', 'heart rate chest strap', 49),
   ('Aerobic Step Platform', 'adjustable step platform', 39), ('Plyo Box', 'wooden plyometric box', 99)],
  'Yoga & Recovery/Yoga': [
   ('Non-Slip Yoga Mat', 'rolled purple yoga mat', 29), ('Cork Yoga Blocks', 'pair of cork yoga blocks', 19),
   ('Cotton Yoga Strap', 'beige yoga strap', 9), ('Yoga Bolster', 'round grey bolster cushion', 39),
   ('Meditation Cushion', 'round meditation cushion', 35), ('Travel Yoga Mat', 'folded thin travel mat', 25)],
  'Yoga & Recovery/Recovery': [
   ('High-Density Foam Roller', 'black textured foam roller', 25), ('Massage Gun', 'handheld massage gun with heads', 129),
   ('Massage Ball Set', 'three massage balls', 15), ('Resistance Bands Set', 'five colour-graded resistance loop bands', 19),
   ('Pull-Up Assist Bands', 'set of long resistance bands', 29), ('Stretching Strap', 'loop stretching strap', 15)],
  'Apparel & Nutrition/Activewear': [
   ('Dri-Fit Training Tee', 'folded charcoal training tee', 25, 's'), ('High-Waist Gym Leggings', 'folded black leggings', 35, 's'),
   ('Training Shorts', 'folded navy training shorts', 22, 's'), ('Sports Bra', 'folded grey sports bra', 29, 's'),
   ('Weightlifting Gloves', 'pair of training gloves', 18), ('Lifting Belt', 'black leather lifting belt', 45)],
  'Apparel & Nutrition/Nutrition & Bottles': [
   ('Whey Protein Vanilla', 'plain tub of protein powder with scoop', 49), ('Plant Protein Chocolate', 'plain tub of plant protein', 45),
   ('Creatine Monohydrate', 'plain tub of creatine', 25), ('Electrolyte Tablets', 'tube of effervescent tablets', 9),
   ('Shaker Bottle', 'black shaker bottle', 10), ('Insulated Sports Bottle', 'steel insulated bottle', 25)],
 }},
{
 'module': 'MedicareSampleData', 'root': 'Medicare', 'code': 'medicare', 'prefix': 'mc',
 'attr': 'medicare_pack', 'label': 'Pack Size', 'variants': {'p': ['10 Count', '30 Count', '60 Count']},
 'cats': {
  'Pain & Fever/Pain Relief': [
   ('Paracetamol 500 mg Tablets', 'plain white generic tablet box and blister strip', 3, 'p'), ('Ibuprofen 200 mg Tablets', 'plain generic tablet box and blister', 4, 'p'),
   ('Aspirin 75 mg Tablets', 'plain generic tablet box', 3), ('Pain Relief Gel', 'tube of pain relief gel', 7),
   ('Heat Patches Pack', 'box of heat patches', 8), ('Migraine Relief Caplets', 'plain generic caplet box', 6)],
  'Pain & Fever/Children\'s Medicine': [
   ('Children\'s Paracetamol Suspension', 'amber bottle of oral suspension with dosing syringe', 5), ('Children\'s Ibuprofen Suspension', 'bottle of oral suspension with syringe', 6),
   ('Teething Gel', 'small tube of teething gel', 5), ('Oral Rehydration Salts', 'sachets of oral rehydration salts', 4),
   ('Children\'s Cough Syrup', 'amber syrup bottle with cup', 6), ('Saline Nasal Drops', 'small saline dropper bottle', 4)],
  'Cold, Cough & Allergy/Cold & Flu': [
   ('Cold & Flu Capsules', 'plain generic capsule box', 5), ('Dry Cough Syrup', 'amber bottle of syrup with cup', 6),
   ('Throat Lozenges', 'tin of throat lozenges', 4), ('Vapour Rub', 'jar of vapour rub', 5),
   ('Steam Inhalant Capsules', 'box of inhalant capsules', 4), ('Nasal Decongestant Spray', 'plain nasal spray bottle', 6)],
  'Cold, Cough & Allergy/Allergy': [
   ('Cetirizine 10 mg Tablets', 'plain generic antihistamine box', 4, 'p'), ('Loratadine 10 mg Tablets', 'plain generic tablet box', 4, 'p'),
   ('Allergy Eye Drops', 'small eye drop bottle', 7), ('Antihistamine Cream', 'tube of cream', 5),
   ('Calamine Lotion', 'pink bottle of calamine lotion', 4), ('Saline Nasal Rinse Kit', 'squeeze bottle with sachets', 12)],
  'Digestive Health/Digestive': [
   ('Antacid Chewable Tablets', 'tub of chewable tablets', 5), ('Digestive Enzyme Capsules', 'plain bottle of capsules', 12),
   ('Fibre Supplement Powder', 'plain tub of fibre powder', 10), ('Probiotic Capsules', 'plain bottle of probiotic capsules', 15, 'p'),
   ('Anti-Diarrhoea Capsules', 'plain generic box', 5), ('Gas Relief Drops', 'small dropper bottle', 6)],
  'Vitamins & Supplements/Vitamins': [
   ('Vitamin D3 1000 IU', 'plain white supplement bottle', 9, 'p'), ('Vitamin C 1000 mg', 'plain bottle of tablets', 8, 'p'),
   ('Multivitamin Daily', 'plain bottle of multivitamin tablets', 12, 'p'), ('Vitamin B12', 'plain bottle of tablets', 9),
   ('Kids Multivitamin Gummies', 'jar of fruit gummies', 10), ('Iron + Folic Acid', 'plain bottle of tablets', 7)],
  'Vitamins & Supplements/Supplements': [
   ('Omega-3 Fish Oil', 'plain bottle of amber softgels', 14, 'p'), ('Calcium + Magnesium', 'plain bottle of tablets', 10),
   ('Zinc Tablets', 'plain bottle of tablets', 6), ('Glucosamine Joint Support', 'plain bottle of tablets', 18),
   ('Biotin Hair & Nails', 'plain bottle of tablets', 11), ('Melatonin Sleep Aid', 'plain bottle of tablets', 9)],
  'Skin & Wound Care/Skin & Wound': [
   ('Antiseptic Liquid', 'plain bottle of antiseptic liquid', 5), ('Antibiotic Ointment', 'tube of ointment', 6),
   ('Burn Relief Gel', 'tube of aloe burn gel', 6), ('Antifungal Cream', 'tube of antifungal cream', 7),
   ('Hydrocolloid Blister Plasters', 'pack of blister plasters', 6), ('Petroleum Jelly', 'jar of petroleum jelly', 4)],
 }},
{
 'module': 'OrganicSampleData', 'root': 'Organic', 'code': 'organic', 'prefix': 'og',
 'attr': 'organic_pack_size', 'label': 'Pack Size', 'variants': {'w': ['250 g', '500 g', '1 kg']},
 'cats': {
  'Organic Fresh/Fruit & Veg': [
   ('Organic Gala Apples', 'gala apples in a kraft paper bag', 4), ('Organic Avocados', 'ripe avocados, one halved', 5),
   ('Organic Lemons', 'lemons with leaves', 3), ('Organic Kale', 'bunch of curly kale', 3),
   ('Organic Sweet Potatoes', 'sweet potatoes', 3), ('Organic Cherry Tomatoes', 'punnet of cherry tomatoes', 4)],
  'Organic Fresh/Dairy & Eggs': [
   ('Organic Whole Milk', 'glass milk bottle, plain label', 3), ('Organic Natural Yogurt', 'glass jar of yogurt', 4),
   ('Organic Free-Range Eggs', 'carton of eggs', 5), ('Organic Ghee', 'glass jar of golden ghee', 12),
   ('Organic Oat Milk', 'plain carton of oat milk', 3), ('Organic Butter', 'butter in paper wrap', 5)],
  'Organic Pantry/Grains & Pulses': [
   ('Organic Brown Rice', 'kraft bag of brown rice', 5, 'w'), ('Organic Quinoa', 'kraft bag of quinoa', 8, 'w'),
   ('Organic Steel-Cut Oats', 'kraft bag of oats', 5, 'w'), ('Organic Moong Dal', 'jar of yellow moong dal', 5, 'w'),
   ('Organic Millet Flour', 'kraft bag of millet flour', 4), ('Organic Black Beans', 'jar of black beans', 4)],
  'Organic Pantry/Oils & Sweeteners': [
   ('Cold-Pressed Coconut Oil', 'glass jar of coconut oil', 9), ('Organic Mustard Oil', 'glass bottle of mustard oil', 7),
   ('Raw Wildflower Honey', 'glass jar of honey with dipper', 10), ('Organic Jaggery', 'blocks of jaggery', 4),
   ('Organic Maple Syrup', 'glass bottle of maple syrup', 12), ('Organic Coconut Sugar', 'jar of coconut sugar', 6)],
  'Organic Pantry/Spices & Herbs': [
   ('Organic Turmeric', 'jar of turmeric powder', 4, 'w'), ('Organic Cumin Seeds', 'jar of cumin seeds', 4),
   ('Organic Cinnamon Sticks', 'bundle of cinnamon sticks', 5), ('Organic Black Pepper', 'jar of peppercorns', 5),
   ('Organic Dried Basil', 'jar of dried basil', 4), ('Himalayan Pink Salt', 'jar of pink salt', 4)],
  'Snacks & Drinks/Snacks': [
   ('Organic Almonds', 'bowl of almonds', 9, 'w'), ('Organic Trail Mix', 'jar of trail mix', 7),
   ('Organic Dates', 'bowl of medjool dates', 8), ('Roasted Makhana', 'bowl of roasted fox nuts', 5),
   ('Organic Rice Cakes', 'stack of rice cakes', 3), ('Organic Dark Chocolate', 'chocolate bar in kraft wrap', 4)],
  'Snacks & Drinks/Drinks': [
   ('Organic Green Tea', 'tin of loose green tea', 7), ('Organic Chamomile Tea', 'kraft box of chamomile tea bags', 5),
   ('Organic Arabica Coffee', 'kraft bag of coffee beans', 12), ('Cold-Pressed Apple Juice', 'glass bottle of apple juice', 5),
   ('Organic Kombucha', 'glass bottle of kombucha', 4), ('Organic Coconut Water', 'plain carton of coconut water', 3)],
  'Natural Home & Body/Natural Care': [
   ('Neem & Tulsi Soap', 'handmade green soap bar', 4), ('Herbal Shampoo Bar', 'round shampoo bar', 8),
   ('Bamboo Toothbrush Set', 'four bamboo toothbrushes', 8), ('Aloe Vera Gel', 'glass jar of aloe vera gel', 7),
   ('Plant-Based Dish Soap', 'glass bottle of dish soap', 6), ('Beeswax Food Wraps', 'set of patterned beeswax wraps', 14)],
 }},
]
