=== WebspaceLab Product Badges for WooCommerce ===
Contributors: webspacelab
Tags: woocommerce, product badges, labels, sale badge, product labels
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add custom badges like Organic, Hot, New or Sale to your WooCommerce products. Show them over the product image or in the description.

== Description ==

WebspaceLab Product Badges for WooCommerce lets you create your own product badges and show them on your store. Use them to highlight products that are organic, hot, new, on sale, handmade, limited, or anything else you sell.

Badges appear over the product image by default. In the settings you can move them into the product description, or show them in both places.

= Features =

* Create as many badges as you need, each with its own text, background color, text color and shape (square, rounded, pill or circle).
* Show badges over the product image (top left, top right, bottom left or bottom right), in the product description, or both.
* Add badges to products by hand from the product edit screen.
* Show badges automatically on all products, products on sale, featured products, new products, out of stock products, or products in selected categories.
* Show the real discount with the `{discount}` placeholder, for example "{discount} OFF" shows "25% OFF".
* Choose whether badges appear on shop and category pages, on the single product page, or both.
* Limit the number of badges per product and control their order.
* Optionally hide the default WooCommerce "Sale!" badge.
* Works with block themes, the WooCommerce product blocks, and classic themes.
* Shortcode `[wslcb_badges]` to show a product's badges anywhere. Use `[wslcb_badges id="123"]` for a specific product.
* Live preview while you design a badge.
* Lightweight: one small stylesheet, and a tiny script only on single product pages.

= How to use =

1. Go to **Products > Badges** and click **Add New Badge**, or use **Create starter badges** on the **Products > Badge Settings** page.
2. Set the text, colors and shape, then choose where the badge is shown under **Show on**.
3. To add a badge to a specific product, open the product and tick the badge in the **Product Badges** box.
4. Go to **Products > Badge Settings** to choose where badges appear (over the image or in the description) and other display options.

= For developers =

The plugin is built to be extended. Available hooks:

* `wslcb_product_badges` (filter): the badges shown for a product.
* `wslcb_badge_rules` and `wslcb_badge_matches_rule` (filters): add your own "Show on" rules.
* `wslcb_badge_shapes` (filter): add shapes. A shape `foo` gets the CSS class `wslcb-shape-foo`.
* `wslcb_badge_defaults` (filter): add badge fields, stored as `_wslcb_{key}` post meta.
* `wslcb_badge_meta_box_fields` and `wslcb_save_badge` (actions): show and save extra badge fields.
* `wslcb_badge_label` (filter): add your own placeholders to badge text.
* `wslcb_badge_attributes` and `wslcb_badge_content` (filters): change a single badge's attributes or inner HTML.
* `wslcb_badges_html` and `wslcb_allowed_html` (filters): change the badge markup.
* `wslcb_register_all_locations` (filter): enable per-badge `location` and `position` fields.

Badges with optional `_wslcb_start_date` / `_wslcb_end_date` meta (format `Y-m-d\TH:i`) only show inside that period. Text with an unknown `{placeholder}` is never shown.

Example, a badge rule for products under 20:

`add_filter( 'wslcb_badge_rules', function ( $rules ) {
	$rules['under_20'] = 'Products under 20';
	return $rules;
} );
add_filter( 'wslcb_badge_matches_rule', function ( $matches, $badge, $product ) {
	return 'under_20' === $badge['rule'] ? (float) $product->get_price() < 20 : $matches;
}, 10, 3 );`

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Upload the `webspacelab-product-badges-for-woocommerce` folder to `/wp-content/plugins/`, or install the plugin from the Plugins screen in WordPress.
3. Activate the plugin from the **Plugins** screen.
4. Go to **Products > Badges** to create your first badge.

== Frequently Asked Questions ==

= Does it need WooCommerce? =

Yes. The plugin adds badges to WooCommerce products and does nothing without WooCommerce.

= Can I show badges in the description instead of on the image? =

Yes. Go to **Products > Badge Settings** and set **Badge location** to "In the product description", or "Both". On shop pages, description badges appear below the product title.

= How do I show the discount percentage? =

Add `{discount}` to the badge text, for example "{discount} OFF" or "Save {discount}". The badge only appears on products that are on sale. For variable products the highest discount of any variation is used.

= A badge does not appear on a product. Why? =

Check that the badge is published, that its **Show on** rule matches the product (or that it is ticked in the product's **Product Badges** box), that "Hide automatic badges on this product" is not ticked, and that the **Maximum badges per product** limit is not reached. Badges with a lower **Order** value are shown first.

= Does it work with block themes? =

Yes. It supports the WooCommerce Product Collection, Product Image and Product Image Gallery blocks used by block themes, as well as classic themes.

= What happens to my data when I delete the plugin? =

Deleting the plugin from the Plugins screen removes its settings, all badges and the badge selections saved on products.

== Screenshots ==

1. Badges over the product images on the shop page.
2. Badges over the main image on the single product page.
3. Badges shown in the product description instead of on the image.
4. The badge editor with live preview, colors, shape and display rule.
5. All your badges at a glance under Products > Badges.
6. Badge Settings: location, position, visibility and style.
7. Choose badges for a single product on the product edit screen.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
