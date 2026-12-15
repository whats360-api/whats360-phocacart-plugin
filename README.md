# Whats360 Order Alerts for Phoca Cart

Order alerts for Phoca Cart stores on Joomla. When an order is created, or moves to another status, the plugin sends one WhatsApp message from your own Whats360 account to the numbers you choose. Every attempt, and every reason an attempt was not made, is written to a log screen inside Joomla with the HTTP code and the service's own answer.

- Current version: **1.0.0**, package `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip`, 163,045 bytes, SHA-256 `9e6f446d2b3668616227e2831ae24a63ee3406a08bccf47b6e6d491a2e2d3875`
- Licence: GNU General Public License v2 or later
- Requirements: **Joomla 6** (built and tested on Joomla 6.2.2) with **Phoca Cart 6.1.9**. Joomla 5 is not supported: the plugin has not been tested on a Joomla 5 site, and the update feed offers 1.0.0 to Joomla 6 only.
- Author: Whats360, https://whats360.live

## About

Product page: https://affiegy.com/whats360-plugins/joomla-phoca/
Website: https://whats360.live
Email: info@whats360.live
WhatsApp: +201030741766
Support: https://whats360.live/user/tickets

## Screenshots

These are screenshots of the shipped plugin on a Joomla 6.2.2 site with Phoca Cart 6.1.9, taken from the Arabic user guide in [docs/](docs/Whats360-Order-Alerts-for-PhocaCart-1.0.0-ar.pdf). Nothing in them is a mockup.

**The Plugin tab: the settings screen**

![The Plugin tab of Whats360 Order Alerts for Phoca Cart](docs/screenshots/plugin-tab.png)

**The Templates tab: one message per event and per language**

![The Templates tab](docs/screenshots/templates-tab.png)

**The Message log screen: every attempt, and every reason it did not attempt**

![The Message log screen](docs/screenshots/message-log.png)

## Download

| Where to go | Address |
|---|---|
| Download the package | https://github.com/whats360-api/whats360-phocacart-plugin/releases/download/v1.0.0/pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip |
| Release notes | https://github.com/whats360-api/whats360-phocacart-plugin/releases/tag/v1.0.0 |
| Update feed (Joomla reads this itself) | https://whats360-api.github.io/whats360-phocacart-plugin/updates.xml |
| What changed | [CHANGELOG.md](CHANGELOG.md) |
| Arabic user guide, 23 pages | [docs/Whats360-Order-Alerts-for-PhocaCart-1.0.0-ar.pdf](docs/Whats360-Order-Alerts-for-PhocaCart-1.0.0-ar.pdf) |
| Arabic user guide, editable text | [docs/ar/GUIDE.md](docs/ar/GUIDE.md) |
| English user guide, editable text | [docs/en/GUIDE.md](docs/en/GUIDE.md) |
| JED listing text, English and العربية | [docs/LISTING.md](docs/LISTING.md) |

The feed announces 1.0.0 and its download address is the release asset above, so a site that installs 1.0.0 updates itself from here.

**Joomla Extensions Directory listing 18368** - published: https://extensions.joomla.org/extension/extension-specific/phoca-cart-extensions/whats360-order-alerts-for-phoca-cart/ . The listing carries version 1.0.0 and shows last updated 12 December 2026, read from the JED account on 13 December 2026.

## Source code

The plugin source lives in this repository under [`src/`](src/), not only inside the release ZIP:

| Path | What it is |
|---|---|
| `src/pkg_whats360_pc_alerts.xml` | The package manifest: version, the three extensions, the language file and the update server |
| `src/script.php` | The package install, update and uninstall script |
| `src/language/` | The package language file |
| `src/plg_system_whats360pcc/` | The system plugin: settings screen, send path, AI button, log table |
| `src/plg_system_whats360pcb/` | The Phoca Cart bridge |
| `src/com_whats360pc/` | The Message log component |

These files are the contents of the published package, unpacked one level so they can be read and diffed. Every file matches the 1.0.0 release byte for byte: 56 files compared by SHA-256, no differences. The package itself is the release asset `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip`, 163,045 bytes, SHA-256 `9e6f446d2b3668616227e2831ae24a63ee3406a08bccf47b6e6d491a2e2d3875`.

## Install

The package installs four things at once and removes them together: the package itself, the system plugin, the Phoca Cart bridge and the component.

1. In the Joomla administrator open **System**, **Install**, **Extensions**.
2. On the **Upload Package File** tab, drag `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip` into the box or press **Browse for file** and choose it.
3. Wait for the success message. If an upload error appears, read it before trying again: the usual cause is an upload size limit below the file size, and the package itself is small (about 160 KB).
4. Open **Extensions**, **Manage**, type `whats360` in the search box, and check that all three extensions are there at version 1.0.0:

| Extension | Type | Version | What it is |
|---|---|---|---|
| `plg_system_whats360pcc` | system plugin | 1.0.0 | The settings screen, the send path and the log table |
| `plg_system_whats360pcb` | Phoca Cart bridge | 1.0.0 | Listens to Phoca Cart order events and hands the order values to the system plugin |
| `com_whats360pc` | component | 1.0.0 | The **Message log** screen under Components |

5. Open **System**, **Manage**, **Plugins**, find **Whats360 Order Alerts for Phoca Cart - system** and make sure its status is **Enabled**.

Uninstall the package, not the three extensions one by one, so the log table and the settings are removed in one step.

## Connect the plugin to your Whats360 account

Two values come from your Whats360 dashboard and are pasted on the **Plugin** tab: the API token and the device.

1. **The token.** In the Whats360 dashboard open **Access Token** (API) and press the copy icon beside the token. This token is the sending key of your account: do not share it, and do not paste it into a screenshot or a support ticket.
2. **The device.** On the devices screen, the value the plugin needs is the device's **instance id**, not the name shown beside messages in the dashboard. In 1.0.0 you do not have to copy it by hand: the **Get the device from your account** button on the Plugin tab reads the device list from your account and writes the right instance id into the **Device** box. With one connected device it fills it in and reports `Device status: connected`; with more than one it asks you to choose rather than picking for you.
3. Paste the token into **API token**, press **Get the device from your account**, then **Save**.

A device whose status is not connected cannot send. Wake it from the dashboard first.

## Settings on the Plugin tab

| Field | What it does | Default |
|---|---|---|
| Service address | The address of the messaging service. Leave it as it is unless support gives you another one. | `https://whats360.live/api/v1` |
| How messages leave this site | **Direct API** sends with the token and device. **HookURL** sends through an Incoming webhook created in the Whats360 dashboard. | Direct API |
| HookURL | The webhook address, only in HookURL mode. | empty |
| HookURL secret (optional) | The webhook's secret, only in HookURL mode. Leave empty to keep the saved one. | empty |
| API token | The token of your account, stored hidden. The box stays empty after saving and the line under it says a value is saved. | empty |
| Device | The instance id of the device that sends the message. | empty |
| Recipients | Who receives the message: one number per line or separated by commas, with the country code and without a leading zero. At least one number is required, or every event is skipped and the log says why. | empty |
| Last attempt | A short reading of the newest log row, read only. Before the first order it says `Nothing has been logged yet`. | read only |
| Send when an order is created / confirmed / shipped / delivered / cancelled / refunded | One switch per order moment. Each switch that is on means one more message per order that reaches that status. | Created on, the other five off |
| Send a test and show the answer | Sends one real message to the first number in **Recipients** and shows the service's answer as it came. It is charged to your account like any message, so use it while setting up. | button |

The **Settings file** tab exports the settings to a JSON file and imports them back. The token and the AI key are written in the file by name without their value, so a file moved to another site needs the token entered again. A file this plugin did not write, or one that is not JSON, is refused with a clear message.

## Templates, variables and the customer's phone

The **Templates** tab holds the message text. **Languages** is the list of language codes the store writes in, separated by commas, for example `en-GB,ar-EG`; leave it empty for a single-language store. Under each event there is one message box per language, and the plugin sends the language the order was placed in. A box left empty falls back to the built-in text for that event inside the package, so you do not have to write a template for every event.

Press a variable button above a message box to insert it at the cursor:

| Variable | What it becomes |
|---|---|
| `{order_number}` | The order number in the store. |
| `{order_total}` and `{order_currency}` | The order total and its currency. |
| `{customer_name}` | The customer's name as it is on the order. |
| `{customer_phone}` | The customer's phone number, if the order carries one. |
| `{order_status}` | The order's current status. |
| `{tracking_link}` | The order's tracking link, if the store has one. |
| `{site_name}` | The site name from the Joomla configuration. |

A variable with no value is removed from the message and the rest of the text is sent as it is: a line that held only an empty `{customer_phone}` disappears, and the message still reaches the recipients set in the settings.

**The customer's own number.** Phoca Cart ships the buyer's phone field switched off, so a default store never asks for a number and the order is saved without one. Two steps, in this order, are needed before a message can go to the customer:

1. In Phoca Cart open **Form Fields** and enable the `phone_1` field.
2. On the plugin's **Plugin** tab add `{customer_phone}` to **Recipients**.

One step without the other is not enough. The plugin never changes a Phoca Cart setting itself; enabling the field is something you do by hand.

## The Message log

**Components**, **Whats360 Order Alerts for Phoca Cart**, **Message log**. The screen is read only and lists every attempt the plugin made and every time it did not attempt, newest first, with counters for All, Sent, Failed, Unknown and Skipped.

| Column | What it means |
|---|---|
| Event | The event that arrived from Phoca Cart, for example `order_created`. |
| Order | The order number inside the store. |
| Recipient | The number the message went to, in its `...@s.whatsapp.net` form. |
| Status | `sent` (it went), `failed` (the service refused it), `unknown` (no clear answer), `skipped` (it was never attempted, and the Reason column says why). |
| HTTP | The service's response code. 200 means the message was accepted. |
| Message | The text that was sent. |
| Reason | Why the row was skipped or why the attempt failed, in words. |
| Their answer | The service's own answer, as it came back. |

## Troubleshooting

Start at the log screen: **Status**, **Reason** and **Their answer** say where the problem is.

| What you see | What it means | What to do |
|---|---|---|
| A `skipped` row, reason "the device is empty" | No device is saved in the settings. | Open the **Plugin** tab, press **Get the device from your account**, save. |
| A `skipped` row, reason that the recipient is empty | **Recipients** is empty, or the order has no phone number and `{customer_phone}` is the only recipient. | Add a fixed number in **Recipients**, and enable the phone field if the customer's number is wanted. |
| `failed` with HTTP 400 and `invalid token` | The token is not accepted, usually because it is old or was regenerated in the dashboard. | Copy the current token from **Access Token**, paste it, save. |
| `failed` with HTTP 400 and `instance not found` | The device box holds the name shown in the dashboard instead of the instance id. | Clear the **Device** box and use the button instead of typing. |
| `failed` with no connection to the service | The server cannot reach `whats360.live`. | Ask your host to allow outbound HTTPS, or press the test button and read the error. |

## FAQ

**Does the plugin change anything in Phoca Cart?** No. It reads order events and order values, and never changes an order, a price, a status or customer data. The only thing that changes in Phoca Cart is what you change yourself if you enable the phone field.

**Does the message go to the customer or to me?** To the recipients in the settings. The customer receives it only if the store collected a number and `{customer_phone}` was added to **Recipients**.

**Is the token shown on the screen again?** No. It is stored hidden and the box stays empty after saving. If it is lost, create a new token in the dashboard and paste the new one.

**Do I need Google keys?** No, unless you want the AI drafts on the **AI drafts** tab. Sending does not need them.

**Does it work on Joomla 5?** The package is built for Joomla 6, and what was actually tested is 6.2.2. Joomla 5 has not been tested, so Joomla 6 is what is supported until it is.

**Does it work with VirtueMart or HikaShop?** No. This is a Phoca Cart plugin and it reads Phoca Cart events only. The other stores have separate packages under the same product name.

**What happens if the service is down when an order arrives?** The order is saved normally in the store and the plugin writes a `failed` row with the reason. There is no automatic retry for a failed message: use the test button or send the message from the Whats360 dashboard.

**How do I empty the log?** The log is read only. Export the settings, uninstall the package and install it again: the table is removed with the uninstall.

## Update feed

The package manifest declares https://whats360-api.github.io/whats360-phocacart-plugin/updates.xml as its update server. The file is served by GitHub Pages from this repository's `main` branch, and it announces 1.0.0 with `targetplatform` `[6]\.[0-9]+`, so a Joomla 6 site that installs 1.0.0 is offered later versions under **System**, **Update**, **Extensions** like any other extension.

## Licence

GNU General Public License, version 2 or later. The full text is in [LICENSE](LICENSE), and the package ships its own copy as `license.txt`. The plugin itself is free; what is charged is the WhatsApp messages sent from your Whats360 account.

## Support

- Product page: https://affiegy.com/whats360-plugins/joomla-phoca/
- Video walkthroughs, playlist: https://www.youtube.com/playlist?list=PLedpZ9SJhPBI
- YouTube channel: https://www.youtube.com/@Whats360live
- Account and dashboard: https://whats360.live/user/
- Open a ticket: https://whats360.live/user/tickets
- Email: info@whats360.live
- WhatsApp: 201030741766

## Contact / التواصل

- Whats360 business WhatsApp: **+201030741766**
- WhatsApp link: **https://wa.me/201030741766**
