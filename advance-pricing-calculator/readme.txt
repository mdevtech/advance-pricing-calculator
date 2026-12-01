=== Measurement Price & Cost Calculator for WooCommerce ===
Contributors: extendons
Tags: woocommerce, measurement calculator, price calculator, area pricing, volume pricing
Requires at least: 5.0
Tested up to: 7.1
Requires PHP: 7.4.0
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce
WC requires at least: 4.0.0
WC tested up to: 11.3.1

Sell products by weight, length, area, volume, and more. Customers enter measurements on the product page and see live pricing based on units and pricing tables.

== Description ==

**Measurement Price & Cost Calculator for WooCommerce** lets you price products by customer measurements instead of a fixed unit price. Add a Measurement product type (or enable measurements on variable products), choose a measurement mode, and configure units, pricing ranges, and quantity limits.

Customers enter dimensions on the product page; the price updates live and carries through cart, checkout, and orders.

= Measurement Types =

* Weight
* Length
* Incremental Length
* Area
* Area (L × W)
* Volume
* Volume (L × W × H)
* Box Tiles
* Room Walls

= Pricing & Quantity =

* Pricing tables with measurement ranges and regular/sale price per unit
* Pricing table support for variable products (optional replace variation price with range price)
* Fallback price when quantity is outside defined ranges
* Minimum and maximum quantity limits
* Stock managed in the same unit the product is sold in (e.g. feet)

= Measurement Inputs =

* Unit labels and frontend display (including m²-style notation)
* Fractional inch values with selectable fractions (e.g. 1/2, 3/4)
* Fixed and free-entry fractional input options
* Live price calculation on the product page

= Storefront & Integration =

* Measurement fields on the single product page before Add to Cart
* Shortcode `[pricing_calculator]` for page builders (Elementor, WPBakery, Divi, etc.)
* Compatible with WooCommerce Cart and Checkout blocks
* Selections and calculated prices carried through cart, checkout, and orders

= Compatibility =

* **HPOS compatible** — Declares compatibility with WooCommerce High-Performance Order Storage
* Translation-ready (`advance-pricing-calculator` text domain) with French (`fr_FR`) included
* Requires WooCommerce

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Ensure **WooCommerce** is installed and active (required).
4. Edit a product and set product type to **Measurement**, or use a **Variable** product with the Measurement tab.
5. Open the **Measurement** tab, choose a measurement type, configure units and pricing table, then set Min/Max Quantity & Value as needed.
6. For custom product templates, insert the shortcode `[pricing_calculator]`.

== Frequently Asked Questions ==

= Does this plugin require WooCommerce? =

Yes. WooCommerce must be installed and active.

= Which product types are supported? =

Use the **Measurement** product type, or enable measurement settings on **Variable** products via the Measurement tab.

= Can customers enter their own dimensions? =

Yes. On the product page they enter measurements (length, width, height, area, weight, etc.). The price updates based on your unit pricing and ranges.

= Can I set different prices for different quantity ranges? =

Yes. Use the **Pricing Table** to define measurement ranges with regular and sale price per unit. You can also set a fallback price when the quantity is outside those ranges.

= Does it work with page builders? =

Yes. Use the shortcode `[pricing_calculator]` in your product template (Elementor, WPBakery, Divi, and similar).

= Does the plugin support WooCommerce Cart/Checkout blocks? =

Yes. The plugin is compatible with WooCommerce block-based cart and checkout pages.

= Does the plugin support WooCommerce HPOS? =

Yes. The plugin declares compatibility with WooCommerce custom order tables (HPOS).

= Can inventory be tracked in measurement units? =

Yes. Stock can be managed in the same unit used for selling (for example, feet).

== Changelog ==
= 1.1.1 - 2026-11-26 =
* Update: Verified compatibility with the latest WordPress and WooCommerce versions.

= 1.1.0 - 2026-08-07 =
* Fix: Reject add-to-cart, cart, and checkout when the calculated measurement price is empty or zero.

= 1.0.9 - 2026-07-13 =
* Fix: Theme Compatibility issues.
* Remove: Removed Bootstrap.

= 1.0.8 - 2026-03-27 =
* Fix: Improved input validation to prevent unintended processing of crafted or unauthorized payloads.

= 1.0.7 - 2026-03-24 =
* Update: Move "fractional value" tab into measurement tab
* Fix: Minor bug fixes

= 1.0.6 - 2026-02-12 =
* Update: Made the plugin compatible with block pages (cart and checkout).
* New: Allow the admin to set two fractional inputs for the customer: one fixed and one free to enter any value.
* Allow the user to enter area in sqm or cubic meters, which will be displayed as a mathematical expression on the frontend.  “m²” instead of “sq m”
* Allow the admin to manage product stock in the same unit as the product is being sold. For example, if the product is sold in ft, the inventory is also managed in ft.

= 1.0.5 - 2026-01-13 =
* Changed plugin name in plugin header

= 1.0.4 - 2025-10-02 =
* Added support for pricing tables on variable products.

= 1.0.3 - 2025-08-12 =
* Added support for entering inch measurements with selectable fractional values.

= 1.0.2 - 2025-07-24 =
* Minor bug fixes & improvements

= 1.0.1 - 2025-01-30 =
* Minor improvements

= 1.0.0 - 2025-01-16 =
* Initial Release

== Upgrade Notice ==

= 1.0.10 =
Blocks empty or zero calculated prices at add-to-cart, cart, and checkout.

