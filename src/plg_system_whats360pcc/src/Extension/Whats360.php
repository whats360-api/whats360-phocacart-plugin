<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  plg_system_whats360pcc
 *
 * @copyright   (C) 2026 Whats360
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * This program is free software: you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 2 of the License, or (at your option) any later
 * version. It is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR
 * A PARTICULAR PURPOSE. See LICENSE.txt in this package, or
 * <https://www.gnu.org/licenses/old-licenses/gpl-2.0.html>, for the full text.
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Whats360\Plugin\System\Whats360Pcc\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Whats360\Plugin\System\Whats360Pcc\Admin\Tab\Whats360Tab;
use Whats360\Plugin\System\Whats360Pcc\Admin\TabRegistry;
use Whats360\Plugin\System\Whats360Pcc\Service\Ai;
use Whats360\Plugin\System\Whats360Pcc\Service\Api;
use Whats360\Plugin\System\Whats360Pcc\Service\Campaigns;
use Whats360\Plugin\System\Whats360Pcc\Service\Recipients;
use Whats360\Plugin\System\Whats360Pcc\Service\SettingsFile;
use Whats360\Plugin\System\Whats360Pcc\Service\Sender;
use Whats360\Plugin\System\Whats360Pcc\Service\Template;

/**
 * Sends a chat message to the shop owner when a shop creates an order, or moves
 * one to another status, through the Whats360 messaging service.
 *
 * It owns the settings, the screens, the send path and the log, and it accepts
 * one plain event from any store bridge: onWhats360PcOrderAlert. It never changes
 * an order, a price or a status, and it never blocks a page.
 * Every attempt, and every reason for not attempting, is written to its own log
 * table so a shop owner can see what happened without reading PHP.
 *
 * @since  1.0.0
 */
final class Whats360 extends CMSPlugin
{
	/**
	 * Load the plugin's own language file with the plugin.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	protected $autoloadLanguage = true;

	/**
	 * Database driver.
	 *
	 * @var    DatabaseInterface
	 * @since  1.0.0
	 */
	private $db;

	/**
	 * Seconds one request to the service may take.
	 *
	 * @var    int
	 * @since  1.0.0
	 */
	private const TIMEOUT = 30;

	/**
	 * Minutes after which a claim that was never settled counts as abandoned.
	 *
	 * A request that dies between taking the claim and writing its result leaves
	 * the row saying "claimed" for ever. Ten minutes is far longer than one send
	 * can take at the configured timeout, so a row this old belongs to nobody and
	 * the next request may take it over.
	 *
	 * @var    int
	 * @since  1.6.0
	 */
	private const CLAIM_STALE = 10;

	/**
	 * Which template the last message came from, for the log.
	 *
	 * @var    string
	 * @since  1.2.9
	 */
	private string $templateSource = '';

	/**
	 * Load the plugin's language file before anything is written to the log.
	 *
	 * The log stores the sentence a skip reason names, not the key. Without this
	 * the owner reads PLG_SYSTEM_WHATS360PCC_SKIP_NO_TOKEN in the log, which is
	 * the one place they look when a message did not arrive.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function ensureLanguage(): void
	{
		static $loaded = false;

		if ($loaded)
		{
			return;
		}

		$loaded = true;

		foreach ([JPATH_PLUGINS . '/system/whats360pcc', JPATH_ADMINISTRATOR, JPATH_SITE] as $base) {
			try {
				Factory::getLanguage()->load('plg_system_whats360pcc', $base);
			} catch (\Throwable $e) {
				// A missing language file must not stop an order.
			}
		}
	}

	/**
	 * The sentence behind a language key, with a hard English fallback.
	 *
	 * A raw key in the log is worse than a sentence in the wrong language: the
	 * owner reads the log to find out why a message did not arrive.
	 *
	 * @param   string  $key  Language key.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function skipReason(string $key): string
	{
		$text = Text::_($key);

		if ($text !== $key) {
			return $text;
		}

		$defaults = [
			'PLG_SYSTEM_WHATS360PCC_SKIP_NO_TOKEN'        => 'Not sent: the API token is empty.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_NO_DEVICE'       => 'Not sent: the device (instance) is empty.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_NO_TOKEN_NO_DEVICE' => 'Not sent: the API token and the device are both empty.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_NO_HOOKURL'      => 'Not sent: the HookURL is empty.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_NO_RECIPIENTS'   => 'Not sent: no recipient number is set.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_EMPTY_TEMPLATE'  => 'Not sent: the message is empty.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_BAD_NUMBER'      => 'Not sent: the number is not valid. Use the international form, for example 201012345678, with no leading zero.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_ALREADY_SENT'    => 'Not sent: this message was already sent for this order.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_MAY_HAVE_SENT'   => 'Not sent: an earlier attempt may already have reached this number, so it is not repeated.',
			'PLG_SYSTEM_WHATS360PCC_SKIP_IN_FLIGHT'       => 'Not sent: the same message is being sent right now.',
		];

		return $defaults[$key] ?? $key;
	}

	/**
	 * The generic order event. Any store, component or template can raise it.
	 *
	 * A store adapter builds one plain array and fires this event; nothing in the
	 * array is specific to a shop. Recognised keys:
	 *
	 *   event          order_created, order_confirmed, order_cancelled, order_shipped, order_refunded
	 *   order_id       the store's own order id (integer, required)
	 *   order_number   the number the shop shows the customer
	 *   order_total    the order total as a number
	 *   order_currency currency code, such as EGP
	 *   customer_name  the customer's name
	 *   order_status   the order status as the shop shows it, such as Shipped
	 *   tracking_link  the shipment tracking URL, empty when the shop has none
	 *   customer_phone the customer's phone, also usable as a recipient
	 *   store          the shop's name, for the log
	 *
	 * @param   array  $data  The order, in the shape above.
	 *
	 * @return  void
	 *
	 * @since   1.4.0
	 */
	public function onWhats360PcOrderAlert($data = null): void
	{
		$this->ensureLanguage();

		// Bridges dispatch this through the Joomla dispatcher, which hands the
		// listener an event object; the legacy positional array is still accepted
		// so an older bridge that fires the plain array keeps working.
		if ($data instanceof \Joomla\Event\EventInterface) {
			$args = $data->getArguments();
			$data = $args['data'] ?? ($args[0] ?? null);
		}

		if (!\is_array($data)) {
			return;
		}

		$event = isset($data['event']) ? trim((string) $data['event']) : '';

		if ($event === '' || !isset($data['order_id']) || (int) $data['order_id'] < 1) {
			return;
		}

		// Only an event the owner has a switch for may send. The switch name is
		// derived from the event name, and a name nobody has configured must not
		// fall back to "on": any third party able to fire this event could
		// otherwise send messages the owner switched off.
		$switch = 'enable_' . substr($event, 6);

		if (!$this->params->exists($switch)) {
			return;
		}

		$this->handle($event, $data, $switch);
	}

	/**
	 * The message for one event, in the language of the order.
	 *
	 * The per-event boxes come first: templates[event][language]. When the order
	 * language has no box of its own, the same language without its region is
	 * tried (ar for ar-EG), then the first box that is not empty, and only then
	 * the single message on the Plugin tab. An owner who never opens the
	 * Templates tab keeps the one message they already wrote.
	 *
	 * @param   string  $event  Event key, order_created or order_confirmed.
	 * @param   array   $order  The order, in the shape the event documents.
	 *
	 * @return  string
	 *
	 * @since   1.2.8
	 */
	private function templateFor(string $event, array $order): string
	{
		$all = $this->params->get('templates', []);

		// Joomla hands the stored value back as an object for a nested parameter,
		// as an array when it came from the form, and as a string if it was saved
		// as JSON. One shape from here on, so the rest of this method is one code
		// path and the screen and the send path always agree.
		if (\is_string($all)) {
			$all = json_decode($all, true);
		}

		if (\is_object($all)) {
			$all = json_decode(json_encode($all), true);
		}

		$this->templateSource = 'template: single';

		if (\is_array($all) && isset($all[$event]) && \is_array($all[$event])) {
			$byLanguage = $all[$event];
			$language   = $this->orderLanguage($order);

			if ($language !== '' && isset($byLanguage[$language]) && trim((string) $byLanguage[$language]) !== '') {
				$this->templateSource = 'template: ' . $event . '/' . $language;

				return (string) $byLanguage[$language];
			}

			$primary = strtolower(substr($language, 0, 2));

			foreach ($byLanguage as $tag => $text) {
				if (trim((string) $text) === '') {
					continue;
				}

				if ($primary !== '' && strtolower(substr((string) $tag, 0, 2)) === $primary) {
					$this->templateSource = 'template: ' . $event . '/' . $tag;

					return (string) $text;
				}
			}

			foreach ($byLanguage as $tag => $text) {
				if (trim((string) $text) !== '') {
					$this->templateSource = 'template: ' . $event . '/' . $tag;

					return (string) $text;
				}
			}
		}

		return (string) $this->params->get('template', '');
	}

	/**
	 * The language of one order.
	 *
	 * The store adapter records the language the order was placed in. When it does
	 * not carry it, the language the site is being viewed in is the best answer
	 * left, and an empty string is the honest one when neither is there.
	 *
	 * @param   array   $order  The order, in the shape the event documents.
	 *
	 * @return  string
	 *
	 * @since   1.2.8
	 */
	private function orderLanguage(array $order): string
	{
		$tag = trim((string) ($order['language'] ?? ''));

		if ($tag !== '') {
			return $tag;
		}

		try {
			return (string) Factory::getApplication()->getLanguage()->getTag();
		} catch (\Throwable $e) {
			return '';
		}
	}

	/**
	 * Build the message for one event and send it to every recipient.
	 *
	 * @param   string  $event       Event key, order_created or order_confirmed.
	 * @param   array   $order       The order, in the shape the event documents.
	 * @param   string  $switch      Name of the parameter that switches this event on.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function handle(string $event, array $order, string $switch): void
	{

		// The owner's switch comes first: a switched off event costs nothing and writes nothing.
		if (!(int) $this->params->get($switch, 1)) {
			return;
		}

		$orderId = (int) ($order['order_id'] ?? 0);

		if ($orderId < 1) {
			return;
		}

		$numbers  = $this->numbers($order);
		$template = $this->templateFor($event, $order);

		$missing = $this->sender()->missing();

		if ($missing !== '') {
			$this->writeLog($event, $orderId, '', 'skipped', 0, '', '', $this->skipReason($missing));

			return;
		}

		if ($numbers === []) {
			$this->writeLog($event, $orderId, '', 'skipped', 0, '', '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_NO_RECIPIENTS'));

			return;
		}

		if (trim($template) === '') {
			$this->writeLog($event, $orderId, '', 'skipped', 0, '', '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_EMPTY_TEMPLATE'));

			return;
		}

		$message = $this->render($template, $this->values($order));
		$name    = $this->customerName($order);

		foreach ($numbers as $number) {
			$jid = $this->toJid($number);

			if ($jid === '') {
				$this->writeLog($event, $orderId, (string) $number, 'skipped', 0, $message, '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_BAD_NUMBER'));

				continue;
			}

			// One message per order, event, status and number, however often the
			// event fires. The claim is a row with a unique index on that
			// fingerprint, so two requests arriving together cannot both take it,
			// and a request that died halfway leaves a row the next one reads
			// instead of sending a second copy to the customer.
			$fingerprint = $this->fingerprint($event, $orderId, $order, $jid);
			$claim       = $this->claim($fingerprint, $event, $orderId, $jid);

			if ($claim['state'] === 'done') {
				$this->writeLog($event, $orderId, $jid, 'skipped', 0, $message, '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_ALREADY_SENT'));

				continue;
			}

			if ($claim['state'] === 'unknown') {
				$this->writeLog($event, $orderId, $jid, 'skipped', 0, $message, '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_MAY_HAVE_SENT'));

				continue;
			}

			if ($claim['state'] !== 'claimed') {
				$this->writeLog($event, $orderId, $jid, 'skipped', 0, $message, '', $this->skipReason('PLG_SYSTEM_WHATS360PCC_SKIP_IN_FLIGHT'));

				continue;
			}

			$this->send($event, $orderId, $jid, $message, $name, $fingerprint);
		}
	}

	/**
	 * Post one message to the service and log the result.
	 *
	 * @param   string  $event    Event key.
	 * @param   int     $orderId  The store's order id.
	 * @param   string  $jid          Recipient in JID form.
	 * @param   string  $message      Message text.
	 * @param   string  $name         Customer name.
	 * @param   string  $fingerprint  The claim this send belongs to.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function send(string $event, int $orderId, string $jid, string $message, string $name = '', string $fingerprint = ''): void
	{
		$result = $this->sender()->send($jid, $message, $name, $fingerprint);

		// Three states, not two. Sent is sent. Failed means the service answered
		// and did not take the message. Unknown means the request may have reached
		// the service and the message may have gone out; it is never retried on its
		// own, because a second copy to the customer is worse than one that never
		// arrived.
		$state  = (string) ($result['state'] ?? ($result['ok'] ? 'sent' : 'failed'));
		$status = $state === 'sent' ? 'sent' : ($state === 'unknown' ? 'unknown' : 'failed');

		// Two columns, two owners: our wording goes in the message column, and the
		// response column holds the service's own body and nothing else. A row that
		// mixes our sentence into their JSON is a row nobody can read at a glance.
		$this->writeLog(
			$event,
			$orderId,
			$jid,
			$status,
			(int) $result['code'],
			$message,
			(string) $result['raw'],
			trim(($result['ok'] ? '' : (string) $result['error']) . ' ' . $this->templateSource)
		);

		if ($fingerprint !== '') {
			$this->settle($fingerprint, $state, (int) $result['code']);
		}
	}

	/**
	 * The send service, built from the settings. One place decides whether the
	 * message leaves through the HookURL or through the direct API.
	 *
	 * @return  Sender
	 *
	 * @since   1.1.0
	 */
	private function sender(): Sender
	{
		return new Sender(
			[
				'mode'        => (string) $this->params->get('mode', 'api'),
				'hook_url'    => (string) $this->params->get('hook_url', ''),
				'hook_secret' => (string) $this->params->get('hook_secret', ''),
				'base_url'    => (string) $this->params->get('base_url', Api::BASE),
				'token'       => (string) $this->params->get('token', ''),
				'ai_key'      => (string) $this->params->get('ai_key', ''),
				'device'      => (string) $this->params->get('device', ''),
				'timeout'     => self::TIMEOUT,
			]
		);
	}

	/**
	 * Values available to the message template.
	 *
	 * @param   array   $order  The order, in the shape the event documents.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.0.0
	 */
	private function values(array $order): array
	{
		$number = '' !== trim((string) ($order['order_number'] ?? ''))
			? (string) $order['order_number']
			: (string) ($order['order_id'] ?? '');

		// A shop that has no customer name must not leave a hole in the sentence.
		// The fallback is a language string, so the message stays one sentence in
		// the site's own language instead of reading "Hi ,".
		$customer = trim((string) ($order['customer_name'] ?? ''));

		if ($customer === '')
		{
			$customer = Text::_('PLG_SYSTEM_WHATS360PCC_CUSTOMER_FALLBACK');
		}

		return [
			'{order_number}'   => $number,
			'{order_total}'    => number_format((float) ($order['order_total'] ?? 0), 2, '.', ''),
			'{order_currency}' => trim((string) ($order['order_currency'] ?? '')),
			'{customer_name}'  => $customer,
			'{order_status}'   => trim((string) ($order['order_status'] ?? '')),
			'{tracking_link}'  => trim((string) ($order['tracking_link'] ?? '')),
			'{customer_phone}' => trim((string) ($order['customer_phone'] ?? '')),
			'{site_name}'      => (string) Factory::getApplication()->getConfig()->get('sitename'),
		];
	}

	/**
	 * Customer name from the order, empty when the store did not pass one.
	 *
	 * @param   array   $order  The order, in the shape the event documents.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function customerName(array $order): string
	{
		// The store adapter passes the name it already has. No shop table is read here.
		return trim((string) ($order['customer_name'] ?? ''));
	}

	/**
	 * Recipient numbers from the settings, with {customer_phone} filled in.
	 *
	 * The field is a plain list, one number per line or separated by commas. The
	 * token {customer_phone} stands for the phone the order itself carries, so the
	 * customer can be a recipient the same way the WordPress build allows. An
	 * order with no phone adds no recipient and never stops the configured ones:
	 * a shop that does not collect a phone still reaches its own numbers.
	 *
	 * @param   array   $order  The order, in the shape the event documents.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.0.0
	 */
	private function numbers(array $order = []): array
	{
		$raw     = (string) $this->params->get('recipients', '');
		$phone   = trim((string) ($order['customer_phone'] ?? ''));
		$numbers = [];

		foreach (preg_split('/[,;\n]+/', $raw) ?: [] as $number) {
			$number = trim($number);

			if ($number === '') {
				continue;
			}

			if ($number === '{customer_phone}') {
				$number = $phone;
			}

			if ($number === '') {
				continue;
			}

			if (!\in_array($number, $numbers, true)) {
				$numbers[] = $number;
			}
		}

		return $numbers;
	}

	/**
	 * Turn a typed phone number into the JID the service expects.
	 *
	 * @param   string  $number  Phone number as typed.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function toJid(string $number): string
	{
		$digits = preg_replace('/[^0-9]/', '', $number);

		if (!\is_string($digits) || $digits === '') {
			return '';
		}

		if (str_starts_with($digits, '00')) {
			$digits = substr($digits, 2);
		}

		// A number typed in its local form ("01012345678") is not a WhatsApp
		// address: stripping the trunk zero sends the message to a different
		// account. Refusing it puts a clear reason in the log instead.
		if (str_starts_with($digits, '0')) {
			return '';
		}

		if (\strlen($digits) < 8) {
			return '';
		}

		return $digits . '@s.whatsapp.net';
	}

	/**
	 * Fill a template and clean up the punctuation an empty value leaves behind.
	 *
	 * The same rules the WordPress version of this plugin uses: a value the shop
	 * does not have must not leave "Hi ," or a label with nothing after it.
	 *
	 * @param   string  $template  Template text with placeholders.
	 * @param   array   $data      Placeholder => value.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function render(string $template, array $data): string
	{
		return Template::render($template, $data);
	}

	/**
	 * The claim fingerprint: one message, one key.
	 *
	 * The four parts the parent asked for - the order, the event, the status and
	 * the number - make one string, and its hash is the key. The status is the
	 * store's own status id when the bridge sends one, because an owner who
	 * renames a status must not thereby be able to receive the same message
	 * twice; the label is only a fallback for a store that has no status ids.
	 *
	 * @param   string  $event    Event key.
	 * @param   int     $orderId  The store's order id.
	 * @param   array   $order    The order, in the shape the event documents.
	 * @param   string  $jid      Recipient in JID form.
	 *
	 * @return  string  40 character hash.
	 *
	 * @since   1.6.0
	 */
	private function fingerprint(string $event, int $orderId, array $order, string $jid): string
	{
		$statusId = isset($order['status_id']) ? (int) $order['status_id'] : 0;
		$status   = $statusId > 0 ? (string) $statusId : strtolower(trim((string) ($order['order_status'] ?? '')));
		$phone    = preg_replace('/\D/', '', (string) preg_replace('/@.*$/', '', $jid));

		return sha1($orderId . '|' . $event . '|' . $status . '|' . $phone);
	}

	/**
	 * Take the claim on one message, or read what the claim already says.
	 *
	 * The table has a unique index on the fingerprint, so the insert is the
	 * decision: exactly one request creates the row and may send. Every other
	 * request reads the row instead. A row that says failed may be taken over,
	 * because a definite failure provably never left this server. A row that says
	 * sent is done, and a row that says unknown may already have reached the
	 * customer, so neither is sent again. A row still saying claimed belongs to a
	 * request that is sending right now, unless it is old enough to have been
	 * abandoned, in which case the next request takes it over.
	 *
	 * @param   string  $fingerprint  The message key.
	 * @param   string  $event        Event key.
	 * @param   int     $orderId      The store's order id.
	 * @param   string  $jid          Recipient in JID form.
	 *
	 * @return  array{state: string}  claimed, done, unknown or busy.
	 *
	 * @since   1.6.0
	 */
	private function claim(string $fingerprint, string $event, int $orderId, string $jid): array
	{
		$table = '#__whats360pc_order_alerts_claim';

		try {
			$db  = $this->database();
			$now = Factory::getDate()->toSql();

			$insert = 'INSERT IGNORE INTO ' . $db->quoteName($table)
				. ' (' . implode(', ', $db->quoteName([
					'fingerprint', 'created', 'updated', 'event', 'order_id', 'recipient', 'outcome', 'attempts', 'http_code',
				])) . ')'
				. ' VALUES (' . implode(', ', [
					$db->quote($fingerprint),
					$db->quote($now),
					$db->quote($now),
					$db->quote($event),
					(int) $orderId,
					$db->quote($jid),
					$db->quote('claimed'),
					1,
					0,
				]) . ')';

			$db->setQuery($insert)->execute();

			if ((int) $db->getAffectedRows() > 0) {
				return ['state' => 'claimed'];
			}

			$query = $db->getQuery(true)
				->select($db->quoteName(['outcome', 'created']))
				->from($db->quoteName($table))
				->where($db->quoteName('fingerprint') . ' = :fp')
				->bind(':fp', $fingerprint);
			$db->setQuery($query, 0, 1);
			$row = $db->loadObject();

			if (!\is_object($row)) {
				// The row went away between the insert and the read. Sending nothing
				// costs one message; sending twice costs the customer's trust.
				return ['state' => 'busy'];
			}

			$outcome = strtolower(trim((string) ($row->outcome ?? '')));

			if ($outcome === 'sent') {
				return ['state' => 'done'];
			}

			if ($outcome === 'unknown') {
				return ['state' => 'unknown'];
			}

			if ($outcome === 'failed') {
				return ['state' => $this->reclaim($fingerprint, 'failed', '') ? 'claimed' : 'busy'];
			}

			// Still claimed: a send in progress, or one that died before it could
			// say how it went.
			$stale = Factory::getDate('-' . self::CLAIM_STALE . ' minutes')->toSql();

			return ['state' => $this->reclaim($fingerprint, 'claimed', $stale) ? 'claimed' : 'busy'];
		} catch (\Throwable $e) {
			// No claim table, for example on a site that upgraded before the table
			// was created: the log row still answers the question, so a duplicate is
			// stopped the way it was before.
			return ['state' => $this->alreadyLogged($event, $orderId, $jid) ? 'done' : 'claimed'];
		}
	}

	/**
	 * Take over a claim row that may be taken over.
	 *
	 * One conditional update, so when two requests try at the same moment only
	 * the one that actually changed the row goes on to send.
	 *
	 * @param   string  $fingerprint  The message key.
	 * @param   string  $outcome      The outcome the row must still have.
	 * @param   string  $olderThan    Only take rows created before this time; empty for no age limit.
	 *
	 * @return  bool  True when this request now owns the claim.
	 *
	 * @since   1.6.0
	 */
	private function reclaim(string $fingerprint, string $outcome, string $olderThan): bool
	{
		try {
			$db  = $this->database();
			$now = Factory::getDate()->toSql();
			$sql = 'UPDATE ' . $db->quoteName('#__whats360pc_order_alerts_claim')
				. ' SET ' . $db->quoteName('outcome') . ' = ' . $db->quote('claimed')
				. ', ' . $db->quoteName('attempts') . ' = ' . $db->quoteName('attempts') . ' + 1'
				. ', ' . $db->quoteName('updated') . ' = ' . $db->quote($now)
				. ' WHERE ' . $db->quoteName('fingerprint') . ' = ' . $db->quote($fingerprint)
				. ' AND ' . $db->quoteName('outcome') . ' = ' . $db->quote($outcome);

			if ($olderThan !== '') {
				$sql .= ' AND ' . $db->quoteName('created') . ' < ' . $db->quote($olderThan);
			}

			$db->setQuery($sql)->execute();

			return (int) $db->getAffectedRows() > 0;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Write how one claimed message ended.
	 *
	 * @param   string  $fingerprint  The message key.
	 * @param   string  $outcome      sent, failed or unknown.
	 * @param   int     $code         HTTP status code, 0 when nothing was sent.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	private function settle(string $fingerprint, string $outcome, int $code): void
	{
		$outcome = \in_array($outcome, ['sent', 'failed', 'unknown'], true) ? $outcome : 'unknown';

		try {
			$db  = $this->database();
			$sql = 'UPDATE ' . $db->quoteName('#__whats360pc_order_alerts_claim')
				. ' SET ' . $db->quoteName('outcome') . ' = ' . $db->quote($outcome)
				. ', ' . $db->quoteName('http_code') . ' = ' . (int) $code
				. ', ' . $db->quoteName('updated') . ' = ' . $db->quote(Factory::getDate()->toSql())
				. ' WHERE ' . $db->quoteName('fingerprint') . ' = ' . $db->quote($fingerprint);
			$db->setQuery($sql)->execute();
		} catch (\Throwable $e) {
			// The claim keeps the state it had; the log row is still the record.
		}
	}

	/**
	 * Whether this order, event and recipient already has a message.
	 *
	 * Two kinds of earlier row count, not one. A confirmed send counts, and so
	 * does an attempt the service answered with a 2xx that carried no status the
	 * plugin could read: that message may have gone out, and a second copy to
	 * the customer is worse than a message that never arrived. A definite
	 * refusal - no answer at all, a timeout, a 4xx or a 5xx - is not counted, so
	 * the next attempt is free to try again.
	 *
	 * @param   string  $event    Event key.
	 * @param   int     $orderId  Order id.
	 * @param   string  $jid      Recipient.
	 *
	 * @return  bool
	 *
	 * @since   1.0.0
	 */
	private function alreadyLogged(string $event, int $orderId, string $jid): bool
	{
		try {
			$db        = $this->database();
			$status    = $db->quoteName('status');
			$code      = $db->quoteName('http_code');
			$delivered = '(' . $status . ' = ' . $db->quote('sent')
				. ' OR (' . $status . ' = ' . $db->quote('failed')
				. ' AND ' . $code . ' >= 200'
				. ' AND ' . $code . ' < 300))';

			$query = $db->getQuery(true)
				->select('COUNT(*)')
				->from($db->quoteName('#__whats360pc_order_alerts_log'))
				->where($db->quoteName('event') . ' = ' . $db->quote($event))
				->where($db->quoteName('order_id') . ' = ' . $orderId)
				->where($db->quoteName('recipient') . ' = ' . $db->quote($jid))
				->where($delivered);

			return (int) $db->setQuery($query, 0, 1)->loadResult() > 0;
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * Write one row to the plugin's log table.
	 *
	 * @param   string  $event     Event key.
	 * @param   int     $orderId   Order id.
	 * @param   string  $recipient Recipient or the number as typed.
	 * @param   string  $status    sent, failed or skipped.
	 * @param   int     $code      HTTP status code, 0 when nothing was sent.
	 * @param   string  $message   Message text.
	 * @param   string  $response  Service answer or reason, every secret already removed.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function writeLog(string $event, int $orderId, string $recipient, string $status, int $code, string $message, string $response, string $reason = ''): void
	{
		try {
			$db = $this->database();

			$row = (object) [
				'created'    => Factory::getDate()->toSql(),
				'event'      => $event,
				'order_id'   => $orderId,
				'recipient'  => $recipient,
				'status'     => $status,
				'http_code'  => $code,
				'message'    => $message,
				'reason'     => $reason,
				'response'   => $response,
			];

			$db->insertObject('#__whats360pc_order_alerts_log', $row, 'id');
		} catch (\Throwable $e) {
			// A log that cannot be written must never break the shop's checkout.
			try {
				Log::add('Whats360 Order Alerts: ' . $e->getMessage(), Log::ERROR, 'plg_system_whats360pcc');
			} catch (\Throwable $ignored) {
				// Nothing else to do.
			}
		}
	}

	/**
	 * The database driver.
	 *
	 * @return  DatabaseInterface
	 *
	 * @since   1.0.0
	 */
	private function database(): DatabaseInterface
	{
		if (!$this->db instanceof DatabaseInterface) {
			$this->db = Factory::getContainer()->get(DatabaseInterface::class);
		}

		return $this->db;
	}

	/**
	 * One test event from the settings screen.
	 *
	 * Reached through Joomla's own com_ajax, so the plugin exposes no URL of its
	 * own. Only a user who may manage plugins gets an answer, and the values come
	 * from the form as it stands, so an owner can test before saving.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.2.0
	 */
	public function onAjaxWhats360pcc(): array
	{
		$app = Factory::getApplication();

		$identity = $app->getIdentity();

		if ($identity === null || !$identity->authorise('core.manage', 'com_plugins')) {
			return ['ok' => false, 'headline' => Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 'body' => ''];
		}

		// Every button on the settings screen posts the form token, so a request
		// that arrives without it is not answered whatever it asks for.
		if (!Session::checkToken('post')) {
			return ['ok' => false, 'headline' => Text::_('JINVALID_TOKEN_NOTICE'), 'body' => ''];
		}

		$input    = $app->getInput();

		// The AI button and the test button share this one entry point.
		$action = $input->getCmd('action', 'hooktest');

		if ($action === 'ai') {
			return $this->draftMessage();
		}

		if ($action === 'models') {
			return $this->modelList();
		}

		if ($action === 'campaign') {
			return $this->campaignCall();
		}

		if ($action === 'recipients') {
			return $this->recipientsCall();
		}

		if ($action === 'device') {
			return $this->deviceLookup();
		}

		if ($action === 'export') {
			return $this->settingsExport();
		}

		if ($action === 'import') {
			return $this->settingsImport();
		}

		// An empty box means "use what is saved", the same rule the save path
		// follows: a test run from a screen whose boxes were never touched must
		// test the settings that are actually stored.
		$modeIn   = (string) $input->getCmd('mode', '');
		$mode     = $modeIn === '' ? (string) $this->params->get('mode', 'api') : ($modeIn === 'hookurl' ? 'hookurl' : 'api');
		$url      = trim((string) $input->getString('hook_url', ''));
		$secret   = trim((string) $input->getString('hook_secret', ''));
		$token    = trim((string) $input->getString('token', ''));

		// The secret boxes render empty on purpose, so an empty one here means
		// "use what is saved", exactly as an empty box on save does.
		if ($secret === '') {
			$secret = trim((string) $this->params->get('hook_secret', ''));
		}

		if ($token === '') {
			$token = trim((string) $this->params->get('token', ''));
		}

		$device   = trim((string) $input->getString('device', ''));
		$base     = trim((string) $input->getString('base_url', ''));
		$numbersRaw = (string) $input->getString('recipients', '');

		if ($device === '') {
			$device = trim((string) $this->params->get('device', ''));
		}

		if ($base === '') {
			$base = trim((string) $this->params->get('base_url', ''));
		}

		if (trim($numbersRaw) === '') {
			$numbersRaw = (string) $this->params->get('recipients', '');
		}

		$numbers  = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $numbersRaw))));

		if ($numbers === []) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_NEEDS_RECIPIENT'), 'body' => ''];
		}

		if ($mode === 'hookurl' && stripos($url, 'https://') !== 0) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_NEEDS_HTTPS'), 'body' => ''];
		}

		if ($mode === 'hookurl' && !$this->isPublicAddress($url)) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_NEEDS_PUBLIC'), 'body' => ''];
		}

		if ($base !== '' && !$this->isPublicAddress($base)) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_NEEDS_PUBLIC'), 'body' => ''];
		}

		if ($mode === 'api' && ($token === '' || $device === '')) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_API_MODE'), 'body' => ''];
		}

		$sender = new Sender(
			[
				'mode'        => $mode,
				'hook_url'    => $url,
				'hook_secret' => $secret,
				'token'       => $token,
				'ai_key'      => (string) $this->params->get('ai_key', ''),
				'device'      => $device,
				'base_url'    => $base,
				'timeout'     => self::TIMEOUT,
			]
		);

		$testText = (string) Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_MESSAGE');

		if ($testText === 'PLG_SYSTEM_WHATS360PCC_HOOKTEST_MESSAGE' || trim($testText) === '') {
			$testText = 'Test from Whats360 Order Alerts. If you can read this on WhatsApp, your setup works.';
		}

		$testName = (string) Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_NAME');

		if ($testName === 'PLG_SYSTEM_WHATS360PCC_HOOKTEST_NAME') {
			$testName = 'Whats360 Order Alerts';
		}

		$testJid = $this->toJid((string) $numbers[0]);

		$result = $sender->send($testJid, $testText, $testName);

		// A test send is a send: it goes in the same log as every order event, so
		// the owner can see that it happened and can match the message in their
		// phone to a row here. Without this, a test that reached the customer left
		// no trace at all.
		$this->writeLog(
			'hooktest',
			0,
			$testJid,
			$result['ok'] ? 'sent' : 'failed',
			(int) $result['code'],
			$testText,
			(string) $result['raw'],
			trim((string) $result['error'])
		);

		return [
			'ok'       => (bool) $result['ok'],
			'headline' => $result['ok']
				? Text::_($mode === 'hookurl' ? 'PLG_SYSTEM_WHATS360PCC_HOOKTEST_OK' : 'PLG_SYSTEM_WHATS360PCC_HOOKTEST_OK_API')
				: (string) $result['error'],
			'body'     => (string) ($result['raw'] !== '' ? $result['raw'] : $result['error']),
			'code'     => (int) $result['code'],
			'mode'     => $mode,
		];
	}

	/**
	 * One draft from the AI button.
	 *
	 * The key and the model come from the plugin's own settings, the situation,
	 * tone and language come from the button, and the answer is text for the
	 * message field. Nothing is saved here and nothing is sent.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.2.5
	 */
	private function draftMessage(): array
	{
		Factory::getApplication()->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360');

		$input = Factory::getApplication()->getInput();

		$ai = new Ai($this->params);

		return $ai->draft(
			$input->getCmd('event', 'created'),
			$input->getCmd('tone', 'friendly'),
			$input->getString('language', 'English')
		);
	}

	/**
	 * The model ids the saved key can use, straight from Google.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.2.5
	 */
	private function modelList(): array
	{
		Factory::getApplication()->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360');

		return (new Ai($this->params))->models();
	}

	/**
	 * Whether a URL points at a public host.
	 *
	 * The test button is there to reach the owner's own gateway, not whatever
	 * the site can see on its own network, so loopback, private, link-local and
	 * reserved addresses are refused before any request leaves the server.
	 *
	 * @param   string  $url  The URL to check.
	 *
	 * @return  boolean
	 *
	 * @since   1.5.6
	 */
	private function isPublicAddress(string $url): bool
	{
		$host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));

		if ($host === '') {
			return false;
		}

		if ($host === 'localhost' || str_ends_with($host, '.localhost')
			|| str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
			return false;
		}

		if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
			return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
		}

		$resolved = @gethostbynamel($host);

		// A name that does not resolve cannot be dialled at all; the send then
		// fails with its own error, so nothing is refused here for that.
		if (!\is_array($resolved) || $resolved === []) {
			return true;
		}

		foreach ($resolved as $ip) {
			if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
				return false;
			}
		}

		$records = @dns_get_record($host, DNS_AAAA);

		if (\is_array($records)) {
			foreach ($records as $record) {
				$ipv6 = (string) ($record['ipv6'] ?? '');

				if ($ipv6 !== '' && filter_var($ipv6, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * The admin screens this plugin offers.
	 *
	 * Every screen is a class behind TabInterface and is added here, in order.
	 * The WordPress build's tabs() does the same job; this is the Joomla seam,
	 * so the remaining screens (connection, devices, send, campaigns, templates,
	 * reports, log, subscription, guide, terms) are each one class and one line
	 * here, and nothing else changes.
	 *
	 * @return  TabRegistry
	 *
	 * @since   1.1.0
	 */
	public function adminTabs(): TabRegistry
	{
		$registry = new TabRegistry();
		$registry->add(new Whats360Tab($this->params));

		return $registry;
	}

	/**
	 * The Campaigns screen's one entry point.
	 *
	 * Same guard as every other button on the settings screen: a user who may
	 * manage plugins, and the form token. The service answers, and nothing here
	 * writes to the shop.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function campaignCall(): array
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360pcc');

		$input = $app->getInput();

		$in = [
			'device'                => $input->getString('device', ''),
			'campaign_id'           => $input->getString('campaign_id', ''),
			'campaign_action'       => $input->getCmd('campaign_action', ''),
			'name'                  => $input->getString('name', ''),
			'message_content'       => $input->getString('message_content', ''),
			'campaign_type'         => $input->getCmd('campaign_type', 'transactional'),
			'timezone'              => $input->getString('timezone', ''),
			'scheduled_at_local'    => $input->getString('scheduled_at_local', ''),
			'variables'             => $input->getString('variables', ''),
			'exclusions'            => $input->getString('exclusions', ''),
			'media_url'             => $input->getString('media_url', ''),
			'media_type'            => $input->getCmd('media_type', ''),
			'daily_limit'           => $input->getString('daily_limit', ''),
			'min_delay_ms'          => $input->getString('min_delay_ms', ''),
			'max_delay_ms'          => $input->getString('max_delay_ms', ''),
			'batch_size'            => $input->getString('batch_size', ''),
			'batch_pause_min'       => $input->getString('batch_pause_min', ''),
			'batch_pause_max'       => $input->getString('batch_pause_max', ''),
			'rate_limit_global'     => $input->getString('rate_limit_global', ''),
			'rate_limit_per_device' => $input->getString('rate_limit_per_device', ''),
			'send_hour_start'       => $input->getString('send_hour_start', ''),
			'send_hour_end'         => $input->getString('send_hour_end', ''),
			'recipients'            => [],
		];

		foreach ((array) $input->get('recipients', [], 'array') as $item) {
			if (\is_array($item)) {
				$in['recipients'][] = [
					'phone' => (string) ($item['phone'] ?? ''),
					'name'  => (string) ($item['name'] ?? ''),
				];
			}
		}

		$result = (new Campaigns($this->params))->run($input->getCmd('op', 'list'), $in);
		$ok     = (bool) ($result['ok'] ?? false);

		return [
			'ok'       => $ok,
			'headline' => $ok
				? Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_OK')
				: (string) ($result['error'] ?? Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_FAILED')),
			'body'     => $result['body'] ?? $result,
		];
	}

	/**
	 * Recipients built from the shop's own orders, by status.
	 *
	 * Read only, and nothing is sent: the screen lists what came back and the
	 * admin ticks who goes into the campaign.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function recipientsCall(): array
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360pcc');

		$statuses = (array) $app->getInput()->get('statuses', [], 'array');
		$list     = (new Recipients())->byStatus($statuses, (string) $this->params->get('country_code', ''));

		return [
			'ok'         => true,
			'headline'   => '',
			'body'       => '',
			'recipients' => $list['recipients'],
			'skipped'    => $list['skipped'],
		];
	}

	/**
	 * Ask the account which devices it has, and name the one to use.
	 *
	 * The service names a device by its instance id, and the dashboard shows a
	 * different label for the same device, so the id has to come from the
	 * service rather than from the screen. The token is taken from the form when
	 * one was just typed, and from the saved settings otherwise, the same rule
	 * the test button follows. Nothing is saved here: the button writes one
	 * value into one box and the owner still presses Save.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function deviceLookup(): array
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360pcc');

		$input = $app->getInput();
		$token = trim((string) $input->getString('token', ''));
		$base  = trim((string) $input->getString('base_url', ''));

		if ($token === '') {
			$token = trim((string) $this->params->get('token', ''));
		}

		if ($token === '') {
			return [
				'ok'       => false,
				'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_TOKEN'),
				'body'     => '',
			];
		}

		if ($base === '') {
			$base = trim((string) $this->params->get('base_url', ''));
		}

		$api = new Api($token, 20, $base);
		$api->addSecret($token);

		$read = $api->instances();

		if (empty($read['ok'])) {
			return [
				'ok'       => false,
				'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_API'),
				'body'     => (string) ($read['error'] ?? ''),
			];
		}

		$data = $read['data'];
		$list = [];

		if (\is_array($data)) {
			if (isset($data['instances']) || isset($data['devices'])) {
				$list = (array) ($data['instances'] ?? $data['devices']);
			} else {
				$list = $data;
			}
		}

		$found = [];

		foreach ($list as $item) {
			$row = (array) $item;
			$id  = trim((string) ($row['instance_id'] ?? $row['id'] ?? $row['name'] ?? ''));

			if ($id === '') {
				continue;
			}

			$status = strtolower(trim((string) ($row['status'] ?? $row['connectionStatus'] ?? $row['state'] ?? '')));

			$found[] = ['id' => $id, 'status' => $status];
		}

		if ($found === []) {
			// An answer this plugin cannot read is reported with the field names
			// it did get, so the next person can see what changed at the service.
			$body = '';

			if ($list !== []) {
				$first = (array) reset($list);
				$body  = json_encode(array_keys($first));
			}

			return [
				'ok'       => false,
				'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_NONE'),
				'body'     => $body,
			];
		}

		// One device is the account's device and needs no choice. More than one
		// is the owner's decision: the plugin never picks a line to send from.
		if (\count($found) > 1) {
			$ids = [];

			foreach ($found as $candidate) {
				$ids[] = $candidate['id'] . ($candidate['status'] !== '' ? ' (' . $candidate['status'] . ')' : '');
			}

			return [
				'ok'       => false,
				'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_MANY'),
				'body'     => implode(', ', $ids),
			];
		}

		$chosen = $found[0];

		return [
			'ok'       => true,
			'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_OK'),
			'device'   => $chosen['id'],
			'body'     => Text::sprintf('PLG_SYSTEM_WHATS360PCC_DEVICE_FOUND', $chosen['status']),
		];
	}

	/**
	 * The settings as a file the admin downloads.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function settingsExport(): array
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360pcc');

		return [
			'ok'       => true,
			'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_EXPORT_DONE'),
			'file'     => (new SettingsFile())->export(),
		];
	}

	/**
	 * Read a settings file back in. The service class validates the whole file
	 * before it writes anything, so a refused file leaves the settings as they
	 * were.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function settingsImport(): array
	{
		$app = Factory::getApplication();
		$app->getLanguage()->load('plg_system_whats360pcc', JPATH_PLUGINS . '/system/whats360pcc');

		$raw = (string) $app->getInput()->post->get('file_content', '', 'raw');

		return (new SettingsFile())->import($raw);
	}

	/**
	 * The same entry point under the element name the older packages used, so a
	 * link made before this rename keeps working.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	public function onAjaxWhats360(): array
	{
		return $this->onAjaxWhats360pcc();
	}
}
