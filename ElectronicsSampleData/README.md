# Mavenbird Electronics Sample Data

Electronics demo catalog, same pattern as `Mavenbird_FashionSampleData` / `Mavenbird_FootwearSampleData`.

- Store view `electronics` (reuses the Electronics root from `CreateIndustryStores` if present)
- 96 catalog-visible products (9 configurable on `electronics_colour` – Colour)
- Attribute set `Electronics`; settings in `fixtures/config.json`

| Category | Products |
|---|---|
| Audio/Headphones | 6 |
| Audio/Speakers | 6 |
| Computers/Laptops & Tablets | 6 |
| Computers/Accessories | 6 |
| Phones & Wearables/Smartphones | 6 |
| Phones & Wearables/Wearables | 6 |
| Home & Entertainment/TV & Video | 6 |
| Home & Entertainment/Power & Cables | 6 |
| Audio/Turntables & Radio | 6 |
| Computers/Monitors & Printers | 6 |
| Computers/Networking & Storage | 6 |
| Phones & Wearables/Phone Accessories | 6 |
| Cameras & Drones/Cameras | 6 |
| Cameras & Drones/Drones & Security | 6 |
| Gaming/Gaming Gear | 6 |
| Home & Entertainment/Smart Home | 6 |

## Install
```bash
bin/magento module:enable Mavenbird_ElectronicsSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=electronics`.

## Photos
Place `media/catalog/product/e/l/<sku>_hero-photo.jpg` (prompts in `media/photorealistic-manifest.json`).
Products without a photo import without an image. To import photos added later:
`DELETE FROM patch_list WHERE patch_name LIKE '%InstallElectronicsCatalog';` then `bin/magento setup:upgrade`.
