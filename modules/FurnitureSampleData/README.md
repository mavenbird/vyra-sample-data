# Mavenbird Furniture Sample Data

Furniture catalog taken from the Hyva Koti sample data (`vendor/hyva-themes/koti-sample`):
its simple and configurable products, descriptions, prices and photos. Same installer as the other
Mavenbird industry modules. SKUs and URL keys are prefixed `fn-` so they never clash with Koti itself.

- Store view `furniture`, root category **Furniture** (Koti's category tree beneath it)
- 95 catalog-visible products (9 configurable on `furniture_option`)
- Koti's own attributes (material, colour, style, …) are not created; variants use one `furniture_option` attribute

| Category | Products |
|---|---|
| Living Room/Seating | 5 |
| Bedroom/Beds | 2 |
| Bedroom/Seating | 2 |
| Dining/Seating | 4 |
| Bedroom/Textiles | 3 |
| Accessories/Objects | 5 |
| Office/Storage | 3 |
| Accessories/Vases & Vessels | 4 |
| Dining/Tableware | 5 |
| Dining/Storage | 3 |
| Living Room/Storage | 4 |
| Office/Seating | 2 |
| More/Outdoor/Seating | 2 |
| Dining/Lighting | 2 |
| Accessories/Wall Decor | 4 |
| Living Room/Textiles | 3 |
| Accessories/Textiles | 3 |
| Office/Desks | 3 |
| Office/Accessories | 4 |
| Bedroom/Dressers | 2 |
| Living Room/Fireplaces | 4 |
| Living Room/Lighting | 4 |
| Bedroom/Lighting | 2 |
| Office/Lighting | 2 |
| More/Outdoor/Accessories | 3 |
| Bedroom/Nightstands | 3 |
| Living Room/Tables | 5 |
| Dining/Tables | 3 |
| More/Outdoor/Tables | 3 |
| More/Gift Cards | 1 |

## Install
```bash
bin/magento module:enable Mavenbird_FurnitureSampleData
bin/magento setup:upgrade
bin/magento indexer:reindex
```
Open with `?___store=furniture`.

Koti sample data is © Hyva Themes; check its license (vendor/hyva-themes/koti-sample) before redistributing.
