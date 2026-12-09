#!/usr/bin/env bash
# Installs sample data in the correct order, one step at a time:
#   1. Luma sample data   (pulled in by composer: this package requires magento/*-sample-data)
#   2. Hyvä Koti data     (bin/magento hyva:sampledata:deploy --keep-luma, from Hyva_Theme)
#   3. Mavenbird jewelry set, then the industries you choose, one by one
#   4. Retail (all industries combined) and Reviews - only when installing all industries
#
# Run from the Magento root:   vendor/mavenbird/vyra-sample-data/bin/install-sample-data.sh [options]
#   --industries=all|wine,organic,...   default: all
#   --skip-koti                         do not add Hyvä Koti
#   --yes                               do not ask for confirmation
#   --magento="warden env exec -T php-fpm bin/magento"   how to run bin/magento (default: bin/magento)
set -euo pipefail

M="bin/magento"; INDUSTRIES="all"; SKIP_KOTI=0; YES=0
for a in "$@"; do case "$a" in
  --industries=*) INDUSTRIES="${a#*=}";;
  --skip-koti)    SKIP_KOTI=1;;
  --yes)          YES=1;;
  --magento=*)    M="${a#*=}";;
  *) echo "Unknown option: $a" >&2; exit 2;;
esac; done

ALL_INDUSTRIES=(Fashion Footwear Healthcare Electronics Groceries AutoParts Cosmetics Fitness Medicare Organic Furniture Wine)
JEWELRY=(HyvaSampleDataCatalog HyvaSampleDataConfigurable HyvaSampleDataSwatches HyvaSampleDataGroupedProduct HyvaSampleDataDownloadable HyvaSampleDataBundle)
step() { echo; echo "==> $*"; }
run()  { echo "+ $M $*"; $M "$@"; }

if [ "$INDUSTRIES" = "all" ]; then SELECTED=("${ALL_INDUSTRIES[@]}"); WITH_RETAIL=1
else IFS=',' read -r -a SELECTED <<< "$INDUSTRIES"; WITH_RETAIL=0; fi

if [ "$YES" -ne 1 ]; then
  echo "This will install Luma + $([ $SKIP_KOTI -eq 0 ] && echo 'Hyvä Koti + ')Mavenbird sample data (${INDUSTRIES})."
  [ $SKIP_KOTI -eq 0 ] && echo "NOTE: 'hyva:sampledata:deploy --reinstall' RESETS existing catalog data (products, orders, customers). Use only on a demo/dev store."
  read -r -p "Continue? [y/N] " ans; [[ "$ans" =~ ^[Yy]$ ]] || exit 1
fi

ours=(); for m in "${JEWELRY[@]}"; do ours+=("Mavenbird_$m"); done
for i in "${ALL_INDUSTRIES[@]}"; do ours+=("Mavenbird_${i}SampleData"); done
ours+=(Mavenbird_RetailSampleData Mavenbird_ReviewsSampleData)

step "Disable Mavenbird data modules so Luma and Koti install first"
run module:disable "${ours[@]}" || true

if [ "$SKIP_KOTI" -eq 0 ]; then
  step "Add Hyvä Koti sample data (separate website, Luma kept)"
  run hyva:sampledata:deploy --keep-luma --reinstall
fi

step "Install Luma (+ Koti)"
run setup:upgrade

step "Jewelry set (required by Fashion and Retail)"
for m in "${JEWELRY[@]}"; do run module:enable "Mavenbird_$m"; done
run setup:upgrade --keep-generated

for i in "${SELECTED[@]}"; do
  name="${i%SampleData}"
  step "Industry: $name"
  run module:enable "Mavenbird_${name}SampleData"
  run setup:upgrade --keep-generated
done

if [ "$WITH_RETAIL" -eq 1 ]; then
  step "Retail (all industries) and Reviews"
  run module:enable Mavenbird_RetailSampleData Mavenbird_ReviewsSampleData
  run setup:upgrade --keep-generated
fi

step "Finish"
run cache:flush
echo "Done. Open a store with ?___store=<code> (e.g. wine). Run: $M indexer:reindex  if listings are empty."
