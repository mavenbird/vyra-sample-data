# Mavenbird Wine Sample Data

Wine demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `wine` (reuses the Wine root from `CreateIndustryStores` if present)
- 96 catalog-visible products (15 configurable on `wine_bottle_size` – Bottle Size)
- Attribute set `Wine`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Red Wine/Cabernet & Bordeaux Blends | 6 |
| Red Wine/Pinot Noir & Light Reds | 6 |
| Red Wine/Shiraz & Bold Reds | 6 |
| White Wine/Chardonnay | 6 |
| White Wine/Crisp Whites | 6 |
| White Wine/Aromatic Whites | 6 |
| Rose & Sparkling/Rose | 6 |
| Rose & Sparkling/Sparkling | 6 |
| Fortified & Dessert/Fortified | 6 |
| Fortified & Dessert/Dessert Wine | 6 |
| Low & No Alcohol/Alcohol-Free | 6 |
| Gifts & Cases/Mixed Cases | 6 |
| Gifts & Cases/Gift Sets | 6 |
| Accessories/Glassware | 6 |
| Accessories/Openers & Tools | 6 |
| Accessories/Storage & Serving | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_WineSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=wine`.

## Photos
Place `media/catalog/product/w/n/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallWineCatalog';` then `bin/magento setup:upgrade`.
