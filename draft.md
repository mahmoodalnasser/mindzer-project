# Assessment notes

The candidate brief gives one week for the assessment. Parts 1–3 are required and Parts 4–5 are advanced. AI assistance is allowed, and I am responsible for reviewing and understanding every line I submit.

| Part | Current status | Actual time spent |
| --- | --- | --- |
| 1\. Project setup | Complete locally. Submission packaging is pending. | To record |
| 2\. Gift Message Plus | Complete locally. Cart, fees, and saved order details verified. | To record |
| 3\. Category performance | Optimized and verified locally. Before-and-after timings recorded. | To record |
| 4\. Frequently Bought Together | Implemented and verified locally in Chromium. | To record |
| 5\. Supplier API | Advanced. Implementation pending. | To record if attempted |

## Part 1 — Local setup complete

### What I got running

*   Pushed the original Mindzer modules to `origin/main` in commit `225c541`.
*   Installed Magento Open Source **2.4.8-p5** in developer mode on Ubuntu Linux (amd64). Docker Engine was **29.10.1** and Compose was **5.8.0**.
*   Used Docker Magento revision `10361ec8df8cc451f2ca419a6bb523af2dc77180`. The stack used PHP **8.4.28**, MariaDB **11.8**, OpenSearch **3**, RabbitMQ **4.3**, and Valkey **8.1**.
*   Verified the Magento CLI version and healthy web, database, search, cache, and RabbitMQ containers. The storefront loaded in the browser after fixing hostname resolution. Signed in to Admin at `/admin` and verified sample products loaded.
*   Installed Hyvä **1.5.5**. Built the **Mindzer Assessment** child theme stylesheet with Tailwind **4.3.5** and activated the theme at website scope.
*   Confirmed both Mindzer modules are enabled and Magento reports that all modules are up to date.

### Problems and fixes

| Problem | Cause and fix |
| --- | --- |
| `gh` was missing and device login could not open a browser | Installed GitHub CLI **2.45.0** with `apt`. Ubuntu's `xdg-open` could not launch a browser, so I opened the device login page manually and completed authentication. |
| GitHub rejected repository creation | The intended repository already existed. I added it as `origin` and pushed `main` successfully. |
| RabbitMQ could not bind host port `5672`, so PHP-FPM and Magento could not start | An existing listener already held the port. Repeating the download and setup before editing `compose.yaml` produced the same error. I installed `ripgrep` when the first search command failed, located the mapping, verified `5673` was available, and changed it to `127.0.0.1:5673:5672`. RabbitMQ started healthy. Magento continues to use port `5672` inside Docker. |
| The download error still let the original shell chain advance to setup | The Docker Magento download helper can return success after printing an error. The reproduction script checks for the installed Magento Composer package before running setup. |
| Composer paused for Marketplace authentication | After the port conflict was resolved, downloading Magento from `repo.magento.com` required Adobe Marketplace access keys. I entered the public key as the username and the private key as the password and verified the installed Magento version. |
| HTTPS setup reported a missing certificate authority file and missing `libnss3-tools` | These messages did not stop installation. The setup script created a local CA and generated an HTTPS certificate for `mindzer.test`. |
| Browser reported a DNS error for `mindzer.test` | Ubuntu resolved the name, and `curl` returned HTTP 200 with a direct localhost mapping. Adding the hostname to the browser machine's hosts file resolved browser access. |
| The first child-theme copy failed with `cannot stat` | The host path was missing, and a container-side check also confirmed the parent theme had yet to be installed. I configured the license's Private Packagist repository and global Composer authentication inside Docker, installed Hyvä with `bin/composer require`, and verified version **1.5.5**. Copying the parent theme's `web` files from the container succeeded. |
| Plain `composer show` could not find `composer.json` | I ran the host Composer command from the Docker wrapper directory. Using `bin/composer show` ran the command in the installed Magento application inside Docker and printed the installed packages. |

### Reproduce on the laptop

On a fresh clone, use a Linux or WSL terminal with Docker Engine, Docker Compose, Git, and access to `sudo`. The installer needs at least 6 GB of RAM available to Docker.

```
./scripts/setup-magento.sh
```

When Composer prompts, enter your Adobe Commerce Marketplace public key as the username and the private key as the password. Input is hidden. Composer stores credentials locally. The generated `magento/` tree, including its local configuration and certificates, is ignored by Git.

Open `https://mindzer.test/` and `https://mindzer.test/admin/` after setup. The local Admin account settings are in `magento/env/magento.env`. If the browser runs on Windows and Docker runs in WSL, add `127.0.0.1 mindzer.test` to the Windows hosts file as an administrator and run `ipconfig /flushdns` in PowerShell.

To start an already installed environment, run `cd magento && bin/start`.

### Smoke test on 3 December 2026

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

These are single-request timings. For Part 3, collect repeated before-and-after measurements for the same category URLs under equivalent cache conditions.

The laptop script covers the base Magento installation. The setup instructions for the submission still need to cover Hyvä, the child theme, the checkout fallback, and the custom modules.

## Part 2 — Gift Message Plus complete locally

### Cart crash — fixed and verified

*   **Reproduction.** Open `/checkout/cart/` directly or add a sample item and use the storefront cart icon → **View and Edit Cart**. The direct HTTP check returned **500** before the fix, and even an empty cart triggered the error. The browser exception and Magento's `var/log/system.log` both identified the missing class.
*   **Root cause.** `GiftMessagePlus/etc/di.xml` configured the `config` constructor argument for `CartGiftSummary` as `Mindzer\GiftMessagePlus\Model\GiftConfig`. The class defined in `GiftMessagePlus/Model/Config.php` is `Mindzer\GiftMessagePlus\Model\Config`. Magento failed while creating the cart view model.
*   **Failed attempt.** Copying the XML into Magento and flushing caches still returned **500**. Checking the tracked file, the installed host copy, and the container copy showed that all three still contained `GiftConfig`. The first copy had deployed the original value.
*   **Fix.** Updated the argument to `Mindzer\GiftMessagePlus\Model\Config`, copied the changed XML into Magento, checked the class reference inside the container, and flushed caches.
*   **Verification.** The same direct request to `/checkout/cart/` returned **HTTP 200**. A browser retest with an item and the full gift flow are still pending.

From `magento/`, the deployment and verification commands were:

```
cp ../GiftMessagePlus/etc/di.xml src/app/code/Mindzer/GiftMessagePlus/etc/di.xml &&
bin/clinotty grep -n 'name="config"' app/code/Mindzer/GiftMessagePlus/etc/di.xml &&
bin/magento cache:flush

curl -ksS -o /dev/null -w 'Cart HTTP %{http_code}\n' \
  https://mindzer.test/checkout/cart/
```

### Checkout setup issue — shipping form verified

*   **Symptom.** After activating the Hyvä child theme, opening `/checkout/` showed the “No Checkout module installed” placeholder. **Proceed to Checkout** opens this route, while **View and Edit Cart** opens the cart route above.
*   **Investigation and cause.** `bin/magento module:status Magento_Checkout` reported that Magento's checkout module was enabled. `bin/composer show hyva-themes/magento2-luma-checkout` reported that the fallback package was missing. The active Hyvä theme had no checkout implementation configured.
*   **Fix.** Installed the Luma Checkout fallback with `bin/composer require hyva-themes/magento2-luma-checkout`, then ran `bin/magento setup:upgrade` and `bin/magento cache:flush`. The fallback uses Magento's standard checkout for the checkout route while the storefront continues to use the Mindzer Hyvä child theme. [Hyvä Luma Checkout setup guide](https://docs.hyva.io/hyva-checkout/faq/luma-checkout-faq.html)
*   **Verification.** With a sample item in the same browser session, `/checkout/#shipping` showed the Luma shipping address form and an order summary with one item. Payment and order placement still need a test. Capture the installed fallback version with `bin/composer show hyva-themes/magento2-luma-checkout` for the final report.
*   **Local evidence.** `references/image3.png` shows the working shipping form. `references/image2.png` shows the earlier cart exception. Git ignores the screenshots.

### Product gift form and cart data — fixed and verified

*   **Reproduction.** Open Radiant Tee at `/radiant-tee.html` under the active Mindzer child theme. The product page returned **HTTP 200**, but the **Make it a gift** section, gift message field, and wrap checkbox were absent. The HTML check found no `mindzer-gift-form`, `mindzer_gift_message`, or `mindzer_gift_wrap` markers.
*   **Missing form cause and fix.** The starter layout targeted `product.info.gift.options`. The installed Hyvä layout and template showed that Hyvä renders the children of `product.info.form` inside `product_addtocart_form`. Changed the layout to attach the gift block there. Both fields rendered on Radiant Tee and Fusion Backpack.
*   **Gift data cause and fix.** After the form rendered, adding Fusion Backpack succeeded, but the cart omitted both gift options. Magento calls `Processor::prepare()`, while the plugin defined `afterPrepareItem()`. Renamed the hook to `afterPrepare()` so Magento saves the submitted data.
*   **Verification.** PHP lint passed. The first command-line submission omitted the form-key cookie that Hyvä normally sets in the browser. After matching the browser’s field and cookie, the request reached the cart and exposed the plugin issue. With the fix applied, a fresh guest cart showed the product, message, and wrapped status on two requests.
*   **Browser verification.** The form rendered, the product could be added, and the message and wrapping choice remained visible after reloading the cart.

### Follow-up tests on gift options, fees, and order persistence

| Case | Observed result |
| --- | --- |
| One wrapped Fusion Backpack | $59 subtotal and $69 total before shipping and tax |
| Change wrapped quantity from one to two | $118 subtotal and $138 total |
| Two backpacks without gift options | $118 subtotal and total |
| Remove the wrapped line | Cart total returned to $0 |
| Message only | Message displayed in the cart, no wrapped label, and $59 total |
| Wrap only | Wrapped label displayed and $69 total |
| Same SKU with different gift choices | Magento merged the two units into one line. The second message replaced the first, and adding the unwrapped unit removed the wrapping fee for the merged line. |
| Checkout totals and offline test order | Checkout showed a $74 grand total for a $59 item, $10 wrapping, and $5 flat-rate shipping. Local order `000000004` was placed with Check / Money Order and saved a $74 grand total. |
| Gift metadata on the order | The quote item retained both fields, but the saved order item had a null message and a wrap flag of 0. Loading the order through the Magento Admin gift block returned zero gift rows. |
| Disable setting | Disabling at default scope hid the form and ignored submitted gift options on a fresh cart, which remained at $59. A previously wrapped cart still returned its old $69 total on a totals read while disabled. The setting was restored and the form reappeared. |

The original cart and checkout API responses included the wrapping fee in their grand totals and had no separate `mindzer_giftwrap` total segment. The display and disable-setting fixes are documented below.

### Fixes for mixed gift choices and order persistence

*   **Cart line matching.** Magento compared the candidate product and its options before the gift plugin copied the submitted fields. Because gift choices were absent from that comparison, Magento reused the line and the second submission overwrote the first. The module now adds a quote option derived from the normalized message and wrap selection before Magento matches the item. Older gifted lines without that option are protected from plain additions.
*   **Order data.** The observer subscribed to `sales_quote_submit_before`, but Magento dispatches `sales_model_service_quote_submit_before`. Updated the subscription so the observer copies the fields before Magento saves the order.
*   **Failed retest.** Cleaning only the config and page caches left the product-type hook absent from Magento’s plugin list. The first retest still merged the lines. Cleaning all cache types refreshed the plugin registration.
*   **Cart retest.** Two additions of Fusion Backpack with different messages and one wrap choice produced two lines, preserved both messages, and increased the $118 subtotal to $128. A further test confirmed that identical choices merge while a different message and a plain item stay separate. Three wrapped units contributed $30 after accounting for the sample-data discount.
*   **Order retest.** Local test order `000000006` retained the message and wrap flag and saved a $74 grand total using Check / Money Order. Loading the saved order through Magento’s Admin gift block returned one wrapped item and its message.

### Gift wrapping fee line — fixed and verified in totals and page output

*   **Symptom.** In the before screenshot, `references/image4.png`, the Hyvä cart lists two wrapped items and jumps from a $104 subtotal to a $124 grand total. There is no row explaining the $20 charge.
*   **Investigation and cause.** Magento’s collector already added the fee to the total. The total reader builds summary segments from the quote address on later requests, and the wrapping amount had no database column there. Both the Hyvä cart and Luma checkout also needed a renderer for the custom segment.
*   **Fix.** Persisted the amount on the quote address and added a **Gift Wrapping** row to the Hyvä cart and Luma checkout. A one-time data patch marks active carts containing wrapped items for recalculation. The existing collector still calculates the amount once per totals calculation.
*   **Failed attempt.** The first schema upgrade rejected a duplicate quote-address declaration. Removed the duplicate and reran the upgrade successfully.
*   **Verification.** The same watch and backpack returned a $104 subtotal, $20 Gift Wrapping segment, and $124 grand total. After adding $10 shipping, checkout returned $134 with the same $20 wrapping segment. Quantity changes updated the line from $10 to $20, and an unwrapped cart or removal of the wrapped item returned no line. An isolated cart created before the upgrade recalculated and returned its wrapping segment. Verified the cart row markup, checkout component configuration, and checkout assets over HTTPS. The browser retest in `references/image.png` shows the $20 Gift Wrapping line between the $104 subtotal and $124 grand total, with both gift messages visible. Visual verification at checkout is still pending.

### Existing cart after disabling gift wrapping — fixed and verified

Used two separate guest carts with one wrapped $59 item in each and temporarily disabled Gift Message Plus at default scope. Before disabling, each total was $69 including $10 wrapping.

*   A direct totals read and a Hyvä cart reload still showed $69 and a $10 wrapping segment while the feature was disabled.
*   Changing the first cart to two units forced a recalculation. The subtotal and grand total were both $118, and the wrapping segment disappeared.
*   On the second cart, submitting shipping information recalculated checkout to $64 ($59 item and $5 shipping), without the wrapping segment. The payment-information response also reported $64. No order was placed in this retest.
*   Restored the original setting and verified that the product gift form reappeared.

**Root cause and fix.** Magento reused the stored cart totals on read-only requests and applied the disabled setting when recalculating. The totals repository now recalculates before returning a disabled cart that still has a stored wrapping fee. This refreshes the response without saving the quote as a side effect of reading totals. Gift settings now use the quote’s store scope, matching the settings available in Admin.

**Verification after the fix.** With wrapping disabled for the default store view, the first Hyvä cart reload and a direct totals request both returned $59 with no wrapping line. The gift form was hidden. Checkout showed $64 ($59 item plus $5 shipping), with no wrapping fee. Restoring the setting brought back the form and the existing cart’s original $10 fee.

**Final regression.** Two backpacks with different gift selections remained separate, preserved both messages, and totaled $128 with one $10 wrapping fee. The watch-and-backpack cart still showed $20 wrapping and a $124 total, and checkout showed $134 with shipping. Test order `000000007` saved the correct message, wrap flag, and $74 grand total.

## Part 3 — Slow category pages

Screened all 36 active category URLs. Twenty-four took at least two seconds and missed full-page cache on all three repeats. The full timings and request-level profiling are in [speed-test.md](speed-test.md).

*   **Product loading and simulation.** On Women’s Tops, each request loads 50 panel products and reloads 734 products or variants inside the calculator. The three-request median was 5.03 s for the calculator reloads and 7.09 s for the emissions simulations. Men’s Tees followed the same pattern with 12 rated products and 180 calculator reloads. The Men landing page ran neither operation.
*   **Full-page cache.** Temporarily enabling caching for the panel turned repeat requests into cache hits without changing the rating HTML. Women’s Tops still took 13.60 s on the first request, then about 0.055 s on each repeat. The experiment shows why the calculation and product-loading costs must be addressed for first visits as well.
*   **Fixes.** Load rating attributes with the category collection and read each configurable product’s eligible children from its linked collection, removing individual repository reloads. Run the original emissions simulation only when its penalty could change the grade. Cache that penalty decision by emissions input and SKU. Allow the category page to use full-page cache and tag it with its category and rated products. Magento invalidates a configurable parent’s product tag when a child is saved.
*   **Failed attempt.** The first batch-loading implementation iterated the category collection directly. The rendered HTML comparison failed on 24 pages. Comparing the panel rows independently of their order showed that the same products, materials, and grades were present, but the collection iteration used a different sequence from the original product-ID query. I kept the original ID sequence and used it to look up the batch-loaded products. On retest, the panel HTML matched byte for byte across all 36 active category pages.
*   **Performance after the fix.** The first request was faster on all 24 previously slow routes, and both repeat requests hit full-page cache on every route. Women’s Tops fell from 11.34 s to 1.25 s on the first request and roughly 0.10 s on repeat visits. Men’s Tops fell from 10.10 s to 4.07 s on the first optimized sweep and roughly 0.08 s on repeat visits. With confidence decisions already cached, three full-page rebuilds on Men’s Tops took 0.77–0.85 s. Four first requests in the optimized sweep still exceeded the two-second screening threshold.
*   **Cache invalidation.** Saved a temporary weight change on a Radiant Tee variant. The cached Women’s Tees page rebuilt and the parent rating changed from A to E. Restoring the original weight invalidated the page again and restored grade A and the original panel HTML.

## Part 4 — Frequently Bought Together

*   **Button follow-up.** The original button let shoppers add only the main product with no related selection. The button is now disabled and dimmed until at least one related item is selected. Chromium confirmed that unchecking the last item disables the button again and that a valid selection updates the mini-cart without navigation.

*   **Implementation.** Added `Mindzer_FrequentlyBoughtTogether` under `FrequentlyBoughtTogether/`. Its Hyvä product layout uses Magento’s Related Products collection and shows at most three catalog-visible, salable related items that Magento can add without further configuration. Products requiring their own configuration remain accessible from the standard related-products area. The main product can be configurable and retains its selections.
*   **Pricing and cart.** The block shows a combined product price from Magento’s display prices. Checkboxes update it immediately, and it responds to the main product’s quantity and price events. The button submits the existing product form and the selected related IDs in one AJAX POST to Magento’s native Add to Cart action. The request preserves gift options, and the cart endpoint still calculates the authoritative quote totals.
*   **Hyvä compared with Luma.** The storefront block uses Hyvä’s Alpine.js and Tailwind conventions rather than Luma’s Knockout observables and RequireJS components. After the AJAX POST, it dispatches `reload-customer-section-data`; the existing mini-cart receives the updated private content through `private-content-loaded`. Luma fallback remains configured for checkout. [Hyvä section data](https://docs.hyva.io/hyva-themes/writing-code/working-with-sectiondata.html) · [Hyvä product price events](https://docs.hyva.io/hyva-themes/writing-code/hyva-javascript-events.html)
*   **Failed test setup.** The first fixture, Quest Lumaflex, had only two eligible related choices and could not exercise the three-selection case. Pursuit Lumaflex exposed three. The first configurable regression also matched a related item by its exact displayed name. Magento’s mini-cart included trailing whitespace in the name, so the retest compared the catalog ID and quantity.
*   **Browser verification.** On Pursuit Lumaflex, fresh Chromium carts with zero, one, and three selections showed totals of **$16.00**, **$23.00**, and **$40.00**. Toggling an item off lowered the total immediately. Each scenario made one AJAX add-to-cart request, kept the product page loaded, and refreshed the mini-cart with exactly the expected items. A gift message and wrap choice still appeared on the main item in the cart.
*   **Configurable verification.** Temporarily added one simple related item to Radiant Tee. Verified that missing size and color prevented submission, selecting both options and quantity two updated the live total to **$51.00**, and the mini-cart contained two configured tees and one related item. Removed the temporary catalog link after the test.

## Part 5 — Supplier catalog on the product page

*   Build a Magento module that retrieves products from the supplier-hosted API and displays them on the storefront product page without importing them into Magento’s catalog.
*   Verify that every product returned by the API is displayed with its name and price.
*   Make the API address and key configurable in Magento Admin. Keep the supplied credentials local.
*   Describe how the module calls the API and handles the response. Record assumptions about the data, verification results, and any failed approaches or defects.

## Submission checks

*   The intended GitHub repository existed before implementation, and the starter commit was pushed first. Continue committing and pushing throughout the assessment. Obtain explicit approval before any assistant-run commit or push.
*   Before the deadline, verify that GitHub `main` contains the code for all completed parts, including the child theme source, and the final report at the repository root. The child theme currently lives in the ignored local Magento tree.
*   For each part, record completion status, actual time spent, what was done, what was tried and failed, and why it failed. Include the root cause and fix for every problem resolved. Keep unfinished work marked as pending or incomplete.
*   Use the candidate brief’s clarification contact if an assessment requirement needs clarification.
