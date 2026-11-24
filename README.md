# Mavenbird Hyvä Sample Data (Fashion Jewelry)

Sample data for Magento 2 / Adobe Commerce, built to the same pattern as the Hyvä Koti sample data
(`docs.hyva.io/hyva-themes/getting-started/sample-data.htm`), but for a **fashion jewelry** store.

## What it creates

- 7 top-level categories and 17 product categories (category tree below)
- 192 catalog-visible products, **10 to 13 in every product category**
- Every product type: simple, configurable, grouped, bundle, virtual, downloadable
- 15 attributes, 4 attribute sets (Jewelry, Accessories, Services, Downloadable)
- Colour (visual) swatches and ring size / chain length / bangle size text swatches
- Tier prices on 8 simple products
- 463 photorealistic demo image slots and 12 sample PDFs

| Category | Sub-categories (products) |
|---|---|
| Necklaces | Pendants & Chains (12), Chokers & Collars (10), Layered & Statement (11) |
| Earrings | Studs (12), Hoops & Huggies (11), Drops & Jhumkas (13) |
| Rings | Stackable Rings (12), Cocktail Rings (10) |
| Bracelets & Bangles | Bracelets (12), Bangles & Cuffs (11) |
| Anklets & Body Jewelry | (10) |
| Men's Jewelry | Men's Chains & Pendants (10), Men's Bracelets & Rings (11) |
| Sets & Gifting | Jewelry Sets (11, with 6 bundles), Care & Accessories (12, with 4 grouped), Gift Cards & Services (12, virtual), Digital Guides & Printables (12, downloadable) |

"Products" means catalog-visible products. 47 of them are configurable, and their 138 child simples
(`Not Visible Individually`) are not assigned to categories, so category counts stay at 10 to 13.

## Packages

| Package | Contents |
|---|---|
| `mavenbird/hyva-sample-data` | Metapackage that requires everything below |
| `mavenbird/hyva-sample-data-media` | Product images (`pub/media/catalog`) |
| `mavenbird/hyva-sample-data-catalog` | Attributes, categories, simple and virtual products, tier prices |
| `mavenbird/hyva-sample-data-configurable` | Configurable products (colour, ring size, chain length, bangle size) |
| `mavenbird/hyva-sample-data-swatches` | Visual and text swatches |
| `mavenbird/hyva-sample-data-grouped-product` | Care simples and grouped collections |
| `mavenbird/hyva-sample-data-downloadable` | Downloadable PDFs and links |
| `mavenbird/hyva-sample-data-bundle` | Bundles built from catalog simples |

## Install from app/code

Modules live in `app/code/Mavenbird/HyvaSampleData*`; no Composer installation is required.

```bash
cp -an app/code/Mavenbird/HyvaSampleDataMedia/catalog/. pub/media/catalog/
bin/magento module:enable Mavenbird_HyvaSampleDataCatalog Mavenbird_HyvaSampleDataConfigurable Mavenbird_HyvaSampleDataSwatches Mavenbird_HyvaSampleDataGroupedProduct Mavenbird_HyvaSampleDataDownloadable Mavenbird_HyvaSampleDataBundle
bin/magento setup:upgrade
bin/magento cache:clean
```
The data is installed by data patches during `setup:upgrade`, so run it on a fresh or disposable
database. Reindexing is requested automatically; run `bin/magento indexer:reindex` if you want it now.

To reinstall from scratch, create an empty file `var/.mavenbird-sample-data-reset` and run
`bin/magento setup:upgrade`. This clears the sample categories, products and attributes first.

## Editing the data

Everything lives in `fixtures/*.csv` in each package. Prices are plain numbers and display in your
store's base currency. Images are keyed by file name (`/<c1>/<c2>/<sku>_hero-photo.jpg`).

## Notes

- **Images are AI-generated demo photography**, including reuse for matching products and size variants. All 463 image slots use versioned photo filenames.
- **PDFs are short sample documents**, replace as needed.
- Not included: related/upsell/cross-sell links, reviews, customers, orders, CMS pages, theme config.
- The multi-website mode inherited from the Koti code (`var/mavenbird-sample-data-config.json`) is
  kept but is not needed for a normal install.

## License and attribution

OSL-3.0. The installer code (models, setup classes, patches) is derived from the Hyvä Koti sample
data, copyright Hyvä Themes, and keeps its original headers. Product content, attributes, categories,
images and PDFs are by Mavenbird.

## Industry stores

`CreateIndustryStores` creates a store, store view and root category for Fashion, Furniture, Footwear, Healthcare, Electronics, Groceries, Auto Parts, Cosmetics, Fitness, Jewelry, Medicare, Organic and Wine under the existing website. Jewelry categories move from Default Category into the Jewelry root; their IDs and product assignments are retained. Other industry roots start empty.

Open the Jewelry store with `?___store=jewelry`. Each other store view uses its lower-case industry code (for example `auto_parts`).

## Product photography

AI-generated demo photographs are stored in `HyvaSampleDataMedia/catalog/product`. `HyvaSampleDataMedia/photorealistic-manifest.json` records the completed image replacements and their prompts. Versioned `-photo.jpg` filenames prevent browsers from retaining the previous placeholders. The same filenames are used in the product fixtures and Magento catalog.
