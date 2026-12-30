# Beamfar for MainWP

Shows in MainWP Dashboard which of your client sites are up or down, as seen from outside your own server, since when, and the likely cause.

![The Beamfar column in MainWP's table of sites, with made-up example sites](screenshots/screenshot-1.png)

MainWP's own uptime check runs on the server of your Dashboard. When that server has trouble, its checks stop with it. [Beamfar](https://beamfar.com/) checks from other servers, in more than one region, and says that a site is down when more than one region gets no valid answer, or one region alone when no other one can check. This add-on puts the answer where you already work.

## What you get in MainWP

- **A column in Manage Sites**: Up, Down since 14:05, Degraded, Not watched yet or Not known, each with a link to the site in Beamfar.
- **A page under Add-ons**: how many of your sites are watched, the open incidents, and the likely cause of each in words.
- **A box on MainWP's first page** with the same count and the sites that are down.
- **The list of the sites that nobody watches from outside yet**, all ticked. A button opens Beamfar's import screen with the ones you leave ticked; nothing is added before you confirm.

The child sites need nothing new. When the add-on could not ask, it says Not known, never Up.

## Install

1. Download `beamfar-for-mainwp-1.0.0.zip` from [Releases](https://github.com/Beamfar/beamfar-for-mainwp/releases).
2. On the WordPress that runs MainWP Dashboard, open **Plugins**, **Add New**, **Upload Plugin**, choose the file and activate it. Only there: not on the child sites.
3. In MainWP, open **Add-ons**, then **Beamfar for MainWP**. Leave ticked the sites that you want to watch and are allowed to check, and press **Watch these sites in Beamfar**.
4. To see the states in MainWP: in Beamfar, open **Settings**, **API keys**, create a key with the read scope, paste it on the add-on's page and press **Test and save the key**.

WordPress does not update an add-on that was uploaded by hand: watch this repository for releases if you want to hear about a new one.

Needs WordPress 6.5, PHP 7.4 and MainWP Dashboard. Tested in WordPress 7.2 with MainWP Dashboard 6.5.4.

## What it costs

The add-on is free and complete on every plan of Beamfar. New accounts start on the Free plan, with one site; the other plans, and how many sites each one holds, are on [the page of plans](https://beamfar.com/pricing).

## What it sends, and to whom

Nothing before you press a button on its page, and then only to `https://app.beamfar.com`, over https:

- your read key and the question for the states of the sites in your Beamfar organisation, when an administrator opens a page of MainWP that shows them;
- the names you left ticked, after you press **Watch these sites in Beamfar**. They stand after the `#` of the link, a part that a browser sends to no server, and reach us once you press a button there.

It sends nothing about your clients or visitors, no user names, no other plugins, no versions. It loads nothing from other sites and has no analytics. The full list is in [readme.txt](beamfar-for-mainwp/readme.txt); our notice is at https://beamfar.com/legal/privacy.

The key is stored sealed (sodium), or stays in `wp-config.php` if you set it there. Anybody who can run code on that WordPress can reach it, so the add-on refuses a key that can do more than read.

## Help, and security reports

Questions: [open an issue](https://github.com/Beamfar/beamfar-for-mainwp/issues) or write to contact@beamfar.com. For a security problem, write to that address instead of opening an issue.

Made by the team behind Beamfar. Not affiliated with MainWP; please ask us, not them, for help with this add-on.

Licence: GPL-2.0-or-later.
