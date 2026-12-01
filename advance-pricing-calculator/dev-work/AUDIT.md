# Audit — Measurement Price Calculator 1.1.1

Date: 2026-12-01. No plugin code was changed for this audit. Checks ran in Chrome on a throwaway WooCommerce 11.3.1 + Storefront store (not the local Tech4 site). Products were simple Measurement products, one per type, with a price range of $5 from 1 to 500 unless noted.

Status: **done** = seen working in the browser. **issue** = something to fix later. The fix is written under the issue. Nothing here was patched.

## Done

- Product page form renders for all 9 types: weight, area, length, volume, incremental length, box tiles, area (L×W), room walls, volume (L×W×H). Add to cart is on the page.
- Length 8 ft at $5/ft shows **$40.00** on the product page, in the cart (`Required Length in ft: 8 ft`), and the checkout page loads with that cart.
- Hidden `get_price` set to `0.01` after the page had calculated $40. The cart stayed **$40**. The server rebuilds that price. The old note that the cart trusts the browser price is out of date for this simple-length case. Variable products were not in this check.
- WooCommerce → Settings → Price Calculator sections all open and show their fields:
  - Cart: Edit from cart (off by default), link text.
  - Quotes: enable, mode, total threshold, quantity threshold, recipient, validity days, intro text.
  - Design: layout, colour scheme, primary colour, pricing table display.
  - Text & labels: add to cart, price, measurement field, range messages.
  - Catalogue: display mode, prefix, fallback text.
- With catalogue display set to "From price per unit", the shop shows prices such as `From $5.00 / ft` and box tiles `$60.00 / box`.
- With quotes enabled and mode "button", the length product shows **Request a quote** next to add to cart.
- With edit-from-cart on, the cart line shows an **Edit** link (`apc_edit`). The page that link opens was not rechecked in a fresh session.
- Saving the add-to-cart label as "Put in basket" changes the product button text.
- Saving the default layout as Dark adds the class `apc-layout-dark` on the length product.
- Admin → Price Calculators list opens, with the "Get your calculator live" checklist (0/5).
- Add new calculator opens: name, fields, formula, test, Apply to (selected products / categories / all products), setup progress.
- Templates page opens: 31 templates, category chips, search, Preview and Use template. Example shown: Carpet by area, Tiles sold by the box, Wallpaper rolls.
- Import / Export page opens. Export all is unavailable when there are no calculators. Import asks for a JSON file (1 MB).

## Issues (fix later, not now)

### 1. Box tiles adds one extra box when the area fits exactly
20 × 10 ft with each box covering 10 sq ft is 200 sq ft, which is 20 boxes. The page showed **210 sq ft and 21 boxes**.
Cause: `Scripts/front-end.js` rounds up by taking the whole number of boxes and then always adding one more box, including when there is no remainder.
Fix later: use `Math.ceil(area / boxArea)` and multiply back. If the division is exact, do not add another box. Keep rounding up only when there is a remainder (21 × 10 ft should stay 21 boxes).

### 2. Shop button says "Read more"
After the catalogue price is turned on, every measurement product on the shop still uses the button **Read more**. The price is visible. The button text is the WooCommerce fallback, and it reads like a blog link.
Fix later: on the shop loop, set the button text to "Select options" (or the same label used on the product) and keep the link to the product page. Do not add to cart from the loop, because the measurement is not entered yet.

### 3. No price range and no fallback minimum leaves a blank price
A length product with only a WooCommerce regular price, and no range and no minimum price, keeps the Price row empty. `#set_price` becomes `0`. Add to cart does not put a priced line in the cart.
Cause: the live price is the matching range, otherwise `_pc_minimum_price`. The regular price is not used.
Fix later: if there is no matching range, use the product regular price as the per-unit price, and show that number. If both are empty, leave add to cart disabled and show a clear message instead of a blank row.

### 4. L×W, walls, volume (L×W×H) and box tiles inputs have no field label when the product label meta is empty
On those products the inputs render, but Length / Width / Height text is missing. Placeholders are empty. The single-field types (weight, area, length, volume) do show their label.
Fix later: in the single templates, if the field label meta is empty, print Length, Width, or Height (and the unit) as the label.

### 5. Incremental length uses a different price heading
The other single-field types label the total "Price". Incremental length labels it "Product Price".
Fix later: use the same "Price" string (the Text & labels setting) on incremental length.

### 6. Measurement dropdown label is misspelled
Product edit → Measurement tab: the select is labelled **Mesurements**.
Fix later: rename the label to "Measurement".

### 7. AI calculator builder is not in the plugin
There is no Build with AI box, no provider setting, and no code that calls a model. The tracker item FEAT-05 is still absent.
Fix later: add it only when the provider choice is made (merchant API key vs Extendons proxy). Do not invent a key.

## Not covered in the browser (do not mark done)

- Variable products (single / double / triple measurement).
- Placing an order, emails, My Account, stock reduced in the sold unit.
- Fractional inch inputs and limited fractional options.
- Min and max measurement blocking add to cart.
- Sale price inside a range, and the pricing table highlight above add to cart.
- Shortcode `[pricing_calculator]` on a normal page.
- Clicking Use template through to a saved draft, then publishing and seeing it on a simple product.
- Submitting a quote, the quote admin list, PDF, and convert to order.
- Importing a JSON file.
- Mobile width, a second theme, and RTL.
- Edit-from-cart prefill and "Update cart" replacing the same line (the link itself was seen).
