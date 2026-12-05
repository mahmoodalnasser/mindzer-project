# Mindzer Magento Developer Assessment

I completed the Magento setup, repaired Gift Message Plus, and improved category performance. I also implemented and tested both advanced features.

| Part | Result | Approximate time |
| --- | --- | --- |
| 1\. Project setup | Magento, the Hyvä child theme, sample data, and the starter modules verified locally. | **~ 3 h** |
| 2\. Gift Message Plus | Complete locally. Cart, fees, and saved order details verified. | **~ 2.5 h** |
| 3\. Category performance | Optimized and verified locally. Before-and-after timings recorded. | **~5 h** |
| 4\. Frequently Bought Together | Implemented and verified locally in Chromium. | **~ 6 h** |
| 5\. Supplier API | Implemented and verified locally against all 30 live products. | **~ 3.5 h** |

The Part 1 figure is a retrospective hands-on estimate. Parts 2–5 use elapsed time between development milestones and include breaks and waiting. The child-theme commit also contains the first cart fix, so the Part 1 and Part 2 boundary is approximate. The Part 5 estimate ends at the final live-response code change. These estimates exclude the final invoice regression and clean-install verification.

## Part 1 — Project setup

### Implementation and configuration

*   The original implementation and performance measurements used Magento Open Source **2.4.8-p5** in developer mode on Ubuntu Linux (amd64). Docker Engine was **29.10.1** and Compose was **5.8.0**.
*   The original stack used Docker Magento revision `10361ec8df8cc451f2ca419a6bb523af2dc77180`. The stack used PHP **8.4.28**, MariaDB **11.8**, OpenSearch **3**, RabbitMQ **4.3**, and Valkey **8.1**.
*   Verified the Magento CLI version and healthy web, database, search, cache, and RabbitMQ containers. The storefront loaded in the browser. Signed in to Admin at `/admin` and verified sample products loaded.
*   Installed Hyvä **1.5.5**. Built the **Mindzer Assessment** child theme stylesheet with Tailwind **4.3.5** and activated the theme at website scope.
*   Confirmed both Mindzer modules are enabled and Magento reports that all modules are up to date.

### Troubleshooting and fixes

| Issue | Investigation and root cause | Fix |
| --- | --- | --- |
| The original Magento pin stopped installing on a clean checkout | Composer resolved Magento 2.4.8-p5 but blocked its required 3.x JWT framework releases under its advisory policy. | Updated the fresh-install pin to Magento Open Source 2.4.9, which resolves the 4.x dependency with Composer advisory blocking enabled. The original store remains on 2.4.8-p5. |
| Bootstrap advanced after a failed download | The Docker Magento download helper could report a failure in its output and still return a successful exit status. | Added a check for the installed Magento Composer package before setup. |
| Product pages on the clean installation returned HTTP 500 | The layout reported a duplicate description block. Module status showed that Composer had installed the Hyvä packages, but their Magento modules were disabled. | Explicitly enabled the Hyvä theme and checkout modules, ran the schema upgrade and generated the Hyvä source configuration before building Tailwind. |
| Child-theme assets could not be copied | Checking installed packages and the container filesystem confirmed the Hyvä parent theme was missing. | Installed Hyvä through the licensed Composer repository, then copied its web assets from the container and built the child theme stylesheet. |

**Environment and sysadmin blockers.** An existing listener on host port `5672` prevented RabbitMQ and the Magento stack from starting. Publishing RabbitMQ on `127.0.0.1:5673` resolved the conflict while preserving port `5672` inside Docker. The browser also could not resolve `mindzer.test`. Adding the hostname to the browser host’s hosts file restored access. Both blockers were resolved through local infrastructure configuration.

### Reproduction instructions

Use a Linux or WSL terminal with Docker Engine, Docker Compose, Git, `rsync`, and access to `sudo`. The installer needs at least 6 GB of RAM available to Docker. Run from the repository root. On an established installation, use `cd magento && bin/start` instead of the bootstrap script.

```
./scripts/setup-magento.sh
```

When Composer prompts, enter your Adobe Commerce Marketplace public key as the username and the private key as the password. Input is hidden. Composer stores credentials locally. The generated `magento/` tree, including its local configuration and certificates, is ignored by Git.

Open `https://mindzer.test/` and `https://mindzer.test/admin/` after setup. The local Admin account settings are in `magento/env/magento.env`.

From the repository root, install Magento sample data and the Hyvä packages used in the assessment. Enter the repository URL and key from the Hyvä Portal when prompted. Composer stores authentication locally.

```
cd magento
bin/magento sampledata:deploy &&
bin/magento setup:upgrade
```

Run the two `read` commands one at a time.

```
read -rp 'Hyvä Packagist repository URL: ' HYVA_REPO_URL
read -rsp 'Hyvä Composer key: ' HYVA_KEY
printf '\n'

bin/composer config repositories.private-packagist composer "$HYVA_REPO_URL" &&
bin/composer config --global --auth http-basic.hyva-themes.repo.packagist.com token "$HYVA_KEY" &&
bin/composer require hyva-themes/magento2-default-theme:1.5.5 hyva-themes/magento2-luma-checkout:1.1.7
unset HYVA_REPO_URL HYVA_KEY
```

Still in `magento/`, deploy the tracked modules and child theme into Magento’s application directory:

```
mkdir -p src/app/code/Mindzer src/app/design/frontend/Mindzer/assessment
rsync -a ../EcoRating ../GiftMessagePlus ../FrequentlyBoughtTogether ../SupplierCatalog src/app/code/Mindzer/
rsync -a ../themes/Mindzer/assessment/ src/app/design/frontend/Mindzer/assessment/

bin/magento module:enable Hyva_Theme Hyva_CompatModuleFallback Hyva_Email \
  Hyva_ThemeFallback Hyva_MollieThemeBundle Hyva_OrderCancellationWebapi \
  Hyva_BaseLayoutReset Hyva_LumaCheckout Mindzer_EcoRating Mindzer_GiftMessagePlus \
  Mindzer_FrequentlyBoughtTogether Mindzer_SupplierCatalog &&
bin/magento setup:upgrade &&
bin/magento indexer:reindex

tailwind_dir=app/design/frontend/Mindzer/assessment/web/tailwind
bin/magento hyva:config:generate &&
bin/npm --prefix "$tailwind_dir" ci &&
bin/npm --prefix "$tailwind_dir" run build
```

In Magento Admin, go to **Content → Design → Configuration**, edit **Main Website**, set **Applied Theme** to **Mindzer Assessment**, and save. The storefront and cart use the child theme. The checkout uses the Luma fallback. To enable live supplier data, go to **Stores → Configuration → Mindzer → Supplier Catalog → General** and enter the working credentials supplied separately by the assessment provider.

```
bin/magento cache:flush
bin/magento module:status Mindzer_EcoRating Mindzer_GiftMessagePlus \
  Mindzer_FrequentlyBoughtTogether Mindzer_SupplierCatalog
bin/magento setup:db:status
```

I repeated the installation from a separate clean checkout on Magento 2.4.9, with fresh database and application volumes. The verification stack used a distinct Compose project, loopback ports, and a local test certificate so it could run alongside the original store. I reused the existing authorized Composer credentials and applied the website theme through Magento’s configuration model. The clean store reported all modules up to date. Chromium opened the homepage and empty cart, rendered 50 Women’s Tops and 48 Men’s Tops ratings, verified one-click related-item addition and the mini-cart refresh, and matched all 30 supplier names and BHD prices. Three guest orders on 2.4.9 repeated the $74, $64, and $143 invoice and refund checks. The historical performance measurements below refer to the original 2.4.8-p5 store.

| To verify | Open |
| --- | --- |
| Gift message and wrapping | `/fusion-backpack.html`, then `/checkout/cart/` |
| Eco Ratings panel and category speed | `/women/tops-women.html` or `/men/tops-men.html` |
| Frequently Bought Together | `/pursuit-lumaflex-trade-tone-band.html` using Magento sample data |
| Live supplier catalog | `/radiant-tee.html`, then scroll to **Supplier Products** |

### Verification

#### Initial smoke test on 3 December 2026

From `magento/`, `bin/magento module:status Mindzer_EcoRating Mindzer_GiftMessagePlus` reported both modules enabled, and `bin/magento setup:db:status` reported that all modules were up to date.

| Page | Path | HTTP status | Total time | Result |
| --- | --- | --- | --- | --- |
| Women | `/women.html` | 200 | 0.17 s | Eco Ratings panel absent |
| Women’s Tops | `/women/tops-women.html` | 200 | 12.27 s | Eco Ratings panel present |
| Women’s Tees | `/women/tops-women/tees-women.html` | 200 | 3.36 s | Eco Ratings panel present |
| Men’s Tees | `/men/tops-men/tees-men.html` | 200 | 3.39 s | Eco Ratings panel present |
| Radiant Tee | `/radiant-tee.html` | 200 | 0.46 s | Gift form absent from the response HTML |
| Cart | `/checkout/cart/` | 500 | 0.19 s | Magento logged a missing `GiftConfig` class |

The cart error in Magento’s log was `Class "Mindzer\GiftMessagePlus\Model\GiftConfig" does not exist`. The product response referenced assets from the active `Mindzer/assessment` theme.

I measured total duration using local HTTPS requests. To repeat a request:

```
curl -ksS --resolve mindzer.test:443:127.0.0.1 -o /dev/null \
  -w 'HTTP %{http_code}, total %{time_total}s\n' \
  https://mindzer.test/women/tops-women.html
```

These were initial observations. The repeated before-and-after measurements are in [speed-test.md](speed-test.md).

## Part 2 — Gift Message Plus

### Implementation and configuration

*   Repaired the gift flow across the Hyvä product page and cart, the Luma fallback checkout, and the Magento Admin order view. Gift selections persist through order placement, and the wrapping fee appears in cart and checkout totals.

### Troubleshooting and fixes

| Issue | Investigation and root cause | Fix |
| --- | --- | --- |
| Cart returned HTTP 500, even when empty | The browser exception and Magento system log pointed to a missing class. The dependency injection configuration for `CartGiftSummary` referenced `Model\GiftConfig`. The module defines `Model\Config`. | Corrected the constructor argument, deployed the XML and flushed caches. The cart returned HTTP 200. |
| Checkout displayed “No Checkout module installed” | Magento Checkout was enabled. Composer showed that the active Hyvä theme had no checkout fallback package installed. | Installed the Hyvä Luma Checkout fallback **1.1.7**, upgraded Magento and flushed caches. [Hyvä Luma Checkout setup guide](https://docs.hyva.io/hyva-checkout/faq/luma-checkout-faq.html) |
| Gift form was absent from product pages | The product HTML contained no gift fields. The starter layout targeted `product.info.gift.options`, while the Hyvä add-to-cart form rendered children of `product.info.form`. | Attached the gift block to `product.info.form`. |
| Gift choices disappeared after adding an item | Once the form rendered, the cart still omitted both fields. Magento calls `Processor::prepare()`, and the plugin defined `afterPrepareItem()`. | Renamed the hook to `afterPrepare()` so Magento saves submitted gift data. |
| Adding the same SKU with different gift choices overwrote the first line | Magento matched items before the gift plugin copied the fields. The choices were absent from item matching. Cleaning only the config and page caches during the first retest also left the new plugin registration stale. | Added a quote option derived from the normalized message and wrap choice before matching, protected legacy gifted lines from plain additions, and refreshed all cache types. |
| Gift metadata was missing on saved orders | The quote retained both fields, but the order item lost them. The observer subscribed to `sales_quote_submit_before`, while Magento dispatches `sales_model_service_quote_submit_before`. | Updated the event subscription so the observer copies the fields before order persistence. |
| A $74 wrapped order produced a $64 invoice | Preparing an invoice for order 000000007 reproduced the missing $10. The quote collector charged wrapping, but the order had no fee snapshot and Magento had no invoice or credit-memo collector for it. | Persist the order and base currency amounts at purchase. Allocate the saved fee to invoiced wrapped units and refund only amounts previously invoiced. Recover historical fees where the original quote address still matches the order. |
| Wrapping increased the grand total without a fee row | The collector added the fee, but the quote address had no persisted amount for later totals reads. The Hyvä cart and Luma checkout also lacked renderers for the segment. The first schema upgrade rejected a duplicate quote-address declaration. | Removed the duplicate declaration, persisted the amount, added both renderers and marked existing wrapped carts for recalculation. |
| A previously wrapped cart still showed a fee after wrapping was disabled | A read-only request returned the stored $69 total, while changing quantity or submitting shipping forced recalculation and removed the $10 fee. | Recalculate stale disabled-cart totals when read, without saving the quote as a side effect. Resolve the setting at the quote’s store scope. |

### Verification

*   **Cart and checkout.** The cart returned HTTP 200, and the Luma shipping form and order summary rendered. The gift form appeared on Radiant Tee and Fusion Backpack. In the browser, the submitted message and wrap choice persisted after a cart reload.
*   **Cart item matching.** Identical choices merged. Distinct messages and plain items stayed separate. One wrapped item added $10, and three wrapped units added $30. Removing the wrapped item removed the fee row.
*   **Fee display.** The Hyvä cart visibly displayed the fee row and updated it when quantity changed. The Luma checkout fee row was checked through the totals response, component configuration, and assets.
*   **Order persistence.** A Check / Money Order test order saved the message and wrap flag. The Magento Admin gift block showed the wrapped item and its message.
*   **Disabled wrapping.** With wrapping disabled for the default store view, the first Hyvä cart reload and a direct totals request both returned $59 with no wrapping line. The gift form was hidden. Checkout showed $64 ($59 item plus $5 shipping), with no wrapping fee. Restoring the setting brought back the form and the existing cart’s original $10 fee.
*   **Final regression.** Two backpacks with different gift selections remained separate, preserved both messages, and totaled $128 with one $10 wrapping fee. The watch-and-backpack cart still showed $20 wrapping and a $124 total, and checkout showed $134 with shipping. Test order `000000007` saved the correct message, wrap flag, and $74 grand total.

Three new guest Check / Money Order purchases of Fusion Backpack were placed through Chromium. Magento's invoice and credit-memo services reconciled the following totals in a database transaction that was rolled back after verification.

| Order | Checkout and order | Invoices | Refunds |
| --- | --- | --- | --- |
| 000000008, one wrapped unit | $74 | $74 | $74 |
| 000000009, one plain unit | $64 | $64 | $64 |
| 000000010, two wrapped units | $143 | $74 and $69 | $74 and $69 |

The two-unit order includes $5 shipping once. A full invoice prepared for historical order 000000007 also came to $74 after migration. Historical orders whose original quote amount cannot be recovered require individual reconciliation. The invoicing and refund regression can be repeated from the Magento root with three fresh local Check / Money Order purchases matching these rows. Use a $5 shipping method on each order, including the two-unit order.

```sh
php app/code/Mindzer/GiftMessagePlus/Test/verify-sales-totals.php WRAPPED_ORDER PLAIN_ORDER TWO_WRAPPED_ORDER
```

## Part 3 — Category performance

### Implementation and configuration

*   The panel now loads rating attributes with the category collection and reads each configurable product’s eligible children from its linked collection, removing individual repository reloads. The calculator runs the original emissions simulation only when its penalty could change the grade and caches that decision by emissions input and SKU. The category page can use full-page cache and carries cache tags for the category and rated products. Magento invalidates a configurable parent’s product tag when a child is saved.

### Troubleshooting and fixes

| Issue | Investigation and root cause | Fix |
| --- | --- | --- |
| Category requests repeatedly loaded the same products | Women’s Tops reloaded 734 products or variants for 50 rated products. Across three requests, the median time spent on those reloads was 5.03 s. Men’s Tees showed the same pattern with 180 reloads for 12 rated products. | Batch-loaded rating attributes and read eligible variants through each configurable product’s linked collection. |
| Emissions simulation made first visits slow | On Women’s Tops, the median time spent on simulation was 7.09 s. Enabling full-page caching alone gave repeat requests of about 0.055 s, while the first request still took 13.60 s. | Run the simulation only when its penalty can change the grade. Cache the penalty decision and enable full-page caching with category and product tags. |
| The first batch-loading pass reordered the rating panel | HTML differed on 24 pages. Comparing rows independently of their order confirmed that the products, materials and grades matched. | Preserved the original product-ID sequence while reading batch-loaded data. Panel HTML matched byte for byte on all 36 active category pages. |

### Verification

*   **Performance baseline.** Screened all 36 active category URLs. Twenty-four took at least two seconds and missed full-page cache on all three repeats. [Full timings and request profiling](speed-test.md)
*   **Performance after the fix.** The first request was faster on all 24 previously slow routes, and both repeat requests hit full-page cache on every route. Women’s Tops fell from 11.34 s to 1.25 s on the first request and roughly 0.10 s on repeat visits. Men’s Tops fell from 10.10 s to 4.07 s on the first optimized sweep and roughly 0.08 s on repeat visits. With confidence decisions already cached, three full-page rebuilds on Men’s Tops took 0.77–0.85 s. Four first requests in the optimized sweep still exceeded the two-second screening threshold.
*   **Cache invalidation.** Saved a temporary weight change on a Radiant Tee variant. The cached Women’s Tees page rebuilt and the parent rating changed from A to E. Restoring the original weight invalidated the page again and restored grade A and the original panel HTML.

## Part 4 — Frequently Bought Together

### Implementation and configuration

*   **Implementation.** Added `Mindzer_FrequentlyBoughtTogether` under `FrequentlyBoughtTogether/`. Its Hyvä product layout uses Magento’s Related Products collection and shows at most three catalog-visible, salable related items that Magento can add without further configuration. Products requiring their own configuration remain accessible from the standard related-products area. The main product can be configurable and retains its selections.
*   **Pricing and cart.** The block shows a combined product price from Magento’s display prices. Checkboxes update it immediately, and it responds to the main product’s quantity and price events. The button submits the existing product form and the selected related IDs in one AJAX POST to Magento’s native Add to Cart action. The request preserves gift options, and the cart endpoint still calculates the authoritative quote totals.
*   **Hyvä compared with Luma.** The storefront block uses Hyvä’s Alpine.js and Tailwind conventions rather than Luma’s Knockout observables and RequireJS components. After the AJAX POST, it dispatches `reload-customer-section-data`; the existing mini-cart receives the updated private content through `private-content-loaded`. Luma fallback remains configured for checkout. [Hyvä section data](https://docs.hyva.io/hyva-themes/writing-code/working-with-sectiondata.html) · [Hyvä product price events](https://docs.hyva.io/hyva-themes/writing-code/hyva-javascript-events.html)

### Troubleshooting and fixes

| Issue | Investigation and root cause | Fix |
| --- | --- | --- |
| The original button allowed adding the main product with no related selection | An empty selection still left the bundle button enabled and submitted the regular product form. | Disabled and dimmed the bundle button until at least one related item is selected. |
| The first fixture could not exercise three selections | Quest Lumaflex had only two eligible related items. | Used Pursuit Lumaflex to verify the three-item limit and combined price. |

### Verification

*   **Browser verification.** On Pursuit Lumaflex, zero, one, and three selections showed totals of **$16.00**, **$23.00**, and **$40.00**. Toggling an item off lowered the total immediately. With one or three related items selected, one AJAX request added exactly the expected items and refreshed the mini-cart while the product page stayed loaded. The follow-up verified that an empty selection sends no cart request. A gift message and wrap choice still appeared on the main item in the cart.
*   **Configurable verification.** Temporarily added one simple related item to Radiant Tee. Verified that missing size and color prevented submission, selecting both options and quantity two updated the live total to **$51.00**, and the mini-cart contained two configured tees and one related item. Removed the temporary catalog link after the test.

## Part 5 — Supplier catalog on the product page

### Implementation and configuration

*   **Implementation.** Added `Mindzer_SupplierCatalog` under `SupplierCatalog/`. A Hyvä product-page block requests product names and prices from a Magento JSON endpoint after the page loads. Magento fetches the supplier catalog over HTTPS and caches successful results for five minutes. Supplier products are displayed without creating Magento catalog products.
*   **Configuration.** Go to **Stores → Configuration → Mindzer → Supplier Catalog → General**. Enable the feature and set the API Endpoint, Token, and Private Key. Magento stores both credential fields encrypted and sends them only to the supplier. The module starts disabled until it is configured.
*   **Live response and assumptions.** The supplier sends a `products` list, `currency: BHD`, and `meta` with `page`, `per_page`, `total`, and `total_pages`. Product names are localized objects with `en` and `ar` values. The module uses the Magento store’s language and falls back to English. It displays the supplier’s numeric `price` in the returned currency, with no currency conversion or special-price calculation. It increments the `page` parameter when the metadata indicates more pages and checks the collected count against the reported total.

### Troubleshooting and fixes

| Issue | Investigation and root cause | Fix |
| --- | --- | --- |
| Supplier API requests returned HTTP 401 | Bearer authorization returned `missing_credentials`. The provider required `Token` and `Private-Key` headers. A direct request with those headers isolated a second failure, `invalid_token`, to the credentials provided in the brief. | Sent the required headers and configured the replacement token from the provider. The live API returned HTTP 200. |
| The supplier block stayed hidden after enabling it | Radiant Tee served a cached page from before the feature was enabled. | Added a configuration-save observer to invalidate full-page cache. Toggling the setting in Admin produced a fresh page with the correct block state on the next request. |

### Verification

*   **Local verification.** Using a temporary two-page supplier fixture, Chromium rendered all three names and prices on Radiant Tee, including a product on page two. Repeated requests reused the successful cache during a simulated outage. Rejected credentials, an outage with an empty cache, malformed data, cross-origin pagination, and a mismatched count returned an unavailable response. The product page still loaded and showed the unavailable message. Verified encrypted storage through Magento's Admin configuration model and removed the temporary fixture and settings afterward.
*   **Live verification.** Sent `GET /v1/products` and `GET /v1/products?page=2` to the supplier and confirmed 30 distinct products, 20 on page one and 10 on page two. Saved the replacement credentials through Magento’s encrypted Admin configuration. Magento’s `/mindzer_supplier/products/index/` endpoint returned HTTP 200 with all 30 products. Chromium displayed all 30 English names and BHD prices under **Supplier Products** on `/radiant-tee.html`, matching the direct supplier response.
