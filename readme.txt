=== Stichting Webshop Keurmerk ===
Contributors: mark372
Tags: keurmerk, reviews, woocommerce, trust badge, trustmark
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the official Webshop Keurmerk trust badge and your review widget on your store. Enter your webshop number and you're done.

== Description ==

Are you a member of Stichting Webshop Keurmerk, the Dutch trust mark for online stores? With this official plugin you can show the Webshop Keurmerk badge on your store in a few minutes, linking to your own page on keurmerk.info. Optionally paste the widget code from your member portal to also show your customer reviews.

* Trust badge with a link to your member page: just enter your webshop number
* Review widget: paste the code from your member portal (Integratie)
* Three ways to place it: automatically in the footer, the shortcode [webshop-keurmerk], or the "Webshop Keurmerk" block in the editor
* Automatic review invitations for WooCommerce orders (optional): when an order reaches the status you choose, Webshop Keurmerk invites the customer to write a review
* Works with and without WooCommerce
* Privacy-friendly: the plugin sets no cookies and only sends customer email addresses to Webshop Keurmerk if you switch on review invitations

Not a member yet? See https://www.keurmerk.info/ for the requirements and how to apply.

== Installation ==

1. Install and activate the plugin.
2. Go to Settings, Webshop Keurmerk.
3. Enter your webshop number and save. The badge now shows automatically in your footer.
4. Optional: paste the widget code from your member portal to also show reviews.
5. Optional (WooCommerce): create an API key with purpose "Handmatig" in your member portal (Integrations, tab Api key), paste it under Review invitations and choose the order status that triggers the invitation (default: Completed).

== Frequently Asked Questions ==

= Do I need to be a member? =

Yes. The trust badge may only be displayed by stores that are a member of Stichting Webshop Keurmerk. You can apply via keurmerk.info.

= Does this plugin set cookies? =

No. The plugin does not set cookies.

= Which data does the plugin send for review invitations? =

Only if you enter an API key: the billing email address of the order, the language of the invitation (Dutch or English) and the first product of the order (its SKU, or the product ID if it has no SKU, and its name), so the customer can also review that product. Each order gets at most one invitation, and a note is added to the order. Mention this in your privacy statement.

= I already use the WooCommerce webhook from my member portal. Should I also enter an API key? =

No. Use one of the two. If the webhook from your member portal already sends invitations, leave the API key field in the plugin empty, otherwise a customer may receive two invitations for the same order.

= Where do I find my webshop number? =

In your member portal, under Koppelingen (Integrations). Each webshop has its own webshop number. It is not the same as your member number.

== External services ==

This plugin connects to services of Stichting Webshop Keurmerk:

* Membership check: to decide whether the badge may be shown, the plugin asks https://www.keurmerk.info/wp-json/keurmerk/v1/member-status whether your webshop number is active. It sends your webshop number and the name of the platform (woocommerce). The result is cached for one hour. No personal data is sent.
* Review invitations (optional, WooCommerce only, off until you enter an API key): when an order reaches a status you selected, the plugin sends your API key, the invitation language, the customer's billing email address and the SKU (or product ID) and name of the first product of the order to https://api.keurmerk.info/v1/reviews/invitations. Webshop Keurmerk then emails the review invitation.

Terms and privacy policy of Stichting Webshop Keurmerk: https://www.keurmerk.info/algemene-voorwaarden/ and https://www.keurmerk.info/privacy-policy/

== Changelog ==

= 1.1.5 =
* Product pages (WooCommerce): if your widget code is the sidebar or popup code from your member portal, the plugin now adds the product number to it (the SKU, or the product ID if there is no SKU). The widget then also shows the reviews of that product. It is the same number the review invitation sends. A data-product you entered yourself is left as it is. Developers can change or remove the number with the filter webshop_keurmerk_page_product_id.

= 1.1.4 =
* Review invitations now include the first product of the order (SKU, or the product ID if there is no SKU, and the product name), so the customer can review that product too. An order with several products still gets one invitation. Developers can change or remove the product with the filter webshop_keurmerk_invite_product.

= 1.1.3 =
* The field "Lidnummer" is now called "Webshopnummer" (webshop number). The badge and the membership check have always worked on the number of the webshop, which differs from the member number. Nothing changes for stores where the badge already shows.

= 1.1.2 =
* The widget code field now accepts the review widget and the sidebar or popup code from the member portal (sys.keurmerk.info). Earlier versions removed that code when saving.

= 1.1.1 =
* Settings screen and FAQ now warn not to combine the plugin's review invitations with the WooCommerce webhook from the member portal, to avoid double invitations.

= 1.1.0 =
* New: automatic review invitations for WooCommerce orders. Enter an API key from your member portal and choose the order statuses; each order gets at most one invitation and an order note shows the result.
* Declared compatible with WooCommerce High-Performance Order Storage (HPOS).

= 1.0.2 =
* The status check now also reports which platform is asking (internal use only, no personal data), so we can see which integrations are actually being used.

= 1.0.1 =
* The badge is now only shown after a live check confirms the membership is active/approved with Stichting Webshop Keurmerk (cached for 1 hour). Previously the badge showed as soon as a member number was entered, without verifying it was actually approved or still active.

= 1.0.0 =
* First release: trust badge with member link, review widget via widget code, footer/shortcode/block placement.
