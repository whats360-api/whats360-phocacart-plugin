# Whats360 Order Alerts for Phoca Cart — user guide

A Joomla plugin that sends a WhatsApp message from your own Whats360 account when a Phoca Cart order is created or when its status changes, and writes every attempt, and every reason it did not attempt, to a log screen inside Joomla, with the HTTP code and the service's own answer.

Version **1.0.0** · Joomla 6 (tested on 6.2.2) with Phoca Cart 6.1.9 · GNU GPL version 2 or later licence.

## 1. What the plugin does and who it is for

The plugin sends one WhatsApp message to the numbers you choose when the store creates an order or moves it to another status. It reads Phoca Cart order events and changes no order, no price, no status and no customer data.

The package installs four things together and removes them together: the package itself, the system plugin, the Phoca Cart bridge, and the component.

| Extension | Type | Version | What it is |
|---|---|---|---|
| `plg_system_whats360pcc` | system plugin | 1.0.0 | The settings screen, the send path and the log table |
| `plg_system_whats360pcb` | Phoca Cart bridge | 1.0.0 | Listens to Phoca Cart order events and hands the order values to the system plugin |
| `com_whats360pc` | component | 1.0.0 | The **Message log** screen under Components |

## 2. Requirements

| Requirement | Value |
|---|---|
| Joomla | Joomla 6. Built and tested on 6.2.2. Joomla 5 is not supported: the plugin has not been tested on a Joomla 5 site, and the update file offers 1.0.0 to Joomla 6 only |
| Phoca Cart | 6.1.9 |
| PHP | 8.1 or later |
| Whats360 account | The token and the device (its `instance id`) |
| Permission | A Joomla administrator who can install extensions and enable plugins |
| Server | HTTPS egress to `whats360.live` allowed |

## 3. Install

1. In the Joomla administrator open **System**, then **Install**, then **Extensions**.
2. On the **Upload Package File** tab drag `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip` into the box, or press **Browse for file** and choose it.
3. Wait for the success message. If an upload error appears, read it before trying again: the usual cause is an upload size limit below the file size, and the package itself is small (about 160 KB).
4. Open **Extensions**, then **Manage**, type `whats360` in the search box, and make sure the three extensions are there at version 1.0.0.

| Extension | Type | Version | What it is |
|---|---|---|---|
| `plg_system_whats360pcc` | system plugin | 1.0.0 | The settings screen, the send path and the log table |
| `plg_system_whats360pcb` | Phoca Cart bridge | 1.0.0 | Listens to Phoca Cart order events and hands the order values to the system plugin |
| `com_whats360pc` | component | 1.0.0 | The **Message log** screen under Components |

5. Open **System**, then **Manage**, then **Plugins**, find **Whats360 Order Alerts for Phoca Cart - system** and make sure its state is **Enabled**.

Remove the package, not the three extensions one by one, so the log table and the settings are deleted in one step.

## 4. Connect WhatsApp step by step

Two values come from the Whats360 dashboard and are pasted into the **Plugin** tab: the API token and the device.

1. **The token.** In the Whats360 dashboard open **Access Token** (API) and press the copy icon next to the token. This token is the sending key in your account: do not share it, and do not paste it into a screenshot or a support ticket.
2. **The device.** On the devices screen, the value the plugin needs is the device's **instance id**, not the display name next to the messages in the dashboard. In 1.0.0 you do not copy it by hand: the **Get the device from your account** button on the Plugin tab reads the device list from your account and writes the right instance id into the **Device** field. With one connected device it fills it and says `Device status: connected`, and with more than one it asks you to choose instead of choosing for you.
3. Paste the token into **API token**, press **Get the device from your account**, then **Save**.

A device whose status is not connected cannot send. Wake it from the dashboard first.

## 5. Every setting and what it changes

| Field | What it does | Default |
|---|---|---|
| Service address | The messaging service address. Leave it as it is unless support gave you another one | `https://whats360.live/api/v1` |
| How messages leave this site | **Direct API** sends with the token and the device. **HookURL** sends through an internal webhook you created in the Whats360 dashboard | Direct API |
| HookURL | The webhook address, in HookURL mode only | Empty |
| HookURL secret (optional) | The webhook secret, in HookURL mode only. Leave it empty to keep the saved one | Empty |
| API token | Your account token, stored hidden. The field stays empty after saving and the line under it says a value is saved | Empty |
| Device | The instance id of the device that sends the message | Empty |
| Recipients | Who receives the message: one number per line or numbers separated by commas, with the country code and no leading zero. At least one number is required, otherwise every event is skipped and the log says why | Empty |
| Last attempt | A short read of the newest row in the log, read-only. Before the first order it says `Nothing has been logged yet` | Read-only |
| Send when an order is created / confirmed / shipped / delivered / cancelled / refunded | One switch per order moment. Every switch that is on means another message for every order that reaches that status | Creation on, the other five off |
| Send a test and show the answer | Sends one real message to the first number in **Recipients** and shows the service's answer as it came. It counts on your account like any message, so use it while you set things up | Button |

The **Settings file** tab exports the settings to a JSON file and imports them again. The token and the AI key are written into the file by name without their value, so a file moved to another site needs the token entered again. A file this plugin did not write, or one that is not JSON, is refused with a clear message.

## 6. Templates, variables and the customer's number

The **Templates** tab holds the message text. **Languages** is the list of language codes the store is written in, separated by commas, such as `en-GB,ar-EG`; leave it empty for a single-language store. Under each event there is a message box for each language, and the plugin sends the order's language. A box left empty falls back to the text built into the package for that event, so you do not have to write a template for every event.

Press a variable button above the message box to insert it at the cursor:

| Variable | What it becomes |
|---|---|
| `{order_number}` | The order number in the store |
| `{order_total}` and `{order_currency}` | The order total and its currency |
| `{customer_name}` | The customer's name as it is on the order |
| `{customer_phone}` | The customer's phone number, when the order carries one |
| `{order_status}` | The order's current status |
| `{tracking_link}` | The order's tracking link, when the store stores one |
| `{site_name}` | The site name from the Joomla settings |

A variable with no value is removed from the message and the rest of the text is sent as it is: the line that held an empty `{customer_phone}` disappears, and the message reaches the recipients set in the settings.

### The customer's own number

Phoca Cart ships the buyer's phone field switched off, so a default store asks for no number and the order is saved without one. Two steps, in this order, are needed before a message can reach the customer:

1. In Phoca Cart open **Form Fields** and turn on the `phone_1` field.
2. On the **Plugin** tab add `{customer_phone}` to **Recipients**.

One step without the other is not enough. The plugin does not change a Phoca Cart setting itself; turning the field on is something you do by hand.

## 7. The log

**Components**, then **Whats360 Order Alerts for Phoca Cart**, then **Message log**. The screen is read-only and shows every attempt and every time the plugin did not attempt, newest first, with All, Sent, Failed, Unknown and Skipped counters.

| Column | What it means |
|---|---|
| Event | The event that arrived from Phoca Cart, such as `order_created` |
| Order | The order number in the store |
| Recipient | The number the message went to, in the form `...@s.whatsapp.net` |
| Status | `sent` (it left), or `failed` (the service refused it), or `unknown` (no clear answer), or `skipped` (it never attempted, and the Reason column says why) |
| HTTP | The service's answer code. 200 means the message was accepted |
| Message | The text that was sent |
| Reason | Why the row was skipped or why the attempt failed, in words |
| Their answer | The service's own answer as it came back |

## 8. Test before going live

1. Press **Send a test and show the answer** on the Plugin tab, and read the service's answer as it came.
2. Place a real order in the store with the matching event switched on.
3. Open the log screen and read the newest row: it should be `sent` with code 200.
4. If nothing arrived, read **Status**, **Reason** and **Their answer** before changing any setting.

The test counts on your account like any message sent.

## 9. Troubleshooting

Start from the log screen: **Status**, **Reason** and **Their answer** say where the problem is.

| What you see | What it means | What to do |
|---|---|---|
| A `skipped` row whose reason is "the device is empty" | No device saved in the settings | Open the **Plugin** tab, press **Get the device from your account**, and save |
| A `skipped` row whose reason is that the recipient is empty | **Recipients** is empty, or the order has no phone number and `{customer_phone}` is the only recipient | Add a fixed number in **Recipients**, and turn the phone field on if you want the customer's number |
| `failed` with HTTP code 400 and `invalid token` | The token is not accepted, usually because it is old or was recreated in the dashboard | Copy the current token from **Access Token**, paste it, and save |
| `failed` with HTTP code 400 and `instance not found` | The device field holds the display name from the dashboard instead of the instance id | Clear the **Device** field and use the button instead of typing |
| `failed` with no connection to the service | The server cannot reach `whats360.live` | Ask your host to allow HTTPS egress, or press the test button and read the error |

## 10. FAQ

**Does the plugin change anything in Phoca Cart?**
No. It reads order events and their values, and changes no order, no price, no status and no customer data. The only thing that changes in Phoca Cart is what you change if you turn the phone field on.

**Does the message go to the customer or to me?**
To the recipients in the settings. The customer receives it only if the store collected a number and `{customer_phone}` was added to **Recipients**.

**Is the token shown on the screen again?**
No. It is stored hidden and the field stays empty after saving. If it is lost, create a new token in the dashboard and paste the new one.

**Do I need Google keys?**
No, unless you want the AI drafts on the **AI drafts** tab. Sending does not need them.

**Does it work on Joomla 5?**
The package is built for Joomla 6, and what was actually tested is 6.2.2. Joomla 5 was not tested, so Joomla 6 is what is supported until it is tested.

**Does it work with VirtueMart or HikaShop?**
No. This is the Phoca Cart plugin and it reads Phoca Cart events only. Other stores have separate packages under the same product name.

**What happens if the service is down when an order arrives?**
The order is saved in the store as usual and the plugin writes a `failed` row with the reason. There is no automatic retry of a failed message: use the test button or send the message from the Whats360 dashboard.

**How do I empty the log?**
The log is read-only. Export the settings, then remove the package and install it again: the table is deleted with the removal.

## 11. Notes on this release

- Version **1.0.0**, package `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip`, 163,045 bytes.
- The update server the package declares: https://whats360-api.github.io/whats360-phocacart-plugin/updates.xml, and it announces 1.0.0 with `targetplatform` `[6]\.[0-9]+`.
- JED record 18368 is published: https://extensions.joomla.org/extension/extension-specific/phoca-cart-extensions/whats360-order-alerts-for-phoca-cart/, and the version shown there is 1.0.0, last updated 12 December 2026 (from the JED account on 13 December 2026).
- Known in 1.0.0: Phoca Cart keeps the buyer's phone in the `phone_1` field, which is off by default, and it must be turned on and `{customer_phone}` added to Recipients before the customer's number is available to a message.

## 12. Support and licence

- Product page: https://affiegy.com/whats360-plugins/joomla-phoca/
- Video playlist: https://www.youtube.com/playlist?list=PLedpZ9SJhPBI
- YouTube channel: https://www.youtube.com/@Whats360live
- Account and dashboard: https://whats360.live/user/
- Support ticket: https://whats360.live/user/tickets
- Email: info@whats360.live
- WhatsApp: 201030741766

Licence: GNU General Public License version 2 or later. The full text is in `LICENSE`, and the package ships its copy as `license.txt`. The plugin itself is free; what is charged is the WhatsApp messages sent from your own Whats360 account.
