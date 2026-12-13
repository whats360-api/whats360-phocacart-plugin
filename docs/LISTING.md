# Listing text — Whats360 Order Alerts for Phoca Cart

Copy-paste blocks for the directory pages. Nothing here is published automatically: paste a block into the page yourself, in the field the heading names.

| Block | Where it goes |
|---|---|
| Short description | The one-line summary a directory shows in search results and at the top of the page |
| Long description | The body of the listing page |
| Feature bullets | The feature list, under the long description |
| Directory fields | Version, licence, platform and links, for the submission form |

## English

### Short description

```text
WhatsApp order alerts for Phoca Cart on Joomla 6: every new order and every status change sent to the store owner's phone through your own Whats360 account, with your own template.
```

### Long description

```text
Whats360 Order Alerts sends a WhatsApp message to the store owner when an order is created in Phoca Cart or moves to another status.

Six moments, one switch each: created, confirmed, shipped, delivered, cancelled and refunded. On a fresh install only created is on, so a new store never messages about a moment its owner did not choose.

The message text is your own, with eight variables: order number, total, currency, customer name, customer phone, order status, tracking link and site name. A variable button above each message box inserts it at the cursor, and one box per moment and per language means an Arabic order takes the Arabic template.

The device is filled in for you: the **Get the device from your account** button reads your account's device list and writes the right instance id into the Device box, so the value the service needs is not typed by hand.

Two connection modes: **Direct API** with your account token and device, or **HookURL** with a receiving link you create in the dashboard.

A read-only message log shows every attempt and every time the plugin did not attempt, with counters for All, Sent, Failed, Unknown and Skipped, the HTTP code, the exact text and the service's own answer, and a Reason column that says why a row was skipped or failed.

The settings can be exported to a JSON file and imported back. The token and the AI key are written by name without their value, so a file moved to another site asks for the token again.

An AI drafts tab writes the message with your own Google Gemini key; it never sends and never saves.

The plugin reads the store's order events and never changes an order, a price, a status or customer data. It ships its own update server, so Joomla offers new versions like any other extension.

Requirements: Joomla 6 (tested on 6.2.2), Phoca Cart 6.1.9, PHP 8.1 or later, and a Whats360 account with a token and a connected device.
```

### Feature bullets

```text
* Six order moments with one switch each, created on by default
* Your own template with eight variables, one text per moment and per language
* Device filled from your account with one button, so the instance id is never copied by hand
* Two connection modes: Direct API (token and device) or HookURL
* Read-only message log with counters for All, Sent, Failed, Unknown and Skipped, the HTTP code, the exact text and the service's answer
* A Reason column that says why a row was skipped or failed, in words
* Settings export and import as a JSON file, with the token and the AI key left out
* AI drafts tab that writes the message with your own Google Gemini key and never sends
* Self-hosted update server, so Joomla shows new versions
* Joomla 6 only, built and tested on 6.2.2 with Phoca Cart 6.1.9
* GPL-2.0-or-later, free
```

### Directory fields

| Field | Value |
|---|---|
| Extension name | Whats360 Order Alerts for Phoca Cart |
| Element | `pkg_whats360_pc_alerts` |
| Version | 1.0.0 |
| Joomla | 6 |
| PHP | 8.1 or later |
| Store | Phoca Cart 6.1.9 |
| Licence | GNU GPL v2 or later |
| JED listing | 18368 — published, version 1.0.0, last updated 12 December 2026 |
| Support | https://whats360.live/user/tickets |

---

## العربية

### وصف قصير

```text
تنبيهات طلبات واتساب لفوكا كارت على جوملا 6: كل طلب جديد وكل تغيير حالة يصل إلى هاتف صاحب المتجر عبر حساب Whats360 الخاص بك، بقالبك أنت.
```

### وصف طويل

```text
ترسل الإضافة رسالة واتساب إلى صاحب المتجر عند إنشاء طلب في فوكا كارت أو عند انتقاله إلى حالة أخرى.

وست لحظات، لكل واحدة مفتاح: إنشاء، تأكيد، شحن، تسليم، إلغاء، استرجاع. وفي التثبيت الجديد تكون لحظة الإنشاء وحدها مفتوحة، فالمتجر الجديد لا يراسل عن لحظة لم يخترها صاحبها.

ونص الرسالة نصك أنت، وفيه ثمانية متغيرات: رقم الطلب والإجمالي والعملة واسم العميل وهاتف العميل وحالة الطلب ورابط التتبّع واسم الموقع. وزر المتغير فوق كل صندوق رسالة يُدخله عند المؤشر، وصندوق لكل لحظة ولكل لغة يعني أن الطلب العربي يأخذ القالب العربي.

والجهاز يُملأ عنك: زر **Get the device from your account** يقرأ قائمة أجهزة حسابك ويكتب معرّف المثيل الصحيح في حقل Device، فلا تُكتب القيمة التي تحتاجها الخدمة بيدك.

وطريقتان للاتصال: **Direct API** بتوكن حسابك والجهاز، أو **HookURL** برابط استقبال تنشئه في لوحة التحكم.

وسجل رسائل للقراءة فقط يعرض كل محاولة وكل مرة لم يحاول فيها البلجن، بعدّادات All وSent وFailed وUnknown وSkipped، وكود HTTP والنص بالضبط وردّ الخدمة نفسه، وعمود Reason يقول بالكلمات لماذا تُوجّه الصف أو فشل.

ويمكن تصدير الإعدادات إلى ملف JSON واستيرادها مرة أخرى. والتوكن ومفتاح الذكاء الاصطناعي يُكتبان بالاسم دون قيمتهما، فالملف المنقول إلى موقع آخر يطلب التوكن مرة أخرى.

وتبويب مسودات الذكاء الاصطناعي يكتب الرسالة بمفتاحك من Google Gemini، ولا يرسل ولا يحفظ.

والإضافة تقرأ أحداث طلبات المتجر ولا تغيّر طلبًا ولا سعرًا ولا حالة ولا بيانات عميل. وتعلن خادم تحديثات خاصًا بها، فتعرض جوملا الإصدارات الجديدة كأي امتداد آخر.

المتطلبات: جوملا 6 (تم الاختبار على 6.2.2)، وفوكا كارت 6.1.9، و PHP 8.1 أو أحدث، وحساب Whats360 بتوكن وجهاز متصل.
```

### نقاط المزايا

```text
* ست لحظات للطلب بمفتاح لكل واحدة، والإنشاء مفتوح افتراضيًا
* قالبك أنت بثمانية متغيرات، ونص لكل لحظة ولكل لغة
* الجهاز يُملأ من حسابك بزر واحد، فلا يُنسخ معرّف المثيل بيدك
* طريقتان للاتصال: Direct API (توكن وجهاز) أو HookURL
* سجل رسائل للقراءة فقط بعدّادات All وSent وFailed وUnknown وSkipped، وكود HTTP والنص بالضبط وردّ الخدمة
* عمود Reason يقول بالكلمات لماذا تُوجّه الصف أو فشل
* تصدير الإعدادات واستيرادها كملف JSON، مع استثناء التوكن ومفتاح الذكاء الاصطناعي
* تبويب مسودات ذكاء اصطناعي يكتب الرسالة بمفتاحك من Google Gemini ولا يرسل
* خادم تحديثات خاص، فتعرض جوملا الإصدارات الجديدة
* جوملا 6 وحدها، مبني ومختبَر على 6.2.2 مع فوكا كارت 6.1.9
* رخصة GPL-2.0-or-later، مجانية
```

### بيانات صفحة الدليل

| الحقل | القيمة |
|---|---|
| اسم الامتداد | Whats360 Order Alerts for Phoca Cart |
| العنصر | `pkg_whats360_pc_alerts` |
| الإصدار | 1.0.0 |
| جوملا | 6 |
| PHP | 8.1 أو أحدث |
| المتجر | فوكا كارت 6.1.9 |
| الرخصة | GNU GPL الإصدار 2 أو أحدث |
| صفحة JED | 18368 — منشورة، الإصدار 1.0.0، آخر تحديث 12 ديسمبر 2026 |
| الدعم | https://whats360.live/user/tickets |
