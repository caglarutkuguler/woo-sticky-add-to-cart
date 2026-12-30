=== MEG Sticky Add to Cart & Delivery Date for WooCommerce ===
Contributors: megventure
Tags: sticky add to cart, delivery date, estimated delivery, recently viewed, woocommerce
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A sticky add to cart bar and an estimated delivery date for the product page, plus recently viewed products and a back to top button.

== Description ==

Four small storefront features. All are off after installation; a feature that is off loads no script and no style. Everything is free; no account, no licence key, no request to another service.

Settings: WooCommerce > Settings > Products > Sticky cart & delivery date.

Made by [MEG Venture](https://megventure.com).

= Sticky add to cart bar =

* Appears at the bottom of the product page once the visitor has scrolled past the add to cart button. It is not shown before that.
* Its button presses the button of the product form, so the same checks run as without the bar.
* While something is still to be chosen or entered, the button reads "Choose options" and takes the visitor to the form. Once a variation is chosen, or the measurement fields of MEG Dimension Pricing or MEG Pack Calculator are filled in correctly, it adds to the cart. For grouped products it always reads "Choose options".
* The bar shows the product price and, when a variation is chosen, the price WooCommerce shows for it. For products priced by measurement it keeps the unit or pack price; the total is in the product form.
* No bar for products that cannot be bought, for external products, or where MEG Hide Price hides the price.
* All screens, or only screens up to 782 px wide.

= Estimated delivery date =

* A line under the add to cart button, such as "Estimated delivery: Tue, 29 Dec – Thu, 31 Dec".
* Your dispatch days, delivery days, cut-off time, preparation days, transit days and holidays (single dates or every year).
* Extra preparation days per product, or no line for a product (Product data > Shipping).
* Uses the time zone of the site. A page served from a cache changes its line at the next cut-off time by itself, for up to 14 days.
* Variable products: if some variations are virtual, sold out or on backorder, the line appears once a variation that ships from stock is chosen. Products with more than 200 variations get no line.
* Not shown for virtual, out of stock, backordered, grouped or external products.

Limits of the estimate:

* It is an estimate. It does not ask a carrier.
* It does not depend on the country, the shipping zone or the shipping method. Every visitor sees the same dates. Set the transit days for the slowest area you ship to, or say so in your shipping policy.
* It is shown on the product page only, not in the cart, the checkout or e-mails.

= Recently viewed products =

* Below the product, or above the footer in block themes; shortcode `[megv_recently_viewed]` for other pages.
* The browser keeps up to 12 product numbers in local storage. No cookie, nothing stored on the site, nothing printed into the page, so it works with full page caching.
* Hidden, unpublished and password protected products are left out.
* "Clear list" empties it.
* A consent tool can set `window.megvSaStorageAllowed = false` to stop the browser from keeping the list.

= Back to top button =

* Appears after scrolling, right or left, two colours, optional reading progress ring.
* Stands above the sticky bar and above other things fixed to the bottom of the screen.
* Like any floating button it can lie over the last lines of the footer. Choose the other side if that matters in your theme.

= For developers =

Filters: `megv_sa_show_sticky_bar`, `megv_sa_show_back_to_top`, `megv_sa_price_hidden`, `megv_sa_delivery_plan`.

== Privacy ==

The recently viewed list stays in the visitor's browser. To show it, the browser sends the product numbers to your own shop, which does not store them. No data is sent to any other service.

== Frequently Asked Questions ==

= A chat bubble or cookie notice covers the bar =

The bar stays at the bottom of the screen and keeps clear of the elements that float there, such as cookie notices, chat buttons and their greeting bubbles, call buttons and announcement bars. Beside a button in a corner it becomes narrower; above a notice that spans the whole width it stands on the notice; when neither is enough it moves up a little. When there is no free place, or while a popup, menu or other layer covers the page, the bar is not shown and the add to cart button of the product page remains. Other plugins' elements are only measured, never moved or hidden.

After placing the bar it checks that the button, the name and the price can really be reached; when they cannot, the bar is not shown. A widget inside a closed shadow root may not be recognised. A widget that keeps moving out of the way of the bar can make the bar rest for a few seconds.

= Does the delivery date take the customer's country into account? =

No. See the limits above.

== Screenshots ==

1. Sticky add to cart bar and back to top button on a phone.
2. Estimated delivery date under the add to cart button.
3. Recently viewed products.
4. Settings.

== Changelog ==

= 1.0.1 =
* Fix: the sticky bar and the back to top button no longer end up under, or on top of, cookie notices, chat buttons, chat greeting bubbles or call buttons near the bottom of the screen, also on phones and tablets.
* Beside a button in a corner the bar becomes narrower and stays at the bottom of the screen.
* The bar is not shown while a popup or menu covers the page.

= 1.0.0 =
* First release.
