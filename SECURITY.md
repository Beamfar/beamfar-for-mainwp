# Security

This repository holds a WordPress plugin for the site that runs MainWP Dashboard: PHP, one style sheet and one script, no library and nothing loaded from elsewhere.

## Report a weakness

Write to security@beamfar.com about a weakness here, in our servers or on our website. Please do not open a public issue for it. Say what you found, where, and the steps that show it again. English and Romanian are fine.

Test on your own WordPress, with your own account and your own websites only, and do not put load on our servers.

## What the add-on does with your key

- It takes a key with the read scope and refuses one that can do more. A read key can read every site of your Beamfar organisation.
- It keeps the key sealed with sodium, under a key made from the secret keys in `wp-config.php`, or leaves it in `wp-config.php` if you set it there. That protects a leaked copy of the database. It does not protect a WordPress on which somebody else can run code.
- It asks one address, `https://app.beamfar.com`, over https, and only after an administrator pressed a button on its page.
- Names and texts that come back from the server are escaped wherever they are shown.

Revoke a key that you no longer use in Beamfar, under Settings, API keys.
