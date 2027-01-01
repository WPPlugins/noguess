=== NoGuess ===
Contributors: noguessnoguess
Tags: woocommerce, try-on, product, ecommerce, furniture
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WooCommerce to NoGuess virtual try-on so shoppers can see products in their own photo.

== Description ==

NoGuess is a virtual try-on service for online stores. This plugin connects a WooCommerce store to NoGuess, adds a try-on button to product pages, and lets merchants review try-on results from WooCommerce.

The plugin is a free connector. Try-on generation, image processing, merchant reporting, and billing run on the NoGuess service. The plugin does not process payments.

= External service =

This plugin relies on the NoGuess service at https://core.noguess.co and https://noguess.co.

The plugin contacts NoGuess when:

* A store manager connects the store. The plugin sends the store URL, REST URL, store name, plugin and platform versions, and an admin email address. The email is the current WordPress user's email, or the site admin email if no current user email is available. That address is used to create or match the NoGuess merchant account.
* A store manager disconnects the store, saves try-on settings, or opens try-on or Room Intelligence screens.
* A shopper opens a connected product page. The plugin requests a short-lived storefront token from NoGuess, then loads the try-on widget JavaScript from the NoGuess service.
* A shopper starts a try-on. The shopper photo, product images, product identifiers, and technical details such as IP address are sent to NoGuess to create the preview.

Shopper photos are stored by NoGuess for no longer than seven days. WordPress does not store shopper try-on photos.

NoGuess Terms of Service: https://noguess.co/terms
NoGuess Privacy Policy: https://noguess.co/privacy

= Features =

* One-click store connection with domain verification
* Automatic try-on button on simple and variable WooCommerce products
* Product, variation, image, and add-to-cart integration
* Visibility, usage limits, and button appearance settings
* Try-on results and Room Intelligence in WooCommerce admin
* Billing status with a link to the NoGuess dashboard. Stripe billing stays on NoGuess.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin and activate it.
3. Go to WooCommerce > NoGuess and click Connect NoGuess.
4. Save visibility, limits, and button settings.
5. Open a product page to confirm the try-on button.

== Frequently Asked Questions ==

= Does this plugin process payments? =

No. Plans and invoices are managed by NoGuess. Card payments are handled by Stripe on the NoGuess side, not in WordPress.

= Does the plugin store shopper photos? =

No. Photos are sent to NoGuess to create the try-on result and are not stored in WordPress.

= Does the try-on button appear before the store is connected? =

No. Storefront scripts load only after a successful connection.

== Screenshots ==

1. Connect a WooCommerce store to NoGuess.
2. Save try-on visibility, limits, and button appearance.
3. Review try-on charts, filters, and results from WooCommerce.
4. Check billing status and open the NoGuess dashboard.
5. Shoppers see a try-on button on WooCommerce product pages.
6. Explore Room Intelligence charts, gallery filters, and CSV export.
7. Open a try-on to review images, status, product details, and shopper actions.

== Changelog ==

= 1.0.0 =
* First public release of the NoGuess WooCommerce connector.
