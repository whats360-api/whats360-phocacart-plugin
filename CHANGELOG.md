# Changelog

All notable changes to Whats360 Order Alerts for Phoca Cart.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package follows [Semantic Versioning](https://semver.org/).

## [1.0.0] - December 10, 2026

First release of the Phoca Cart package.

### Added
- A package that installs three extensions together and removes them together: the system plugin `plg_system_whats360pcc`, the Phoca Cart bridge `plg_system_whats360pcb` and the component `com_whats360pc`.
- A settings screen with the send path, the test button and the log table.
- The bridge that listens to Phoca Cart order events and hands the order values to the system plugin.
- The **Message log** component under Components: every attempt, and every reason an attempt was not made, with the HTTP code and the service's own answer.
- A Joomla update server, `https://whats360-api.github.io/whats360-phocacart-plugin/updates.xml`, so a new version arrives under **System**, **Update**, **Extensions** like any other Joomla extension. The feed serves 1.0.0 today.

### Package
- File `pkg_whats360_pc_alerts-1.0.0-46dd2fd6.zip`, 163,045 bytes, SHA-256 `9e6f446d2b3668616227e2831ae24a63ee3406a08bccf47b6e6d491a2e2d3875`.
- Seven entries: the package manifest, `script.php`, `license.txt`, the package language file and the three extension archives, each at 1.0.0.
- Published as GitHub Release v1.0.0, https://github.com/whats360-api/whats360-phocacart-plugin/releases/tag/v1.0.0, not a draft and not a pre-release.
- Not submitted to the Joomla Extensions Directory.

### Known at 1.0.0
- Phoca Cart keeps the buyer's phone in the `phone_1` field, which is off by default. It has to be enabled, and `{customer_phone}` added to Recipients, before the customer's number is available to a message.
