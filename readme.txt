=== COD Confirm Chat for WooCommerce ===
Contributors: codconfirmchat
Tags: woocommerce, whatsapp, cash on delivery, order confirmation, arabic
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Confirm Cash on Delivery orders with your customers on WhatsApp before you ship. Arabic-first, RTL ready.

== Description ==

Cash on Delivery stores lose money on fake and unreachable orders. COD Confirm Chat for WooCommerce adds a simple confirmation step to your WooCommerce workflow:

1. Open a Cash on Delivery order.
2. Click "Send WhatsApp confirmation" - WhatsApp opens with a ready Arabic message that includes the order number, items, total, and delivery address.
3. When the customer replies, click "Mark as confirmed" and the order moves to a new "Confirmed via WhatsApp" status.

Highlights:

* **No signup, no API keys, no monthly fees.** The free plugin uses WhatsApp's official click-to-chat links (wa.me), so messages go from your own WhatsApp or WhatsApp Business app.
* **Arabic-first message template** (Egyptian-friendly), fully editable, with placeholders for order number, customer name, items, total, address, and store name.
* **Smart phone handling** converts local numbers (for example Egyptian numbers starting with 01) into the international format WhatsApp needs.
* **"Confirmed via WhatsApp" order status** with order notes and confirmation timestamps.
* **WhatsApp column in the orders list** so you can confirm orders without opening each one.
* **RTL-ready** admin styling.
* Works with both classic order storage and High-Performance Order Storage (HPOS).

= How it works =

The plugin builds a wa.me click-to-chat link with your message pre-filled. Clicking it opens WhatsApp (app or web) on your device; you press send yourself. Nothing is sent automatically, and no customer data leaves your site - the message travels only through your own WhatsApp account once you press send.

= Third-party service disclosure =

This plugin generates links to WhatsApp's click-to-chat endpoint (https://wa.me). When you click one of these links, your browser opens WhatsApp, operated by Meta Platforms, Inc. The plugin itself does not contact any external server and does not send any data to WhatsApp or anyone else. Use of WhatsApp is subject to its own terms:

* WhatsApp Terms of Service: https://www.whatsapp.com/legal/terms-of-service
* WhatsApp Privacy Policy: https://www.whatsapp.com/legal/privacy-policy

= Requirements =

* WooCommerce 7.0 or newer
* A phone with WhatsApp or WhatsApp Business installed (the merchant's phone)

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the zip via Plugins > Add New.
2. Activate the plugin (WooCommerce must be active).
3. Go to WooCommerce > Settings > WhatsApp Confirmation, set your default country code (Egypt is 20), and edit the message template if you like.
4. Open any Cash on Delivery order and click "Send WhatsApp confirmation".

== Frequently Asked Questions ==

= Does the plugin send messages automatically? =

No. Automatic sending requires the official WhatsApp Business Platform (Cloud API), which is a paid Meta product for most message types. The free plugin prepares the message and opens WhatsApp; you press send. An optional Pro add-on with Cloud API automation is planned separately.

= Which orders show the WhatsApp button? =

Orders paid with Cash on Delivery. Developers can change this with the `codwc_order_eligible` filter.

= Does it work with HPOS? =

Yes. The plugin declares compatibility with High-Performance Order Storage and also works with legacy order storage.

= Is my data sent anywhere? =

The plugin itself makes no external requests and stores nothing outside your site. When you click the WhatsApp button, your browser opens a wa.me link (WhatsApp, a service of Meta) that contains the order details in the message text: customer first name, order number, items, total and address. The customer phone number is part of the link. Nothing is sent until you click, and you can edit the message template in the settings. See WhatsApp's privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Screenshots ==

1. Order screen: send button, message preview, and confirm button.
2. WooCommerce settings tab.
3. Orders list WhatsApp column.

== Changelog ==

= 1.0.0 =
* First public release.
