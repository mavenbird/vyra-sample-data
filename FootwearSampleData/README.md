# Mavenbird Footwear Sample Data

Footwear demo catalog, built on the same pattern as `Mavenbird_FashionSampleData`.

- Store `footwear_store` / store view `footwear` (reuses the Footwear root from `CreateIndustryStores`)
- 98 catalog-visible products (23 configurable with 5 UK sizes each, 115 child simples)
- Attribute set `Footwear`, configurable attribute `footwear_size`

| Department | Categories (products) |
|---|---|
| Men | Sneakers (6), Formal Shoes (6), Boots (6), Sandals & Slides (5) |
| Women | Heels (6), Flats (6), Sneakers (6), Boots (6), Sandals (6) |
| Kids | Sneakers (5), School Shoes (5), Sandals & Boots (5) |
| Sports | Running (5), Training & Court (5), Hiking & Outdoor (5) |
| Accessories | Socks (5), Shoe Care (5), Insoles & Laces (5) |

## Install

```bash
bin/magento module:enable Mavenbird_FootwearSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=footwear`.

## Photos

Put one square JPG per product at `media/catalog/product/f/w/<sku>_hero-photo.jpg`.
`media/photorealistic-manifest.json` lists every SKU with its generation prompt (same prompt style
as Fashion). Products without a photo are imported without an image.

To import photos added after install, re-run the patch:

```sql
DELETE FROM patch_list WHERE patch_name LIKE '%InstallFootwearCatalog';
```
then run `bin/magento setup:upgrade`.
The import is add/update, so re-running is safe.
