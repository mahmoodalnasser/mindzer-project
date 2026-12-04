# Assessment notes

The candidate brief gives one week for the assessment. Parts 1–3 are required and Parts 4–5 are advanced. AI assistance is allowed, and I am responsible for reviewing and understanding every line I submit.

| Part | Current status | Actual time spent |
| --- | --- | --- |
| 1\. Project setup | Complete locally. Submission packaging is pending. | To record |
| 2\. Gift Message Plus | In progress. Cart crash fixed and product form issue reproduced. | To record |
| 3\. Category performance | Preliminary timings captured. Profiling and fixes are pending. | To record |
| 4\. Frequently Bought Together | Advanced. Implementation pending. | To record if attempted |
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

## Part 2 — Gift Message Plus in progress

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
*   **Local evidence.** `references/image.png` shows the working shipping form. `references/image2.png` shows the earlier cart exception. Git ignores the screenshots.

### Product gift form — reproduced, investigation pending

*   **Reproduction.** Open Radiant Tee at `/radiant-tee.html` under the active Mindzer child theme. The product page returned **HTTP 200**, but the **Make it a gift** section, gift message field, and wrap checkbox were absent. The HTML check found no `mindzer-gift-form`, `mindzer_gift_message`, or `mindzer_gift_wrap` markers.
*   **Next check.** The starter layout in `GiftMessagePlus/view/frontend/layout/catalog_product_view.xml` targets `product.info.gift.options`. Inspect the active Hyvä product layout to see whether that container exists and where to attach the gift block so its fields submit with the add-to-cart form.
*   **Remaining verification.** Retest the cart in the browser. After the gift form renders, submit a message and wrapping choice, check the cart summary and wrapping fee, place a test order through the fallback checkout, and verify the saved gift details on the order in Admin. Continue investigating defects beyond the two reported symptoms. For each issue, record the symptom, how I found the cause, the root cause, the fix, and the verification result.

## Part 3 — Slow category pages

The Part 1 smoke test captured initial timings and category URLs. The starting code disables page caching on the category layout, reloads products individually, and runs a 250,000-sample emission calculation for each rated product. These are candidates for profiling. Their individual impact is still unmeasured.

Before changing the code, record the evidence that identifies each bottleneck and collect repeated baseline timings. After the fix, use the same URLs, catalog data, request method, and comparable cache conditions. Report the measured before and after load times, the causes supported by the evidence, what changed, and any approaches that failed and why.

## Part 4 — Frequently Bought Together

*   Add a block to the product page showing up to three products from the main product’s Related Products list.
*   Update the combined price immediately as related items are selected or deselected.
*   Use one button to add the main product and all selected related products to the cart.
*   Verify that the mini-cart updates without a page reload.
*   Explain how Hyvä differs from Magento’s default Luma theme and how those differences shaped the implementation. Record what was implemented, how it was verified, and any failed attempts or defects.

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