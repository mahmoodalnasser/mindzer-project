# Mindzer Magento Developer Assessment

This repository contains a Hyvä child theme and four Magento modules. It covers all five parts of the assessment, from setting up the store and repairing gift orders to improving category performance and integrating a supplier catalog. The storefront and cart use Hyvä. Checkout uses the Hyvä Luma Checkout fallback.

## Run the store locally

For a fresh install, use Linux or WSL with Docker Engine, Docker Compose, Git, `rsync`, and access to `sudo`. Allocate at least 6 GB of RAM to Docker. Have your Adobe Commerce Marketplace keys and Hyvä Composer repository credentials available.

From the repository root, bootstrap Magento Open Source **2.4.9**:

```
./scripts/setup-magento.sh
```

The script creates the local Magento installation under `magento/`. Next, install the sample catalog and Hyvä packages, enable the assessment modules, build the child theme, and select **Mindzer Assessment** in Admin. The setup guide gives the commands in execution order. [Installation and theme configuration](REPORT.md#reproduction-instructions)

For an already configured installation, start the store with:

```
cd magento
bin/start
```

Open the [local storefront](https://mindzer.test/) or [Magento Admin](https://mindzer.test/admin/). Local Admin account settings are in `magento/env/magento.env`.

## Try the assessment features

The following walkthrough uses Magento sample data. Paths are relative to the local storefront.

| Feature and source | Where to try it | What to check |
| --- | --- | --- |
| [Gift Message Plus](GiftMessagePlus/) | `/fusion-backpack.html` | Enter a message, select wrapping, and add the backpack to the cart. Reload the cart to check that the message persists. With the assessment settings, one $59 backpack, $10 wrapping, and $5 shipping total **$74** at checkout. |
| [EcoRating](EcoRating/) | `/women/tops-women.html` | Scroll to **Eco Ratings in this category**. The sample category lists 50 rated products. Reload the page to compare a repeat visit with the first request. |
| [Frequently Bought Together](FrequentlyBoughtTogether/) | `/pursuit-lumaflex-trade-tone-band.html` | Select and clear related products to see the combined price change. **Add selection to cart** adds the main product and the selected items, then updates the mini-cart while the product page stays open. |
| [Supplier Catalog](SupplierCatalog/) | `/radiant-tee.html` | Scroll to **Supplier Products**. The module fetches the supplier’s paginated catalog and displays names and prices in the supplier’s currency. The verified live response contained 30 products priced in BHD. |

To enable the supplier feature, open **Stores → Configuration → Mindzer → Supplier Catalog → General** in Admin. Set the endpoint, token, and private key supplied by the assessment provider. The module starts disabled and caches successful catalog responses for five minutes.

## Verification results

*   **Gift orders.** On the original store and a clean 2.4.9 installation, a wrapped backpack reconciled to $74 and a plain backpack to $64 through order, invoice, and refund. Two wrapped backpacks totaled $143. Invoicing them separately produced $74 and $69, including shipping once. [Regression check](GiftMessagePlus/Test/verify-sales-totals.php)
*   **Category performance.** On the original 2.4.8-p5 benchmark, the first request for Women’s Tops fell from 11.34 seconds to 1.25 seconds. Repeat requests took about 0.10 seconds. The benchmark includes all 36 active category routes and records the pages that remained slow on a cold cache. [Measurements and profiling](speed-test.md)
*   **Clean install.** Chromium checks covered the homepage, empty cart, category panels, related-item cart updates, guest checkout, and all 30 supplier names and prices. The report records the installation issues, fixes, and time spent on each assessment part. [Full assessment report](REPORT.md)

The storefront theme lives in [themes/Mindzer/assessment](themes/Mindzer/assessment/). The [bootstrap script](scripts/setup-magento.sh) pins the Magento and Docker Magento versions used for fresh installations.