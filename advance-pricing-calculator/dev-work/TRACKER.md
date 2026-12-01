# TRACKER: Measurement Price & Cost Calculator for WooCommerce (advance-pricing-calculator) v1.1.1

Created: 2026-11-27 · Scope asked by user: **features + competitor comparison MD only. No implementation yet.**

## 0. Handoff (read first, any agent)

1. **Paths**
   - Plugin: `/opt/lampp/htdocs/Tech4/wp-content/plugins/advance-pricing-calculator/`
   - Work folder (never shipped): `/opt/lampp/htdocs/Tech4/wp-content/plugin-work/advance-pricing-calculator/`
   - Competitor code (untrusted, read only, never install/run): `.../plugin-work/advance-pricing-calculator/competitors/`
     - `pricewise-calculator-pro/` (PriceWise free v2.0.7, wp.org)
     - `flexible-quantity-measurement-price-calculator-for-woocommerce/` (WP Desk free v2.4.2, 2,000+ installs)
     - `product-price-by-formula-for-woocommerce/` (free v2.5.6)
   - Site: `http://localhost/Tech4` (confirm with `php wp.php eval '{"php":"echo home_url();"}'`). Login: project memory, ask once if missing.
2. **Plugin facts:** main file `advance-pricing-calculator.php`, text domain `advance-pricing-calculator`, author Extendons, product type `price_calculator` ("Measurement"), meta prefix `_ext_` / `_pc_` / `pcv_`. **No global settings page** — every setting is product meta.
3. **Harness:** copy `~/.claude/skills/wp-plugin-perfect/harness/{lib.js,wp.php}` to `scripts/`. Headed Chrome `/usr/bin/google-chrome` only.
4. **Backup before any code change:** `tar czf backup/plugin-1.1.1-<date>.tgz -C wp-content/plugins advance-pricing-calculator` + dump of all products' `_ext_%`/`_pc_%` meta.
5. **Order:** BUG-01 first (security), then Phase A foundation (FEAT-01 + FEAT-02), then the rest in §4 order. One item at a time, verify on every surface in §3, mark `[x]` with evidence.
6. **Rules:** headed browser only · evidence for every PASS · restore settings after tests · fix everywhere the component renders · **existing products must keep working exactly as today with zero re-setup** · restrained WP-admin UI (4px radius, no flashy pills) · no md/test/"Claude" in plugin folder · full rules: `~/.claude/skills/wp-plugin-perfect/references/rules.md`.

> Status of this file: **Phase 1 (code) + Phase 3 (competitors) done. Phase 2 live baseline started 2026-12-01** on a throwaway WooCommerce store in the cloud agent (WooCommerce 11.3.1, Storefront, plugin 1.1.1). This was **not** `localhost/Tech4`. The local XAMPP copy was not edited. Shop/product/cart were exercised in Chrome. Admin menus were only opened, not feature-tested. Variable products, block checkout, and the 30 feature items are still open.

## 1. Summary

| Type | Critical | High | Medium | Low | Total | Done |
|---|---|---|---|---|---|---|
| BUG | 1 | 0 | 0 | 0 | 1 | 0 |
| FEAT (user asked) | 0 | 5 | 0 | 0 | 5 | 0 |
| FEAT (from Extendons Shopify app images) | 0 | 2 | 3 | 0 | 5 | 0 |
| UI spec (§7, from images) | 0 | 4 | 6 | 0 | 10 | 0 |
| GAP (competitors have, we lack) | 0 | 2 | 5 | 2 | 9 | 0 |
| **Total** | 1 | 13 | 14 | 2 | **30** | 0 |

Status legend: `[ ]` open · `[~]` in progress · `[x]` done (verified) · `[-]` not reproduced · `[!]` blocked · `New` = found during work.

### Key architecture decision (needed before most features)
Today each product stores its calculator in ~150 product-meta keys, tied to 9 hard-coded measurement types (templates in `templates/singletemplates/*.php`). Global rules, templates, AI builder, formula builder and import/export all need a **reusable "Calculator" object** that is not tied to one product.
Plan (same as PriceWise, Addify): add a `Calculators` admin list (CPT `apc_calculator`, JSON config) + an **assignment layer** (product → category → global, with priority). **Product-level meta set today always wins**, so existing stores see no change. This is FEAT-01 + FEAT-02 and blocks FEAT-03/04/05/07/09.

## 2. Settings wiring map (current, product level only)

| Section (product edit → Measurement tab) | Setting | Meta key(s) | Saved in | Read in | Surfaces | Live |
|---|---|---|---|---|---|---|
| Product type | Measurement product type | product type `price_calculator` | `extendons-price-calculator-admin.php:58-73` | front + `Include/pc-product-type.php` | product page, cart | not tested |
| Measurement | Measurement type (weight/length/incremental length/area/area L×W/volume/volume L×W×H/box tiles/room walls) | `_pc_measurement_type` | `admin.php:299` `save_measurement_option_field` | `front.php:164`, templates | product page, cart, order | not tested |
| Per type | Label, unit, output unit, "price per unit" toggle, input type, fractions | `_ext_<type>_label(_meta)`, `_ext_<type>_unit(_meta)`, `_ext_<type>_price_meta`, `_ext_<type>_input_type`, `_ext_<type>_fractional_values(_input)`, `_ext_limited_fraction_values_<type>` | `admin.php:299-900` | `templates/singletemplates/<type>.php`, `Scripts/front-end.js` | product page | not tested |
| Box tiles | Area per box, price per sq ft | `_ext_boxtiles_totalarea_covered`, `_ext_boxtiles_persqft` | `admin.php` | `front.php:173-181` | product page, cart | not tested |
| Pricing table | Ranges (start, end, regular/sale per unit) | `_pc_product_price_ranges` | AJAX `pc_save_delete_price_row` `advance-pricing-calculator.php:650` | `front.php:191`, tab `front.php:737-840` | product page tab, cart price | not tested |
| Pricing table | Fallback price (outside ranges) | `_pc_minimum_price` | admin | `front.php:192,262` | cart price | not tested |
| Min/Max | Min/max quantity & value | see `templates/min-max-values.php` | admin | validation `front.php:1418,1571` | add to cart, cart update | not tested |
| Stock | Stock in sold unit (decimal) | WC stock + custom | `admin.php:35` | `front.php:1863,2014,2116` | checkout, order status | not tested |
| Variable | Measurement on variable products (single/double/triple), min/max per variation, range price replaces variation price | `pcv_*` | `Include/extendons-price-calculator-variable-callback.php:27-75` | `Include/extendons-price-calculator-variable.php` | product page, cart | not tested |

Global settings: **none** (no options in `wp_options`). Shortcode: `[pricing_calculator]` (`front.php:15`).

## 3. Surface matrix

| Surface | How to reach | Variants |
|---|---|---|
| Measurement product page | product with type Measurement, each of 9 types | 1440/768/375 · Storefront + block theme (Twenty Twenty-Five) · guest/customer |
| Variable product page | variable + measurement tab (single/double/triple) | change variation, ranges replace price on/off |
| Shortcode | `[pricing_calculator]` on Elementor/plain page | same |
| Pricing table tab | product tabs | with/without sale price |
| Classic cart + checkout | `[woocommerce_cart]` | edit qty, remove, (new) edit item |
| Block cart + checkout | Cart/Checkout blocks | same |
| Mini cart / side cart | header mini cart | — |
| Order: thank-you, My Account, admin order, emails | after test order | measurements shown, stock reduced in unit |
| Shop / category loop | shop page | price HTML, sale flash hidden |
| Admin product edit | Measurement tab | every type, fractions, ranges add/delete |
| (new) Calculators list / editor / templates / AI / quotes / settings | new admin menu | after FEAT items |

## 4. Items

### [ ] BUG-01 · Critical · Cart price comes from the browser for 5 measurement types and variable products
- **Surfaces:** add to cart, classic + block cart, checkout, order total.
- **Steps (to confirm live):** 1. Area/length/weight/volume/incremental-length product. 2. In DevTools set hidden input `#set_price` (`name="get_price"`) to `0.01`. 3. Add to cart. 4. Same on a variable product with `new_variation_price`.
- **Expected:** server recalculates price from the measurement + ranges; browser value ignored.
- **Actual (code reading, NOT yet live-verified):** `front.php:186` takes `$cart_items['get_price']` (posted value, `front.php:347-365`) and `front.php:263` does `set_price($product_quantity_required)` with it. Variable: `Include/extendons-price-calculator-variable.php:83-84,181,256` uses posted `new_variation_price`. Zero-price block from v1.1.0 stops `0` but not `0.01`.
- **Root cause:** for these types the "quantity" field holds the client-calculated price.
- **Fix plan:** recompute server-side from posted measurements (`pc_quantity_needed`, L/W/H) × unit price / matching range, same maths as `Scripts/front-end.js`; keep stored `get_price` only for display compare. Apply to simple + variable + shortcode paths.
- **Competitor reference:** PriceWise recalculates on server at add to cart (`competitors/pricewise-calculator-pro/pricewise-calculator-pro/includes/class-pwcp-formula-engine.php:205 compute_total`, used from `class-pwcp-woocommerce-integration.php:83-84`); README "a customer cannot edit it in the browser dev tools".
- **Existing clients:** same prices for honest orders; existing cart sessions recalculated on load.
- **Acceptance:** tamper test on all 9 types + variable single/double/triple → cart shows correct price · normal add-to-cart price equals product page price on every type · ranges + sale + fallback · classic + block cart · console/debug.log clean.

---
### Phase A: foundation (blocks most features)

### [ ] FEAT-01 · High · Custom formula calculator builder (fields + formula + test)
- **Why:** needed for templates, AI builder, global rules. Extendons Shopify app image 2 ("( Width * Height * Material ) + SetupFee", "Formula checked: Test 3 × 2 × $80 + $15 = $495"). PriceWise free core feature.
- **Spec:**
  - New admin menu **Measurement Calculator → Calculators** (list, add, edit, duplicate, delete). CPT `apc_calculator`, config JSON in post meta.
  - Field types phase 1: number (with unit, min, max, step, default), dropdown (each option = value or price add), checkbox (price add), slider (min/max), hidden constant (e.g. SetupFee). Later: radio, image swatch (GAP-04).
  - Formula: field names + `+ - * / ( )`, `round ceil floor min max abs if`. **Safe tokenizer/parser, no `eval()`** (copy approach of `pricewise.../includes/class-pwcp-formula-engine.php:547-800`).
  - "Test formula" box in editor: enter sample values → shows result line like Shopify app.
  - Same engine in PHP (cart, authoritative) and JS (live price).
  - Existing 9 measurement types stay as they are (no migration forced).
- **Competitor reference:** PriceWise free (formula + functions, `class-pwcp-formula-engine.php:46,476 validate`); Product Price by Formula (`[math_ceil]` etc., readme); Extendons Shopify app (image 2). Addify / SkyVerge: no formula.
- **Acceptance:** create calc, attach to product, live price = cart price = order price · invalid formula blocked with message · division by zero handled · i18n decimal separator · 375/768/1440.

### [ ] FEAT-02 · High · Global rules: apply one calculator to categories or whole store
- **Why:** user list ("Source: Addify"). Saves editing each product.
- **Spec:**
  - In calculator editor: **Apply to** = Selected products / Categories (multi) / All products; exclude products; priority number.
  - Resolution order: product's own Measurement tab config (today's data) → product assignment → category → global. Highest priority wins in same level.
  - Works for simple products (turn them into calculator products at render) and variable products (per variation base price as `{price}` variable).
  - Admin product list column / notice "Calculator from rule: X".
  - Bounded queries (no loop over all products; resolve per product at render, cache in transient keyed by term).
- **Competitor reference:** Addify global rules by product/category (WooCommerce > Price Calculator; woocommerce.com listing); PriceWise assignment `global` free, product/category Pro (`includes/class-pwcp-premium-helper.php:45-48`, `class-pwcp-woocommerce-integration.php:521-610` priority system).
- **Existing clients:** no rule = nothing changes. Product with own Measurement config never overridden.
- **Acceptance:** rule on category → all products in it show calc (shop, single, shortcode) · product in 2 categories → priority respected · excluded product unaffected · 5k products performance check · cart/order correct.

---
### Phase B: the user's 5 features

### [ ] FEAT-03 · High · Edit from cart
- **Why:** user list ("Source: PriceWise"). Customer fixes a wrong measurement without starting over.
- **Spec:** "Edit" link under item meta in classic cart, block cart (via Store API `item_data` link / `woocommerce_store_api` extension), mini cart. Opens product page with `?apc_edit=<cart_item_key>`; fields pre-filled from cart item data; button text "Update cart"; on submit replace that cart item (same key position), recalc price server-side (BUG-01). Works for all 9 legacy types + variable + new formula calcs. Setting: enable/disable (default **on**? → question Q3).
- **Competitor reference:** PriceWise Pro "edit a configured item from the cart with their answers already filled in" (woocommerce.com/products/pricewise-calculator-pro). Addify / SkyVerge / Apippa: not stated.
- **Acceptance:** edit each type → old item replaced, not duplicated · qty kept · fractions and units pre-filled · block + classic cart · guest + logged in · coupon still applies · console clean.

### [ ] FEAT-04 · High · Ready-made templates (business presets)
- **Why:** user list ("Source: PriceWise") + Shopify app image 3 ("200+ Prebuilt Formulas", category filter: Construction, Textiles, Food & Beverage, Home Decor, Signage, Metal).
- **Spec:** "Add calculator → Start from template" screen: category chips + search + cards (name, formula line, measurement badge). Click = creates calculator with fields + formula pre-filled, all editable. Ship as JSON in plugin (`templates/library/*.json`), no remote calls. Start with ~30 solid templates (carpet, tiles by box, wallpaper rolls, fabric per metre, paint by wall area, meat by kg, signage W×H×material, concrete L×W×H, steel length+cut fee, glass, coffee per lb/kg, blinds W×drop×fabric, curtains, flooring with waste, topsoil, printing, framing, banners …), grow to 100+ later. Images: use neutral icons, not stock photos (size + licence).
- **Competitor reference:** PriceWise Pro 10 templates (flooring, curtains, topsoil, fabric, printing, apparel, cut to size, framing, banners, bulk printing) + free admin `admin/class-pwcp-calculator-form-templates.php`; WP Desk free "measurement setting templates" (readme); Apippa "templates for various industries"; Extendons Shopify 200+.
- **Depends on:** FEAT-01.
- **Acceptance:** each shipped template creates a calc that prices the documented example correctly (test value table in work folder) · filter + search · RTL/i18n strings.

### [ ] FEAT-05 · High · AI calculator builder
- **Why:** user list ("Source: Apippa", "Your Shopify app already has this" = EXO, image 2).
- **Spec:** "Build with AI" box: merchant types e.g. "Vinyl banners priced by the square metre, plus a $15 setup fee" → AI returns JSON (fields, units, formula, sample test) → plugin **validates with FEAT-01 parser + runs the test** → shows preview → merchant clicks "Create". Never auto-publishes. Settings: provider + API key (stored in options, masked, capability `manage_woocommerce`), or Extendons proxy (Q1). Rate limit, nonce, timeout, clear error if no key. Data sent = only the merchant's description (privacy note in UI + readme "External services" section, required by wp.org/Woo).
- **Optional:** guided setup checklist after create (FEAT-09).
- **Competitor reference:** Apippa "describe how you price in one sentence and the AI builds the calculator" (apps.shopify.com/custom-price-calculator, custompricecalculator.com); Extendons Shopify EXO. No WooCommerce competitor has it (PriceWise, Addify, SkyVerge, WP Desk: not stated) → differentiator.
- **Depends on:** FEAT-01.
- **Acceptance:** 10 sample prompts (from template list) produce valid calcs · bad AI output rejected with message, nothing saved · no key = button disabled with hint · key never printed in HTML.

### [ ] FEAT-06 · High · Quote option (request a quote / PDF quote)
- **Why:** user list ("Source: Addify"). Big jobs become a quote, not a lost sale.
- **Spec:**
  - Per calculator/product: "Quote mode" = Off / Show "Request a quote" next to Add to cart / Replace Add to cart above a threshold (total > X or measurement > Y).
  - Request form (name, email, phone, note) with the entered measurements + calculated price → saved as **Quote** entry (admin list: status New/Sent/Accepted), email to admin + customer.
  - "Download PDF quote" for customer (bundled light PDF lib, see Q2) with store logo, measurements, price, validity date.
  - Admin "Convert to order" (creates pending order with the line + measurements, payment link).
  - Compatible mode: if Addify "Request a Quote" plugin active, pass item to it instead.
- **Competitor reference:** Addify via its separate Request a Quote plugin (woocommerce.com listing); PriceWise Pro branded PDF quotes attached to order email. SkyVerge / WP Desk: none.
- **Acceptance:** threshold switch works both sides · email received (log) · PDF opens, correct numbers, RTL ok · guest + customer · spam protection (nonce + honeypot) · convert to order correct.

---
### Phase C: from Extendons Shopify app (images 1-3)

### [ ] FEAT-07 · High · Design templates + colour schemes for the calculator box
- **Why:** image 1 "19+ templates", "Six color schemes" (Minimal card, Dark mode, Split panel …). Today: one style, theme-dependent (`Styles/frontend.css`).
- **Spec:** setting per calculator (and global default): Layout = Theme default (current look, default for old stores) / Minimal card / Dark / Split panel; Colour scheme (6 presets + custom primary). CSS variables only, no inline JS styling. Must pass on Storefront, Astra, block theme.
- **Competitor reference:** PriceWise 3 layouts + 15 colour settings (free: `is_layout_available` all/inline, `class-pwcp-enhanced-color-picker.php`); Addify 3 pricing-table designs; SkyVerge reviews complain about theme styling (woocommerce.com reviews).
- **Acceptance:** each layout × scheme × 9 types at 375/768/1440 · no overflow · old products keep "Theme default".

### [ ] FEAT-08 · High · Bulk/tier price display layouts
- **Why:** image 1 "Tier ladder", "Purple stepped" (1-3/4-9/10+ with "You save $24"), "Checkbox table" (Regular vs Sale). We already have ranges (`_pc_product_price_ranges`) but show them only in a product tab (`front.php:737-840`).
- **Spec:** Pricing table display = Tab (current default) / Above add-to-cart: list, stepped buttons, table. Highlight active tier live as customer types; show "You save X".
- **Competitor reference:** Addify table position above cart or tab + 3 designs; SkyVerge pricing table shortcode; PriceWise Pro price tables/grid.
- **Acceptance:** active tier changes at boundaries (start/end inclusive) · sale prices strike-through · variable products.

### [ ] FEAT-09 · Medium · Guided setup checklist
- **Why:** image 2 step 3 ("Get your calculator live 6/6": create calc, measurement settings, discount tiers, input fields, publish, enable).
- **Spec:** dashboard card on Calculators screen + per calculator progress; links jump to the step. Dismissible.
- **Competitor reference:** PriceWise "guided setup" (woocommerce.com listing); Extendons Shopify.

### [ ] FEAT-10 · Medium · Slider input for measurements
- **Why:** image 1 "Dark mode / Fresh beef per kg" slider 0.5-5 kg.
- **Spec:** input type per field = Box / Slider / Box + slider, uses existing min/max/step.
- **Competitor reference:** PriceWise Pro slider field; Apippa (not stated); Extendons Shopify.

### [ ] FEAT-11 · Medium · Plus/minus stepper input (rolls, boxes)
- **Why:** image 1 "Wallpaper rolls − 6 +".
- **Spec:** input type Stepper for integer units (box tiles, rolls).
- **Competitor reference:** Extendons Shopify only.

---
### Gaps vs competitors

### [ ] GAP-01 · High · Waste % and round up to whole box / roll / sheet
- Customer area → +waste% → `ceil` to whole packs; show "You need 7 boxes (15.4 m² incl. 10% waste)". Today box tiles only (`front.php:173-181`), no waste.
- **Ref:** PriceWise Pro (waste %, round to boxes); Apippa (waste, round to full sheet); SkyVerge (overage estimate).

### [ ] GAP-02 · High · Minimum charge and setup fee
- `max(total, min_charge)` + fixed setup fee line. Today only "fallback price" outside ranges.
- **Ref:** PriceWise Pro minimum charge + setup fee; Apippa minimums + setup charges; image 2 "+$15 setup fee".

### [ ] GAP-03 · Medium · Option fields with price (dropdown / checkbox / radio / image swatch)
- e.g. "Underlay Standard (+$30)", "Material Vinyl ($80/m²)" (images 1, 2). Partly in FEAT-01; this item adds swatches + percentage price.
- **Ref:** PriceWise Pro 15 field types; Apippa swatches/file upload; Addify dropdown custom values.

### [ ] GAP-04 · Medium · Shipping weight from measurement
- Cart item weight = measured qty × weight per unit, so shipping rates are right. Today none (grep `set_weight` = 0 hits).
- **Ref:** SkyVerge "dynamic shipping weight per unit"; PriceWise Pro "shipping by real size and weight".

### [ ] GAP-05 · Medium · Import / export calculators (JSON)
- **Ref:** PriceWise free (`admin/class-pwcp-admin-import-export.php`).

### [ ] GAP-06 · Medium · Text & labels settings (Add to cart text, price label, messages)
- Today all strings hard-coded in templates. **Ref:** PriceWise free Settings > Text & Labels.

### [ ] GAP-07 · Medium · Show "from $X / m²" price on shop loop
- `pc_change_product_price_display_shop` exists but its filter is commented out (`front.php:36`). **Ref:** SkyVerge "price per unit in catalogue".

### [ ] GAP-08 · Low · WPML / Polylang + currency switcher compatibility
- No `wpml-config.xml`, no multi-currency hooks. **Ref:** Addify WPML; PriceWise WPML/Polylang/CURCY/FOX.

### [ ] GAP-09 · Low · Conditional show/hide fields
- **Ref:** PriceWise Pro, Apippa. Only for new formula calculators (FEAT-01).

## 5. Test log
| Date | ID | Surface | Result | Evidence | Note |
|---|---|---|---|---|---|
| 2026-11-27 | — | — | not started | — | Live baseline (phase 2) not run; MD only per user |
| 2026-12-01 | baseline | 9 simple types, product page | PASS form renders | Chrome on throwaway store | weight, area, length, volume, incremental length, box tiles, area L×W, room walls, volume L×W×H all show the measurement table |
| 2026-12-01 | baseline | product page, no price range | FAIL blank price | length input `8`, `#set_price` became `0`, Price row stayed empty, cart stayed empty | Live price comes from `_pc_product_price_ranges` or `_pc_minimum_price`, not the WooCommerce regular price |
| 2026-12-01 | baseline | product + classic cart, range $5 from 1–500 | PASS honest price | weight 4 kg → cart $20; area 10 → cart $50; length 8 ft → page and cart $40; area L×W 12×10 → page $600; walls 12×8 → page $480 | Header cart matched the page price on these adds |
| 2026-12-01 | baseline | box tiles | PASS with different maths | 20×10 inputs showed 210 sqft and $1,260 | Uses box area × per-sqft ($6), not the $5 range row |
| 2026-12-01 | GAP-07 | shop loop | confirmed | 9 products, price HTML empty, button is "Read more" | `pc_change_product_price_display_shop` filter is still commented out |
| 2026-12-01 | BUG-01 | length add to cart | tamper did not stick | page showed $40, hidden `get_price` set to `0.01` before submit, header cart stayed **$40.00** (1 item) | Current `add_cart_item` rebuilds price with `APC_Price_Engine` and does not trust the browser value. The older note in §4 (front.php trusts `get_price`) is stale. Still not checked on variable products or checkout. |
| 2026-12-01 | UI | area L×W and room walls | labels missing | inputs rendered with no "Length"/"Width" text when field meta is empty | |
| 2026-12-01 | admin | wp-admin menu | present, not tested | menu **Price Calculators → Calculators / Add new calculator**; product tabs include Measurement, Calculator display, Extra charges | FEAT items in §4 are not marked done. The menu existing is not the same as acceptance. |

## 6. Competitor comparison

| Feature | **Ours 1.1.1** | **Extendons Shopify app** (images) | PriceWise (free 2.0.7 / Pro $58/yr) | Addify ($79/yr, 200+) | Apippa Shopify ($19.99+/mo, 4.9★ 211) | SkyVerge official ($149/yr, 6K+) | WP Desk Flexible Qty (free, 2K+) |
|---|---|---|---|---|---|---|---|
| Measurement types | 9 (weight, length, incr. length, area, area L×W, volume, vol L×W×H, box tiles, room walls) | area, weight, volume, length, rolls, box | via formula + Pro measurement field | 7 | size/area/length | dims, area, surface, perimeter, volume, weight, room walls | weight, dimension, area, volume |
| Custom formula | ❌ | ✅ | ✅ free | ❌ | ✅ | ❌ | ❌ |
| Server-side price check | ❌ (BUG-01) | n/a | ✅ | unverified | n/a | unverified | unverified |
| Global / category rules | ❌ | — | global free, category Pro | ✅ | ❌ | ❌ | ❌ |
| Ready-made templates | ❌ | ✅ 200+ | ✅ 10 (Pro) | 3 table designs | ✅ (count n/s) | room walls only | ✅ setting templates |
| AI builder | ❌ | ✅ EXO | ❌ | ❌ | ✅ | ❌ | ❌ |
| Edit from cart | ❌ | n/s | ✅ Pro | n/s | n/s | n/s | n/s |
| Quote / PDF quote | ❌ | n/s | ✅ PDF (Pro) | via RAQ plugin | ❌ | ❌ | ❌ |
| Pricing ranges / tiers | ✅ (tab) | ✅ 3 layouts | ✅ Pro | ✅ | ✅ | ✅ | Pro |
| Design layouts / colours | ❌ | ✅ 19+ / 6 schemes | 3 layouts + colours | 3 table designs | CSS | ❌ | ❌ |
| Fractional inches | ✅ | n/s | ❌ | ❌ | n/s | ❌ | ❌ |
| Stock in sold unit | ✅ | n/s | n/s | ✅ | n/s | ✅ | ✅ |
| Waste % / round to box | box tiles only | box tiles | ✅ Pro | box | ✅ | overage | ❌ |
| Min charge / setup fee | fallback only | ✅ setup fee | ✅ Pro | min/max amount | ✅ | ❌ | ❌ |
| Option fields with price | ❌ | ✅ | ✅ Pro | dropdown | ✅ | ❌ | via FPF plugin |
| Shipping weight | ❌ | n/s | ✅ Pro | n/s | n/s | ✅ | n/s |
| Import/export | ❌ | n/s | ✅ free | ❌ | ❌ | ❌ | ❌ |
| WPML / multicurrency | ❌ | n/s | ✅ | WPML | ✅ | n/s | n/s |
| Block cart/checkout | ✅ | — | n/s | n/s | — | n/s | n/s |
| Variable products | ✅ | — | ✅ | ✅ | — | ✅ | n/s |

n/s = not stated on public page. Sources: [PriceWise Woo listing](https://woocommerce.com/products/pricewise-calculator-pro/), [PriceWise wp.org](https://wordpress.org/plugins/pricewise-calculator-pro/) + `competitors/pricewise-calculator-pro/`, [Addify Woo listing](https://woocommerce.com/products/price-calculator-for-woocommerce/), [Addify store](https://addify.store/product/price-calculator-for-woocommerce/), [Apippa Shopify](https://apps.shopify.com/custom-price-calculator), [Apippa site](https://custompricecalculator.com/), [SkyVerge MPC](https://woocommerce.com/products/measurement-price-calculator/), WP Desk readme in `competitors/`. Vendor claims are not live-verified.

**Our unique strengths to keep:** fractional inch inputs, room walls, stock in sold unit, block cart support, variable products with 1/2/3 dimensions.

## 7. UI spec (taken from Extendons Shopify app images 1-3 + PriceWise)

Rule: **frontend** follows the image designs (they are customer facing presets). **Admin** stays WP-admin native (WP buttons, `.postbox`, 4px radius, no gradients), only the layout ideas come from the images. Every screen checked at 375 / 768 / 1440.

### UI-01 · Frontend calculator card (FEAT-07) — image 1
```
┌──────────────────────────────── [Area] ┐  ← header: calc name left, type badge right
│ Carpet by the sq. ft.                    │  ← product/calc title (h3, 16px, 600)
│ Length            Width                  │  ← labels 13px, muted
│ [ 12        ft ]  [ 10        ft ]       │  ← 2-col grid, unit suffix inside input (right, muted)
│ Underlay                                 │
│ [ Standard (+$30)                 ▾ ]    │  ← option field shows price add in label
│                                          │
│ Total price                   $300.00    │  ← total row: label left, price right (24px, 700)
│ [          Add to cart              ]    │  ← full-width button, uses theme button class + scheme colour
└──────────────────────────────────────────┘
```
- Grid: 1 field = full width, 2 = 2 cols, 3 (L/W/H) = 3 cols; on 375 px always 1 col except L/W pair stays 2 cols.
- Unit shown as suffix inside input (image 1) instead of separate text.
- Presets from image 1: **Minimal card** (light header), **Dark mode** (dark bg, green accent), **Split panel** (top inputs white, bottom total band coloured), **Tier ladder** (red), **Purple stepped**, **Orange checkbox table**. Schemes = 6 colour tokens: `--apc-primary`, `--apc-primary-text`, `--apc-surface`, `--apc-header-bg`, `--apc-border`, `--apc-total-color`.
- **Theme default** preset = today's look (default for existing products).

### UI-02 · Tier displays (FEAT-08) — image 1
```
Tier ladder (radio list)          Stepped buttons                 Checkbox table
( ) 1 to 5 m          $12.50      [1 to 3][4 to 9][ 10+ ]          Boxes  | Regular | Sale
(•) 6 to 20 m  ~$12.50~ $11.00     $38    $34*   $30               □ 1-9  |  $32    | $32
( ) 21 m and over ~$12.50~ $9.50   You save $24.00                 ■ 10-24| ~$32~   | $29
```
- Active tier auto-selected from typed value (read only for customer, it is an indicator not a choice), active row uses scheme primary.
- "You save" = (regular − sale) × qty, hidden when 0.

### UI-03 · Inputs (FEAT-10, FEAT-11) — image 1
- Slider: input box on top + range slider below, min/max labels under ends (0.5 kg … 5 kg).
- Stepper: `Rolls  (−) 6 (+)` row, round 28px buttons, disabled at min/max.
- Volume line under fields: "Volume: 2.4 m³ at $110 per m³" (muted 13px) — show computed measurement for every type.

### UI-04 · Template library screen (FEAT-04) — image 3
```
Find a calculator for your business
Choose your store type; fields and formula are set up for you.      [ Search… ]
(All) (Construction) (Textiles) (Food & Beverage) (Home Decor) (Signage) (Metal)
┌────────────┐ ┌────────────┐ ┌────────────┐ ┌────────────┐
│ [Area]  ▣  │ │[Box Tiles] │ │ [Rolls]    │ │ [Length]   │   ← icon area + type badge
│ Carpet     │ │ Tile stores│ │ Wallpaper  │ │ Fabric     │
│ L × W × Rate│ │Area ÷ Box  │ │Wall ÷ Roll │ │L × Rate/m  │   ← formula line, muted
│ [Use]      │ │ [Use]      │ │ [Use]      │ │ [Use]      │
└────────────┘ └────────────┘ └────────────┘ └────────────┘
```
- Admin: filter chips = WP `.button` group (selected = `.button-primary`), cards = `.postbox` style, 4 cols 1440 / 2 cols 768 / 1 col 375. Icons (dashicons/SVG) instead of photos.
- Click card → modal preview (fields + formula + sample test) → "Create calculator".

### UI-05 · AI builder (FEAT-05) — image 2 steps 1-2
```
✦ Build with AI
┌──────────────────────────────────────────────────────┐
│ Describe what you sell and how you charge…           │  textarea
└──────────────────────────────────────────────────────┘           [ Build ]
── Result ───────────────────────────────────────────
Fields:  [Width] [Height] [Material] [SetupFee]        ← token chips (code style)
Formula: ( Width * Height * Material ) + SetupFee
✓ Formula checked — Test: 3 × 2 × $80 + $15 = $495.00   ← notice-success inline
[ Create calculator ]  [ Edit before creating ]  [ Try again ]
```
- Loading = WP spinner + "Building…"; errors = `notice-error` inline; no key = disabled with link to settings.

### UI-06 · Formula editor (FEAT-01) — image 2 step 2
- Left: field list (drag sort, add field button). Right: formula textarea with clickable field chips that insert the name, function buttons (`round ceil min max if`), live validation line, **Test** box (inputs per field → result).

### UI-07 · Guided setup checklist (FEAT-09) — image 2 step 3
```
Get your calculator live                         4/6 completed
████████████████░░░░░░░░
✓ Create your custom formula calculator
✓ Measurement settings
✓ Set discount tiers in ranges
○ Add input fields              → Go
○ Assign to products / categories → Go
○ Preview on product page        → Go
```
- Shopify "Enable app embed" step → WP equivalent "Assign to products / categories" + "Preview".

### UI-08 · Product page result (image 2 step 4)
- Product image + name + "$80.00 per m²" under title (replaces normal price for calculator products, also used for GAP-07 shop loop "from $80.00 / m²").

### UI-09 · Cart edit + quote (FEAT-03, FEAT-06) — PriceWise / Addify
- Cart item meta: `Length: 12 ft · Width: 10 ft` then small link **Edit** (classic, block, mini cart same text).
- Product page in edit mode: notice "You are editing an item in your cart" + button "Update cart" + link "Cancel".
- Quote: secondary button "Request a quote" next to Add to cart (theme `.button` alt style); over threshold Add to cart hidden and notice "For this size we prepare a custom quote." Modal form, then "Download PDF quote".

### UI-10 · Admin Calculators list (FEAT-01/02)
- WP list table: Name · Type badge · Applies to (Products/Categories/All) · Priority · Status · Date. Row actions Edit / Duplicate / Export / Delete. Top buttons: "Add new", "Start from template", "Build with AI", "Import".

Acceptance for every UI item: matches the mockup at 375/768/1440, Storefront + Astra + Twenty Twenty-Five, no overflow, RTL check, keyboard focus visible, screenshots in `evidence/UI-xx-*.png`.

## 8. Open questions for the user
- **Q1 (FEAT-05):** AI provider: merchant's own API key (which provider: Claude / OpenAI / both?) or an Extendons proxy server like the Shopify app?
- **Q2 (FEAT-06):** OK to bundle a PDF library (e.g. dompdf, ~2 MB) for PDF quotes, or HTML quote + print-to-PDF only?
- **Q3 (FEAT-03):** Edit-from-cart on by default for existing stores, or off until enabled?
- **Q4:** How many templates in first release (30 suggested, Shopify has 200+)?
- **Q5:** Next version number + whether all features go in one release or split (e.g. 1.2.0 = BUG-01 + Phase A + Phase B).
