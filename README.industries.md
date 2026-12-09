# Mavenbird Vyra Sample Data

Sample data for Magento 2 / Adobe Commerce with Hyvä, used for the Vyra demo. It creates one store
view per industry, plus a **Retail** store that contains all industries, and dummy reviews.
The installer pattern follows the Hyvä Koti sample data
(`docs.hyva.io/hyva-themes/getting-started/sample-data.html`).

## Stores at a glance

| Industry | Module | Store view | Visible products | Bundles | Grouped | Photos |
|---|---|---|---|---|---|---|
| Jewelry | `HyvaSampleData*` (7 modules) | `jewelry` | 192 | 6 | 4 | AI-generated |
| Fashion | `FashionSampleData` | `fashion` | 36 own + assorted* | 3 | 3 | AI-generated |
| Footwear | `FootwearSampleData` | `footwear` | 108 | 5 | 5 | AI-generated |
| Healthcare | `HealthcareSampleData` | `healthcare` | 104 | 4 | 4 | AI-generated |
| Medicare | `MedicareSampleData` | `medicare` | 110 | 7 | 7 | AI-generated |
| Electronics | `ElectronicsSampleData` | `electronics` | 108 | 6 | 6 | AI-generated |
| Groceries | `GroceriesSampleData` | `groceries` | 110 | 7 | 7 | AI-generated |
| Organic | `OrganicSampleData` | `organic` | 104 | 4 | 4 | AI-generated |
| Auto Parts | `AutoPartsSampleData` | `auto_parts` | 108 | 6 | 6 | AI-generated |
| Cosmetics | `CosmeticsSampleData` | `cosmetics` | 104 | 4 | 4 | AI-generated |
| Fitness | `FitnessSampleData` | `fitness` | 104 | 4 | 4 | AI-generated |
| Furniture | `FurnitureSampleData` | `furniture` | 107 | 6 | 6 | Hyvä Koti photos |
| Wine | `WineSampleData` | `wine` | 110 | 7 | 7 | AI-generated |
| **Retail** | `RetailSampleData` | `retail` | all of the above | | | |

\* Fashion also places some Jewelry, Luma and gift-card/service products into its categories
(`fixtures/assortment.json`).

Open any store with `?___store=<store view>`, e.g. `?___store=auto_parts`.

"Visible products" counts catalog-visible products only; configurable children are
`Not Visible Individually` and not counted.

## Product types

| Type | Where |
|---|---|
| Simple | All industries |
| Configurable | All industries (one variant attribute per industry, see below) |
| Bundle | All industries: one **"Build Your Own &lt;Department&gt; Set"** per department (`<prefix>-bundle-<department>`); Jewelry: 6 curated bundles (`bd-*`) |
| Grouped | All industries: one **"&lt;Department&gt; Essentials Collection"** per department (`<prefix>-set-<department>`); Jewelry: 4 collections (`gp-*`) |
| Virtual | Jewelry (gift cards, services); Fashion via its assortment |
| Downloadable | Jewelry (12 PDFs); Fashion via its assortment |

Bundles offer up to 3 options (one per sub-category) with 3 choices each, dynamic price.
Grouped products list 2–4 products from different sub-categories. Both reuse existing simple
products and their photos.

### Variant attribute and SKU prefix per industry

| Industry | SKU prefix | Attribute | Values |
|---|---|---|---|
| Fashion | `fs-` | `fashion_size` | S, M, L |
| Footwear | `fw-` | `footwear_size` | UK 4–11, kids 11K–2 |
| Healthcare | `hc-` | `healthcare_size` | S, M, L, XL |
| Medicare | `mc-` | `medicare_pack` | 10 / 30 / 60 Count |
| Electronics | `el-` | `electronics_colour` | Black, White, Blue |
| Groceries | `gr-` | `grocery_pack_size` | 500 g, 1 kg, 2 kg / 500 ml, 1 L, 2 L |
| Organic | `og-` | `organic_pack_size` | 250 g, 500 g, 1 kg |
| Auto Parts | `ap-` | `auto_fitment` | Hatchback, Sedan, SUV |
| Cosmetics | `co-` | `cosmetics_shade` | Light, Medium, Deep / Nude, Rose, Red |
| Fitness | `fi-` | `fitness_size` | S, M, L / 5, 10, 15 kg |
| Furniture | `fn-` | `furniture_option` | Koti variants (fabric, colour, size) |
| Wine | `wn-` | `wine_bottle_size` | 375 ml, 750 ml, 1.5 L / Single, 3-Pack, 6-Pack |

Jewelry has its own 15 attributes and colour/size swatches (see *Jewelry* below).

## Retail and Reviews

- **`RetailSampleData`**: creates store view `retail` with root category **Retail**. Each industry
  becomes a top-level category with its category tree copied underneath. Products are *assigned*,
  not duplicated.
- **`ReviewsSampleData`**: adds 2–4 approved dummy reviews (3–5 stars) to every visible product in
  every industry store. Reviews show in the industry store and in Retail. Generic texts with
  fictional first names.

## Install

All modules are in `app/code/Mavenbird/`; Composer is not needed. Run on a fresh or disposable
database.

```bash
# Jewelry photos go straight to pub/media
cp -an app/code/Mavenbird/HyvaSampleDataMedia/catalog/. pub/media/catalog/

bin/magento module:enable --all
bin/magento setup:upgrade
bin/magento indexer:reindex
bin/magento cache:flush
```

Install order is handled by `etc/module.xml` sequences:
Jewelry → industry modules → Retail → Reviews.

### Updating an existing install

Each industry module has a second patch, `AddSetsAndPhotos`. It imports only products that do not
exist yet, plus photos for products that were imported without one. Retail has
`RefreshRetailCatalog` and Reviews has `AddReviewsForNewProducts`. A plain `setup:upgrade`
therefore brings an older install up to date.

To run a module's install again:

```sql
DELETE FROM patch_list WHERE patch_name LIKE '%Install<Industry>Catalog';
```

then `bin/magento setup:upgrade`. The import is add/update, so it is safe to repeat.

## Photos and Git

Product photos are **not in Git** (see `.gitignore`); they are deployed as an archive.

| Module | Photo location |
|---|---|
| Industry modules | `<Module>/media/catalog/product/<c1>/<c2>/<sku>_hero-photo.jpg` |
| Furniture | `FurnitureSampleData/media/catalog/product/...` (Koti file names) |
| Jewelry | `HyvaSampleDataMedia/catalog/product/...` |

Each module's `media/photorealistic-manifest.json` contains the generation prompt for every product.
Products without a photo still install, just without an image.

```bash
# package (from app/code/Mavenbird)
tar czf ~/vyra-sample-media.tgz */media/catalog HyvaSampleDataMedia/catalog
# deploy (in app/code/Mavenbird on the server)
tar xzf vyra-sample-media.tgz
```

## Editing and regenerating the data

The industry catalogs are generated by the scripts in `tools/`:

| Script | Purpose |
|---|---|
| `industries.py`, `industries_extra.py`, `wine.py` | Product lists (name, spec, price, variants) per industry |
| `build.py` | Builds the industry modules from those lists |
| `build_furniture.py` | Builds Furniture from `vendor/hyva-themes/koti-sample` |
| `convert_fashion.py` | Moves Fashion onto the shared installer format |
| `add_sets.py` | Adds the bundle and grouped products |
| `install_patches.py` | Writes the shared `Installer.php` and the `AddSetsAndPhotos` patches |
| `Installer.php.tpl` | Shared installer template (settings come from `fixtures/config.json`) |
| `gen_footwear.py` | Original Footwear generator |

Run them in this order: `build.py` → `build_furniture.py` → `add_sets.py` → `install_patches.py`.

```bash
cd app/code/Mavenbird
python3 tools/build.py .
python3 tools/build_furniture.py ../../../vendor/hyva-themes/koti-sample .
python3 tools/add_sets.py FashionSampleData FootwearSampleData HealthcareSampleData ElectronicsSampleData \
  GroceriesSampleData AutoPartsSampleData CosmeticsSampleData FitnessSampleData MedicareSampleData \
  OrganicSampleData FurnitureSampleData WineSampleData
python3 tools/install_patches.py .
```

Each industry module contains:

- `fixtures/config.json`: store code, root category, attribute set, variant attribute
- `fixtures/catalog.json`: product list used for categories and photos
- `fixtures/products.csv`: Magento import file (prices in the store's base currency)

## Jewelry (`HyvaSampleData*`)

- 7 top-level categories, 17 product categories, 192 visible products (10–13 per category)
- All product types: simple, configurable, grouped, bundle, virtual, downloadable
- 15 attributes, 4 attribute sets (Jewelry, Accessories, Services, Downloadable)
- Colour (visual) swatches and ring size / chain length / bangle size text swatches
- Tier prices on 8 simple products; 463 photo slots; 12 sample PDFs

| Category | Sub-categories (products) |
|---|---|
| Necklaces | Pendants & Chains (12), Chokers & Collars (10), Layered & Statement (11) |
| Earrings | Studs (12), Hoops & Huggies (11), Drops & Jhumkas (13) |
| Rings | Stackable Rings (12), Cocktail Rings (10) |
| Bracelets & Bangles | Bracelets (12), Bangles & Cuffs (11) |
| Anklets & Body Jewelry | (10) |
| Men's Jewelry | Men's Chains & Pendants (10), Men's Bracelets & Rings (11) |
| Sets & Gifting | Jewelry Sets (11, with 6 bundles), Care & Accessories (12, with 4 grouped), Gift Cards & Services (12, virtual), Digital Guides & Printables (12, downloadable) |

| Package | Contents |
|---|---|
| `HyvaSampleDataMedia` | Product images (copy to `pub/media/catalog`) |
| `HyvaSampleDataCatalog` | Attributes, categories, simple and virtual products, tier prices, industry stores |
| `HyvaSampleDataConfigurable` | Configurable products |
| `HyvaSampleDataSwatches` | Visual and text swatches |
| `HyvaSampleDataGroupedProduct` | Care simples and grouped collections |
| `HyvaSampleDataDownloadable` | Downloadable PDFs and links |
| `HyvaSampleDataBundle` | Bundles built from catalog simples |

`CreateIndustryStores` (in `HyvaSampleDataCatalog`) creates a store, store view and root category
for every industry and moves the Jewelry categories into the Jewelry root.

To reinstall the Jewelry data from scratch, create an empty file `var/.mavenbird-sample-data-reset`
and run `bin/magento setup:upgrade`.

## Notes

- **Photos are AI-generated demo photography**, except Furniture, which uses the Hyvä Koti photos.
- All product names, producers and reviews are fictional; no real brands. Medicare uses generic
  medicine names and every description is marked "Demo product, not for sale".
- PDFs are short sample documents; replace as needed.
- Not included: related/upsell/cross-sell links, customers, orders, CMS pages, theme config
  (CMS pages and home pages come from the Visual Builder module).

## License and attribution

OSL-3.0. The installer code is derived from the Hyvä Koti sample data, © Hyvä Themes, and keeps
its original headers. **Furniture product content and photos are taken from the Hyvä Koti sample
data**; check Koti's license before redistributing that module. All other product content,
attributes, categories, images and PDFs are by Mavenbird.
