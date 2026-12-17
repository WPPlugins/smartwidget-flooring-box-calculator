=== SmartWidget Flooring Box Calculator for WooCommerce ===
Contributors: smartwidget
Tags: flooring, area calculator, boxes, tiles, woocommerce
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let shoppers enter a floor area in m², select optional waste and add whole boxes to their WooCommerce cart.

== Description ==

Sell flooring by the box while letting shoppers measure their room in square metres. Enter the coverage per box once on each simple product. The calculator shows the number of boxes, the area they cover and the material total before the shopper adds them to the cart.

* Choose a waste allowance of 0%, 5%, 10%, 15% or 20% for cuts.
* Round up to whole boxes so the order covers the requested area.
* Keep WooCommerce pricing and inventory in boxes.

Requires WooCommerce 11.2 or later and a simple product with the standard add-to-cart form.

English and Portuguese are included. No account, telemetry or external service is required.

== Installation ==
1. Back up the shop and try this on staging first.
2. Upgrading from the 0.2.1 pilot? Deactivate the old plugin first. Install SmartWidget Flooring Box Calculator for WooCommerce from the plugin directory or upload the ZIP via Plugins > Add New > Upload Plugin. Activate the plugin.
3. Edit a simple product. Set price and stock per box, not per square metre. Open Product data > SmartWidget, enable and set m² per box. Save.
4. Use a product template with the standard WooCommerce add-to-cart form. Test with 1.44 m² per box and 20 m². Expect 14 boxes, or 16 with 10% waste. Check cart editing, stock, tax, shipping and your checkout before going live.
5. Before deactivation, finish or clear open projects and review cached pages. Product metadata and existing orders remain in the database.

== Frequently Asked Questions ==

= How many boxes cover 20 m² at 1.44 m² per box? =

14 boxes with no waste. With 10% waste the target becomes 22 m², requiring 16 boxes.

= How do I set inventory? =

One stock unit is one box. Enter the selling price of a full box.

= Does this include underlay or variable products? =

This version only handles simple flooring products sold by the box. Underlay pairing, square feet and variations are outside its scope.

== Screenshots ==

1. A 20 m² room needs 14 boxes at 1.44 m² per box, with no allowance for cuts.
2. With 10% waste, the same room needs 16 boxes covering 23.04 m².

== Changelog ==
= 0.2.2 =
Updated the plugin name and directory slug. Kept existing product settings and order metadata.

= 0.2.1 =
Updated form handling and WordPress requirements for directory submission.

= 0.2.0 =
First standalone Free pilot. No variation or square-foot support.
