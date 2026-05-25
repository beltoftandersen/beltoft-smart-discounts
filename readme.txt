=== Beltoft Smart Discounts for WooCommerce ===
Contributors: beltoftnet
Tags: woocommerce, discount, pricing, bulk pricing, sale
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatic discount rules for WooCommerce — percentage, fixed, bulk tiers, and cart-total pricing.

== Description ==

**Beltoft Smart Discounts for WooCommerce** lets you create automatic discount rules that apply to products and carts without requiring customers to enter coupon codes. Set up percentage discounts, fixed amount discounts, bulk/quantity tier pricing, and cart-total discounts — all from a simple admin interface.

= Key Features =

1. **Percentage Discounts** — Apply a percentage off to all products, specific products, or specific categories
2. **Fixed Amount Discounts** — Subtract a fixed dollar amount from product prices
3. **Storewide Sales** — Use Percentage Discount + All Products for a full-store sale
4. **Category Targeting** — Target any discount type to specific product categories via the "Applies To" selector
5. **Bulk / Quantity Tiers** — Offer volume pricing (e.g. buy 5+ get 10% off, buy 10+ get 20% off)
6. **Cart Total Discounts** — Automatically discount the cart when the subtotal reaches a threshold
7. **Scheduling** — Set start and end dates for time-limited promotions
8. **Usage Limits** — Control total and per-customer usage limits
9. **Priority & Stacking** — Choose best-only, first-match, or stack-all behavior
10. **Sale Badges** — Customizable "SALE" or "X% OFF" badges on discounted products
11. **Savings Display** — Show "You saved" totals in cart and checkout
12. **Shortcode** — Display active deals anywhere with `[bsdisc_active_deals]`
13. **Dashboard** — View active rules, monthly savings, and top-performing rules
14. **HPOS Compatible** — Fully compatible with WooCommerce High-Performance Order Storage
15. **Extensible** — Filterable "Applies To" selector allows Pro or custom extensions to add targeting options

= How It Works =

1. Go to WooCommerce > Discounts in your admin
2. Create a discount rule (choose type, value, products/categories)
3. Optionally set schedule, usage limits, and priority
4. Activate the rule — discounts apply automatically on the storefront

= Pro Version =

Unlock advanced features with [Beltoft Smart Discounts Pro](https://beltoft.net/plugins/beltoft-smart-discounts-pro/):

* **BOGO** — Buy One Get One free or discounted
* **Bundle Discounts** — Buy A + B + C together for X% off
* **User Role Discounts** — Different pricing for wholesale, VIP, etc.
* **First-Order Discounts** — Automatic discount for new customers
* **Brand Targeting** — Target discounts to specific WooCommerce Brands
* **URL Discounts** — Shareable discount links
* **Spending Goal Progress Bar** — "Add $X more to get Y% off!"
* **Countdown Timers** — Urgency timers on product and cart pages
* **Analytics Dashboard** — Per-rule performance metrics
* **CSV Import/Export** — Bulk manage discount rules
* **Weekly Email Reports** — Automated summary of discount performance

== Installation ==

1. Upload the `beltoft-smart-discounts` folder to `/wp-content/plugins/`
2. Activate the plugin through the "Plugins" menu in WordPress
3. Go to WooCommerce > Discounts to create your first discount rule

= Requirements =

* WordPress 6.0 or higher
* WooCommerce 8.0 or higher
* PHP 7.4 or higher

== Frequently Asked Questions ==

= Do customers need to enter a coupon code? =

No. All discounts apply automatically based on your rules. Cart-total discounts use virtual coupons internally but customers never need to enter a code.

= Can I run multiple discounts at the same time? =

Yes. Use the Stacking Behavior setting to control whether the best discount wins, all discounts stack, or only the first match applies. Individual rules can also be marked as "exclusive".

= Does this work with variable products? =

Yes. Discounts apply to both simple and variable products, including individual variations.

= Can I schedule discounts? =

Yes. Each rule has optional start and end dates. The rule only applies during the scheduled period.

= How do I target specific categories? =

When creating a Percentage or Fixed discount rule, set the "Applies To" dropdown to "Specific Categories" and select the categories you want to target.

= Will this slow down my store? =

No. Rules are loaded once per request and cached. The plugin uses efficient database queries and avoids N+1 query patterns.

= Is it compatible with HPOS? =

Yes. The plugin declares full compatibility with WooCommerce High-Performance Order Storage.

== Changelog ==

= 2.0.1 =
- Tested with WordPress 7.0.

= 2.0.0 =
* Complete rebrand to Beltoft Smart Discounts for WooCommerce
* Updated all prefixes, text domain, and namespaces for WordPress.org compliance
* Shortcodes renamed: `[bsdisc_active_deals]`, `[bsdisc_sale_badge]`, `[bsdisc_savings_display]`

= 1.0.0 =
* Initial release
* Percentage and fixed discount types with flexible targeting (all products, specific products, specific categories)
* Bulk/quantity tier pricing
* Cart-total discount tiers
* Scheduling with start/end dates
* Usage limits (total and per-customer)
* Priority and stacking controls
* Customizable sale badges
* "You saved" display in cart/checkout
* Admin dashboard with stats
* HPOS compatibility

== Upgrade Notice ==

= 2.0.0 =
Major rebrand. All shortcodes and hooks have been renamed.
