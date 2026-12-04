# Part 3 category speed tests

Measured on 2026-12-04 (Bahrain time), at repository revision `86ff37f`. Magento Open Source 2.4.8-p5, PHP 8.4.28, developer mode, local Docker stack with full-page cache enabled.

Three sequential guest HTTPS requests per endpoint and condition. Full-page cache was cleared before request 1 for each endpoint. Requests 2 and 3 followed without a cache clear. TTFB is time to first byte. Total time is the full HTTP response time from curl, including transfer. The measurements cover category HTML responses.

## Baseline with EcoRating enabled

| Endpoint | Request | HTTP | Magento cache | Ratings shown | TTFB (s) | Total (s) |
| --- | --- | --- | --- | --- | --- | --- |
| `/women.html` | 1 | 200 | MISS | 0 | 0.311708 | 0.355121 |
| `/women.html` | 2 | 200 | MISS | 0 | 0.175275 | 0.209025 |
| `/women.html` | 3 | 200 | MISS | 0 | 0.187328 | 0.221727 |
| `/women/tops-women.html` | 1 | 200 | MISS | 50 | 12.096605 | 13.152544 |
| `/women/tops-women.html` | 2 | 200 | MISS | 50 | 11.346575 | 11.382516 |
| `/women/tops-women.html` | 3 | 200 | MISS | 50 | 11.436577 | 11.470068 |
| `/women/tops-women/tees-women.html` | 1 | 200 | MISS | 12 | 2.954742 | 2.956657 |
| `/women/tops-women/tees-women.html` | 2 | 200 | MISS | 12 | 2.775541 | 2.776431 |
| `/women/tops-women/tees-women.html` | 3 | 200 | MISS | 12 | 2.649161 | 2.650734 |

## Diagnostic comparison with EcoRating disabled

| Endpoint | Request | HTTP | Magento cache | Ratings shown | TTFB (s) | Total (s) |
| --- | --- | --- | --- | --- | --- | --- |
| `/women.html` | 1 | 200 | MISS | 0 | 0.670444 | 0.671851 |
| `/women.html` | 2 | 200 | HIT | 0 | 0.209470 | 0.210024 |
| `/women.html` | 3 | 200 | HIT | 0 | 0.049687 | 0.050143 |
| `/women/tops-women.html` | 1 | 200 | MISS | 0 | 1.050161 | 1.051225 |
| `/women/tops-women.html` | 2 | 200 | HIT | 0 | 0.062856 | 0.063397 |
| `/women/tops-women.html` | 3 | 200 | HIT | 0 | 0.053487 | 0.054760 |
| `/women/tops-women/tees-women.html` | 1 | 200 | MISS | 0 | 0.510414 | 0.511862 |
| `/women/tops-women/tees-women.html` | 2 | 200 | HIT | 0 | 0.048724 | 0.049208 |
| `/women/tops-women/tees-women.html` | 3 | 200 | HIT | 0 | 0.045057 | 0.045620 |

## First requests and repeat visits

| Endpoint | Enabled first (s) | Disabled first (s) | Enabled repeat median (s) | Disabled repeat median (s) |
| --- | --- | --- | --- | --- |
| `/women.html` | 0.355121 | 0.671851 | 0.215376 | 0.130083 |
| `/women/tops-women.html` | 13.152544 | 1.051225 | 11.426292 | 0.059078 |
| `/women/tops-women/tees-women.html` | 2.956657 | 0.511862 | 2.713583 | 0.047414 |

## Emissions calculation in isolation

Three consecutive calls to `EmissionCalculator::calculate(5.0, "benchmark-a")` in the PHP container. Each call runs the 250,000-sample simulation.

| Run | Duration (s) | Confidence |
| --- | --- | --- |
| 1 | 0.108486360 | 0.932486106499 |
| 2 | 0.105557558 | 0.932486106499 |
| 3 | 0.105411037 | 0.932486106499 |

## Findings

*   Every category request missed full-page cache with EcoRating enabled. With it disabled, requests 2 and 3 hit cache on every endpoint. This matches the category block’s `cacheable="false"` configuration. [Category layout](EcoRating/view/frontend/layout/catalog_category_view.xml)
*   The simulation alone took about 0.106 s per call. At that rate, 50 rated products imply roughly 5.3 s of simulation work, before product loading and page rendering. The benchmark did not measure those costs separately. [Emission calculator](EcoRating/Model/EmissionCalculator.php)
*   The module-disabled results isolate the effect of removing EcoRating and its panel. The after-fix benchmark will repeat these requests with the panel enabled.
*   EcoRating was re-enabled after the diagnostic run. Magento confirmed its enabled status.

## Full category sweep with EcoRating enabled

Screened all 36 active canonical category URLs in the default storefront. 12 passed screening and are omitted. Two inactive URLs returned the expected HTTP 404 and are excluded. All requests were sequential after clearing Magento full-page cache once. Each active URL taking at least 2.0 s or returning an unexpected status was requested three more times without clearing cache. All times are total HTTP response duration.

| Endpoint | Initial (s) | Repeat 1 (s) | Repeat 2 (s) | Repeat 3 (s) | Repeat median (s) | HTTP statuses | Cache results | Ratings shown |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `/collections/eco-friendly.html` | 5.506385 | 4.093453 | 3.661495 | 3.717946 | 3.717946 | 200 | MISS | 18 |
| `/collections/erin-recommends.html` | 4.571286 | 4.207630 | 4.151166 | 4.231231 | 4.207630 | 200 | MISS | 21 |
| `/collections/performance-fabrics.html` | 5.033441 | 4.683969 | 4.677856 | 4.623442 | 4.677856 | 200 | MISS | 23 |
| `/collections/yoga-new.html` | 6.045664 | 5.931358 | 5.970335 | 5.832871 | 5.931358 | 200 | MISS | 32 |
| `/gear.html` | 4.377424 | 4.254042 | 4.362374 | 4.439554 | 4.362374 | 200 | MISS | 34 |
| `/men/bottoms-men.html` | 5.028237 | 4.797831 | 4.767047 | 4.686879 | 4.767047 | 200 | MISS | 24 |
| `/men/bottoms-men/pants-men.html` | 2.722280 | 2.474544 | 2.573570 | 2.500253 | 2.500253 | 200 | MISS | 12 |
| `/men/bottoms-men/shorts-men.html` | 2.742856 | 2.485238 | 2.527492 | 2.435859 | 2.485238 | 200 | MISS | 12 |
| `/men/tops-men.html` | 10.095719 | 9.613147 | 9.600171 | 9.556604 | 9.600171 | 200 | MISS | 48 |
| `/men/tops-men/hoodies-and-sweatshirts-men.html` | 2.974931 | 2.859749 | 2.855023 | 2.849210 | 2.855023 | 200 | MISS | 13 |
| `/men/tops-men/jackets-men.html` | 2.603927 | 2.481895 | 2.377585 | 2.557657 | 2.481895 | 200 | MISS | 11 |
| `/men/tops-men/tanks-men.html` | 2.310536 | 2.278266 | 2.100407 | 2.113786 | 2.113786 | 200 | MISS | 12 |
| `/men/tops-men/tees-men.html` | 2.871491 | 2.597340 | 2.664936 | 2.581958 | 2.597340 | 200 | MISS | 12 |
| `/promotions/pants-all.html` | 4.548116 | 4.614939 | 4.517077 | 4.547004 | 4.547004 | 200 | MISS | 25 |
| `/promotions/tees-all.html` | 2.678909 | 2.722899 | 2.595592 | 2.770607 | 2.722899 | 200 | MISS | 12 |
| `/promotions/women-sale.html` | 3.147971 | 3.121461 | 2.989875 | 3.140731 | 3.121461 | 200 | MISS | 14 |
| `/women/bottoms-women.html` | 4.522635 | 4.413140 | 4.387820 | 4.423927 | 4.413140 | 200 | MISS | 25 |
| `/women/bottoms-women/pants-women.html` | 2.286169 | 2.191643 | 2.173478 | 2.305395 | 2.191643 | 200 | MISS | 13 |
| `/women/bottoms-women/shorts-women.html` | 2.374930 | 2.398763 | 2.414327 | 2.457849 | 2.414327 | 200 | MISS | 12 |
| `/women/tops-women.html` | 11.335732 | 11.147272 | 12.119557 | 12.290576 | 12.119557 | 200 | MISS | 50 |
| `/women/tops-women/hoodies-and-sweatshirts-women.html` | 3.026241 | 2.848625 | 2.604678 | 2.629476 | 2.629476 | 200 | MISS | 12 |
| `/women/tops-women/jackets-women.html` | 2.758715 | 2.672416 | 2.611575 | 2.717196 | 2.672416 | 200 | MISS | 12 |
| `/women/tops-women/tanks-women.html` | 3.128981 | 3.121514 | 3.146912 | 3.060795 | 3.121514 | 200 | MISS | 14 |
| `/women/tops-women/tees-women.html` | 2.700954 | 2.594045 | 2.739354 | 2.724593 | 2.724593 | 200 | MISS | 12 |

All 36 active routes returned HTTP 200.

## Request profiling with the original EcoRating behavior

Timed the deployed panel and calculator with temporary PHP `hrtime()` measurements. Each URL was requested three times. The panel timer covers ID lookup, product loads, variant lookup and loads, emissions simulation, and rating and material processing. Category total is the curl response duration, while component times are measured in PHP. The profiled PHP files were restored afterward.

| Endpoint | Run | Page total (s) | Panel (s) | Product ID query (ms) | Panel product loads (s) | Variant lookup (ms) | Calculator product reloads | Calculator product reloads (s) | Simulation (s) |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| `/women/tops-women.html` | 1 | 16.550 | 15.483 | 0.95 | 0.845 | 42.60 | 734 | 5.816 | 7.665 |
| `/women/tops-women.html` | 2 | 14.558 | 13.805 | 1.03 | 0.722 | 38.74 | 734 | 5.028 | 7.092 |
| `/women/tops-women.html` | 3 | 14.983 | 13.424 | 1.13 | 0.678 | 38.74 | 734 | 4.915 | 6.904 |
| `/men/tops-men/tees-men.html` | 1 | 4.182 | 3.550 | 0.81 | 0.198 | 10.08 | 180 | 1.362 | 1.714 |
| `/men/tops-men/tees-men.html` | 2 | 4.782 | 4.449 | 1.43 | 0.226 | 10.89 | 180 | 1.706 | 2.164 |
| `/men/tops-men/tees-men.html` | 3 | 4.119 | 3.677 | 1.12 | 0.201 | 10.86 | 180 | 1.380 | 1.822 |
| `/men.html` | 1 | 0.243 | 0.003 | 0.84 | 0.000 | 0.00 | 0 | 0.000 | 0.000 |
| `/men.html` | 2 | 0.204 | 0.002 | 0.71 | 0.000 | 0.00 | 0 | 0.000 | 0.000 |
| `/men.html` | 3 | 0.181 | 0.003 | 0.56 | 0.000 | 0.00 | 0 | 0.000 | 0.000 |

### Cache-only experiment

Restored the original PHP and temporarily changed the deployed category block from `cacheable="false"` to `cacheable="true"`. Cleared full-page cache before the first request for each URL. The ratings panel HTML matched the original for all samples, including the two cache hits on each rated page. The original layout was restored afterward.

| Endpoint | Run 1 (s) | Run 2 (s) | Run 3 (s) | Cache results | Ratings shown |
| --- | ---: | ---: | ---: | --- | ---: |
| `/women/tops-women.html` | 13.598516 | 0.056164 | 0.054975 | MISS, HIT, HIT | 50 |
| `/men/tops-men/tees-men.html` | 3.770337 | 0.057356 | 0.053565 | MISS, HIT, HIT | 12 |
| `/men.html` | 0.228919 | 0.053320 | 0.049742 | MISS, HIT, HIT | 0 |

Women’s Tops showed 50 ratings and made 50 product repository loads in the panel plus 734 reloads in the calculator per request. Median simulation time was 7.092 s. Median calculator reload time was 5.028 s. Men’s Tees showed 12 ratings and made 12 panel loads plus 180 calculator reloads per request. The Men landing page ran neither the simulation nor the product loads. The cache-only experiment made repeat visits fast, while the first requests on both rated pages remained slow.

## After the EcoRating fixes

The rating panel stayed enabled. The HTTP test requested each previously slow URL three times. Request 1 missed full-page cache, and requests 2 and 3 hit it. The original sweep cleared full-page cache before the run, as did this run. Each sweep used distinct category URLs and the same local sample catalog. The optimized confidence cache started empty and could be populated by products shared across categories during the sweep.

| Endpoint | Before first (s) | Before repeat median (s) | After 1 (s) | After 2 (s) | After 3 (s) |
| --- | ---: | ---: | ---: | ---: | ---: |
| `/collections/eco-friendly.html` | 5.506385 | 3.717946 | 2.073985 | 0.077466 | 0.079422 |
| `/collections/erin-recommends.html` | 4.571286 | 4.207630 | 2.535476 | 0.081677 | 0.078625 |
| `/collections/performance-fabrics.html` | 5.033441 | 4.677856 | 2.034440 | 0.086889 | 0.080721 |
| `/collections/yoga-new.html` | 6.045664 | 5.931358 | 1.458569 | 0.070343 | 0.070531 |
| `/gear.html` | 4.377424 | 4.362374 | 0.312696 | 0.080854 | 0.087075 |
| `/men/bottoms-men.html` | 5.028237 | 4.767047 | 1.584805 | 0.066797 | 0.066739 |
| `/men/bottoms-men/pants-men.html` | 2.722280 | 2.500253 | 0.698643 | 0.064585 | 0.089358 |
| `/men/bottoms-men/shorts-men.html` | 2.742856 | 2.485238 | 0.767789 | 0.081059 | 0.070134 |
| `/men/tops-men.html` | 10.095719 | 9.600171 | 4.071627 | 0.074321 | 0.078846 |
| `/men/tops-men/hoodies-and-sweatshirts-men.html` | 2.974931 | 2.855023 | 0.854512 | 0.084505 | 0.078152 |
| `/men/tops-men/jackets-men.html` | 2.603927 | 2.481895 | 0.845566 | 0.088249 | 0.081729 |
| `/men/tops-men/tanks-men.html` | 2.310536 | 2.113786 | 0.996605 | 0.149722 | 0.157624 |
| `/men/tops-men/tees-men.html` | 2.871491 | 2.597340 | 0.977942 | 0.081702 | 0.134377 |
| `/promotions/pants-all.html` | 4.548116 | 4.547004 | 0.988950 | 0.091422 | 0.094538 |
| `/promotions/tees-all.html` | 2.678909 | 2.722899 | 0.656301 | 0.094458 | 0.089739 |
| `/promotions/women-sale.html` | 3.147971 | 3.121461 | 1.066171 | 0.086532 | 0.095231 |
| `/women/bottoms-women.html` | 4.522635 | 4.413140 | 1.012348 | 0.072880 | 0.085881 |
| `/women/bottoms-women/pants-women.html` | 2.286169 | 2.191643 | 0.519621 | 0.082737 | 0.075672 |
| `/women/bottoms-women/shorts-women.html` | 2.374930 | 2.414327 | 0.603441 | 0.068811 | 0.075519 |
| `/women/tops-women.html` | 11.335732 | 12.119557 | 1.244545 | 0.104833 | 0.098069 |
| `/women/tops-women/hoodies-and-sweatshirts-women.html` | 3.026241 | 2.629476 | 0.958901 | 0.109637 | 0.099568 |
| `/women/tops-women/jackets-women.html` | 2.758715 | 2.672416 | 0.954539 | 0.083411 | 0.067975 |
| `/women/tops-women/tanks-women.html` | 3.128981 | 3.121514 | 0.578692 | 0.069174 | 0.075810 |
| `/women/tops-women/tees-women.html` | 2.700954 | 2.724593 | 0.459481 | 0.069675 | 0.072531 |

All 36 active category URLs returned HTTP 200, with byte-for-byte identical ratings panel HTML wherever the panel appeared. Categories without the panel still had no panel. The first implementation kept the same products, materials, and grades, but changed the item order on 24 categories. Keeping the original product-ID sequence while loading attributes in collections restored the original output.

4 first requests in the optimized sweep still took at least 2 s: `/collections/eco-friendly.html` (2.074 s), `/collections/erin-recommends.html` (2.535 s), `/collections/performance-fabrics.html` (2.034 s), `/men/tops-men.html` (4.072 s).

### Rebuilding a page with cached confidence decisions

Cleared full-page cache before each of these nine requests after the optimized sweep. All nine were full-page cache misses. The confidence decision cache stayed warm.

| Endpoint | Rebuild 1 (s) | Rebuild 2 (s) | Rebuild 3 (s) |
| --- | ---: | ---: | ---: |
| `/men/tops-men.html` | 0.848685 | 0.774224 | 0.793627 |
| `/women/tops-women.html` | 0.821486 | 1.150355 | 0.903804 |
| `/men/tops-men/tees-men.html` | 0.478006 | 0.561837 | 0.469066 |

### Rating and cache invalidation verification

*   Verified that the simulation is skipped when both grades agree, the original confidence penalty still applies when appropriate, both confidence decisions are cached, and an emissions input change produces a new decision.
*   Warmed Women’s Tees, then saved a temporary weight change on a Radiant Tee variant through Magento’s product repository. The next category request was a cache miss and the grade changed from A to E. The next request hit cache. After restoring the original weight through the same save path, the page missed cache again and returned the original grade and panel HTML.
