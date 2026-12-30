=== Beamfar for MainWP ===
Contributors: corchesrares
Tags: mainwp, uptime monitor, website monitoring, downtime, client sites
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shows in MainWP Dashboard which client sites are up or down, checked from outside by Beamfar, since when, and the likely cause.

== Description ==

[Beamfar](https://beamfar.com/) is an external website monitoring service. It checks your client sites from more than one region, and says that a site is down when more than one region gets no valid answer, or one region alone when no other one can check. This add-on shows what it sees in MainWP Dashboard, where you manage your WordPress sites.

Install it on the WordPress that runs MainWP Dashboard, and only there. The child sites need nothing new.

**What you get in MainWP**

* A column "Beamfar" in Manage Sites: Up, Down since 14:05, Degraded, Not watched yet or Not known. Always a word and a mark, with a link to the site in Beamfar.
* A page under Add-ons: how many of your MainWP sites Beamfar watches, the open incidents, and the likely cause of each in words.
* A small box on MainWP's first page with the same count and the sites that are down.
* The list of the sites that Beamfar does not watch yet, all ticked, and a button that opens Beamfar's import screen with the ones you leave ticked. It shows how many fit your plan, and adds nothing before you confirm.

**What checks from outside add**

MainWP's built-in uptime check runs on the server of your Dashboard. Beamfar's checks run on other servers, so they go on when yours has trouble. They also read the certificate, the DNS records and the date when the domain ends, and next to an incident Beamfar marks what changed in the hour before: DNS, certificate, redirect, or a deploy that you reported.

**Plans of Beamfar**

New accounts start on the Free plan, with one site. The other plans, and how many sites each one holds, are on [the page of plans](https://beamfar.com/pricing). The add-on itself is complete on every plan: it locks nothing and shows no upgrade prompts.

== Installation ==

1. On the WordPress that runs MainWP Dashboard, open Plugins, Add New, install this add-on and activate it.
2. In MainWP, open Add-ons, then Beamfar for MainWP. Your sites are listed there. Leave ticked the ones that you want to watch and are allowed to check, and press Watch these sites in Beamfar.
3. Beamfar opens in a new tab. Sign in or create an account, look at the list and confirm it. If the list is gone after signing up, go back to MainWP and press the button again.
4. To see the states in MainWP: in Beamfar, open Settings, then API keys, and create a key with the read scope. Paste it on the add-on's page and press Test and save the key.

To keep the key out of the database, set it in wp-config.php instead, `define( 'BEAMFAR_MAINWP_API_KEY', 'bfk_...' );`, or in the environment variable of the same name, then press Test the key once. On a multisite network these two are not used, because every site of the network would share them.

== Frequently Asked Questions ==

= Do I need this add-on to watch my sites? =

No. Beamfar checks public sites from outside and needs nothing installed. The add-on saves you from typing the list and shows the result where you already work.

= Is it made or endorsed by MainWP? =

No. It is made by the Beamfar team. MainWP is the name of another company's product, and this add-on is not affiliated with it. For help with this add-on, ask us and not MainWP.

= Which key should I use? =

A key with the read scope. The add-on refuses a key that can do more. A read key can read every site of your Beamfar organisation, and every administrator of this WordPress could get to it, for example by running code on the site.

= Where is the key stored? =

In the options table of this WordPress, with autoload off, sealed with sodium under a key made from the secret keys in wp-config.php. That protects it in a leaked copy of the database, but not from someone who can run code on the site or read wp-config.php. If wp-config.php has no secret keys of its own, the page warns you. The key is never printed again or logged.

= Does it use the API requests of my plan? =

Yes, only while somebody has a page of MainWP open that shows the states, and at most once a minute: one request for every 100 sites in Beamfar, one more when something is down, and on the add-on's own page up to five for the likely causes. The API and MCP share these requests. If the month's requests are used up, the states say Not known until the count starts again.

= Why does a site say Not known? =

Because Beamfar could not be asked just now, or has no recent result. The add-on never shows an old answer as if it were new. Its page says what to do.

= I do not see the column in Manage Sites. Where is it? =

It appears once a key is tested, in MainWP's table mode; its grid mode has no columns. From then on MainWP decides for every person which columns to show: in Manage Sites, open the page settings (the gear at the top), tick Beamfar under Show columns and save. Somebody who opens that table for the very first time sees the column from the second time on.

= How does it match my sites? =

By host name, with or without www. A site in a folder, such as example.com/shop, takes the state of its host name. Sites without a public name, such as local addresses and IP addresses, are left out.

= What does deleting it remove? =

The saved key, the last answers and the notices. A key in wp-config.php or in the environment stays there. Revoke keys you no longer use in Beamfar.

= How do I report a security problem? =

Write to the contact address on https://beamfar.com/legal/imprint, not in the support forum.

== External services and privacy ==

This add-on relies on one external service, Beamfar (https://beamfar.com/), made by the authors of this add-on. Terms of service: https://beamfar.com/legal/terms. Privacy notice: https://beamfar.com/legal/privacy.

Nothing is sent before you press a button on the add-on's page. The address, https://app.beamfar.com, is fixed in the add-on, and only https is used.

* Test and save the key, or Test the key: one request that asks which organisation the key belongs to and what it may do.
* With a tested key: when an administrator opens a page of MainWP that shows the states, requests for the states of the sites in your Beamfar organisation, the open incidents and their likely causes. They carry the key in the Authorization header and the name and version of the add-on as the user agent (Beamfar-MainWP/1.0.0). They name none of your MainWP sites. Like any web request, they show the IP address of your server.
* Watch these sites in Beamfar: your browser opens Beamfar's import screen. The names you left ticked and three labels (from=mainwp, utm_source=mainwp, utm_medium=plugin) stand after the # of the link, a part that a browser sends to no server. The names stay in that browser tab until you press a button there: "Check the list first" sends them for a check and stores nothing, "Add sites" adds them to your account. If you create an account from there, the first name waits in the field for your first site and is added when you press its button "Start monitoring", and the two utm labels go with the sign-up, so that we know it came from this add-on.

Not sent: anything about your clients or visitors, user names, e-mail addresses, your other plugins, the versions of WordPress, PHP and MainWP, or anything else of the child sites. No tracking, no analytics, and no scripts, fonts or images from other sites.

== Screenshots ==

1. The Beamfar column in MainWP's table of sites (made-up example sites).
2. The page of the add-on: the open incidents with their likely cause, and the sites that are not watched yet (made-up example sites).
3. The box on MainWP's first page (made-up example sites).

== Changelog ==

= 1.0.0 =
* First release: the Beamfar column, page and box in MainWP Dashboard, and the list of sites for Beamfar's import screen.
