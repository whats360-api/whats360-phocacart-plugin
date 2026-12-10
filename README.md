# Whats360 Order Alerts for Phoca Cart

Order alerts for Phoca Cart stores on Joomla. When an order is created, or moves to another status, the plugin sends one WhatsApp message from your own Whats360 account to the numbers you choose. Every attempt, and every reason an attempt was not made, is written to a log screen inside Joomla with the HTTP code and the service's own answer.

- Current version: **1.0.0**, package `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip`, 163,045 bytes, SHA-256 `9e6f446d2b3668616227e2831ae24a63ee3406a08bccf47b6e6d491a2e2d3875`
- Licence: GNU General Public License v2 or later
- Requirements: **Joomla 6** (built and tested on Joomla 6.2.2) with **Phoca Cart 6.1.9**. Joomla 5 is not supported: the plugin has not been tested on a Joomla 5 site, and the update feed offers 1.0.0 to Joomla 6 only.
- Author: Whats360, https://whats360.live

## About

Website: https://whats360.live
Email: info@whats360.live
WhatsApp: +201030741766
Support: https://whats360.live/user/tickets

## Download

| Where to go | Address |
|---|---|
| Download the package | https://github.com/whats360-api/whats360-phocacart-plugin/releases/download/v1.0.0/pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip |
| Release notes | https://github.com/whats360-api/whats360-phocacart-plugin/releases/tag/v1.0.0 |
| Update feed (Joomla reads this itself) | https://whats360-api.github.io/whats360-phocacart-plugin/updates.xml |
| What changed | [CHANGELOG.md](CHANGELOG.md) |

The feed announces 1.0.0 and its download address is the release asset above, so a site that installs 1.0.0 updates itself from here.

**Not submitted to the Joomla Extensions Directory yet.** There is no JED listing for this package: the release above is the only place it is published.

## What the package installs

Seven entries: the package manifest `pkg_whats360_pc_alerts.xml`, `script.php`, `license.txt`, the package language file `en-GB.pkg_whats360_pc_alerts.sys.ini`, and three extensions:

| Extension | Type | Version | What it is |
|---|---|---|---|
| `plg_system_whats360pcc` | system plugin | 1.0.0 | The settings screen, the send path and the log table |
| `plg_system_whats360pcb` | Phoca Cart bridge | 1.0.0 | Listens to Phoca Cart order events and hands the order values to the system plugin |
| `com_whats360pc` | component | 1.0.0 | The **Message log** screen under Components |

## Setup note

Phoca Cart keeps the buyer's phone in a field that is switched off by default. Enable the `phone_1` field in Phoca Cart, and add `{customer_phone}` to Recipients if the customer is to receive the message; without that field there is no number for the placeholder to fill.
