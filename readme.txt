=== FallDirekt ===
Contributors: darrelhozaifeh
Tags: law firm, lawyer, client intake, contact form, calculator
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows your law firm's FallDirekt entry on your WordPress site: floating button, button, inline intake or calculator.

== Description ==

[FallDirekt](https://falldirekt.de/fuer-kanzleien) lets people describe their legal matter once, upload their documents and
send it to your law firm in a structured form. This plugin puts your firm's own FallDirekt entry on your WordPress site
without copying any code:

* **Floating button** in the bottom corner of every page; a click opens a window with your firm's intake.
* **"FallDirekt" block** and the **shortcode** `[falldirekt]` for a button, the intake inside the page, or a calculator
  (traffic fines, severance pay, legal fees).
* **Set up in FallDirekt, shown as set up:** type, label and side of the button come from your firm's settings in FallDirekt
  ("Aus FallDirekt übernehmen", on by default). Changes made there reach your site automatically. You can switch this off
  and set the button in WordPress instead.
* **Your name and colour** come from the firm portal and stay up to date automatically.
* **One connection code** instead of code snippets: create it in the firm portal, paste it, click "Verbinden".

This plugin requires a FallDirekt account for your law firm with your own entry enabled. The plugin interface is in German,
because the service is available for law firms in Germany.

= Shortcodes =

* `[falldirekt]` – button that opens your intake
* `[falldirekt art="inline"]` – intake inside the page
* `[falldirekt art="rechner" rechner="bussgeld"]` – calculator (`bussgeld`, `abfindung` or `kosten`)

The settings page lists all variants with a copy button.

= Privacy =

* The plugin sets no cookies, stores nothing in your visitors' browsers and counts nothing.
* On pages with an entry, your visitors' browsers load a small script from falldirekt.de (without cookies and without
  sending the page address). Only when a visitor opens the intake does FallDirekt load it and set technically necessary
  cookies.
* The settings page shows a sample text for your privacy policy.

See "External services" below for every connection the plugin makes.

== External services ==

This plugin connects to FallDirekt (https://falldirekt.de), a service for law firms in Germany: people describe their legal
matter and send it to the firm. The plugin cannot work without this service. It makes exactly these connections:

1. **Connecting (once, when an administrator clicks "Verbinden" on Settings → FallDirekt).** Your WordPress server sends
   the connection code the administrator entered, your site address (`home_url`) and the plugin version to
   `https://falldirekt.de/api/einbetten/wordpress/verbinden`. FallDirekt answers with your firm's public name, colour and
   button display (type, label, side) and allows your site address to show your firm's entry.
2. **Refresh (WP-Cron, twice a day while connected; also when an administrator clicks "Jetzt aktualisieren" or opens the
   settings page after more than 12 hours).** Your WordPress server requests your firm's public name, colour and button
   display (type, label, side) from `https://falldirekt.de/api/einbetten/wordpress/kanzlei/<your firm's identifier>`. No data about your site or
   your visitors is sent apart from what every HTTP request contains (the server's IP address and a user agent naming the
   plugin version).
3. **Embed script (in your visitors' browsers, only on pages that show the floating button, the block or the shortcode).**
   The browser loads `https://falldirekt.de/einbetten/v1.js` without cookies and without a referrer. When a visitor clicks
   the button or the entry is shown inline, the browser loads your firm's intake from falldirekt.de in a window or frame.
   Whatever the visitor enters there is sent to FallDirekt and processed as described in the privacy notice.

The plugin itself sends no other data, sets no cookies and stores no visitor data.

* Terms of use: https://falldirekt.de/nutzungsbedingungen
* Privacy notice: https://falldirekt.de/datenschutz
* Provider: https://falldirekt.de/impressum

== Installation ==

1. In the FallDirekt firm portal, open "Eigener Einstieg" → "WordPress-Plugin".
2. Install the plugin: in WordPress go to Plugins → Add New Plugin, search for "FallDirekt", install and activate it.
   (Alternatively, click "Plugin herunterladen" in the firm portal and upload the file under Plugins → Add New Plugin →
   Upload Plugin; the connection code is then already filled in.)
3. In the firm portal, click "Verbindungscode erzeugen" and copy the code (valid for 30 minutes).
4. In WordPress, go to Settings → FallDirekt, paste the code and click "Verbinden".

Your site must be served over https. After connecting, the button appears the way it is set up for your firm in FallDirekt,
usually as a floating button on all pages. You can change this on the settings page.

== Frequently Asked Questions ==

= Do I need a FallDirekt account? =

Yes. The plugin shows your law firm's entry, so your firm needs an account in the FallDirekt firm portal with its own entry
enabled.

= The button does not appear. =

Check under "Darstellung aus FallDirekt" on the settings page which type is set up. A floating button appears on all pages;
a button or the inline intake appears where you add the "FallDirekt" block or the shortcode. If you set the button up in
WordPress yourself, check that "Auf allen Seiten zeigen" is enabled. If your site address changed, connect again with a new
code.

= A cookie banner covers the button. =

Increase the distance from the bottom edge. Cookie banners intentionally stay on top of the button.

= Does the plugin need a cookie consent? =

The plugin sets no cookies and loads the intake only after a click. Please check your own privacy policy; the settings page
contains a sample text.

= How do I disconnect? =

In the firm portal under "Eigener Einstieg" → "WordPress-Plugin" → "Verbindung trennen". In WordPress, "Verbindung in
WordPress entfernen" only removes the display. Deleting the plugin removes all of its settings.

== Screenshots ==

1. Settings page before connecting: three steps, paste the connection code and click "Verbinden".
2. Settings page when connected: status, floating button with live preview, block and shortcodes to copy.
3. The floating button on a law firm's website.
4. The intake window that opens after a click.
5. The "FallDirekt" block in the block editor.

== Changelog ==

= 1.2.0 =
* The button follows your firm's settings in FallDirekt: type (floating or in the page), label and side. New option "Aus FallDirekt übernehmen (empfohlen)", on by default.
* Labels from FallDirekt, including alternating labels, as in the code from the firm portal.
* Refresh twice a day instead of daily, plus "Jetzt aktualisieren" on the settings page.
* Existing sites keep their own button settings if they changed them in WordPress; unchanged sites switch to the settings from FallDirekt.

= 1.1.2 =
* Settings page wording: the floating button is now called „Schaltfläche am Bildschirmrand“, as in the FallDirekt portal.

= 1.1.1 =
* The button shows your firm's colour right away instead of switching from petrol after loading.

= 1.1.0 =
* Clearer settings page: three steps to connect, status at a glance, live preview of the floating button, block and shortcode with copy buttons.

= 1.0.0 =
* First release: connect with a code, floating button, block and shortcode, daily refresh of name and colour.

== Upgrade Notice ==

= 1.2.0 =
The button now follows your firm's settings in FallDirekt. If you changed it in WordPress, your settings stay.

= 1.1.2 =
Wording only. No changes to your website's output.

= 1.1.1 =
The button shows your firm's colour right away.

= 1.1.0 =
Clearer settings page with live preview and copy buttons. No changes to your website's output.
