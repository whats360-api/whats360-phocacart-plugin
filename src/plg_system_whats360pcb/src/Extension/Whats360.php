<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  plg_system_whats360pcb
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

namespace Whats360\Plugin\System\Whats360Pcb\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\Event;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;

/**
 * Phoca Cart bridge.
 *
 * It knows two things: which Phoca Cart moment means which order event, and how
 * to read one Phoca Cart order. Everything else - templates, recipients, the
 * send path, the retry queue and the log - belongs to the Whats360 Order Alerts
 * system plugin, which this bridge reaches through one plain event,
 * onWhats360PcOrderAlert.
 *
 * Phoca Cart raises its order events through the application dispatcher as
 * system events, so a system plugin receives them without belonging to one of
 * Phoca Cart's own plugin groups.
 *
 * Nothing here writes: every statement is a read, and every failure is caught so
 * that a shop can never lose an order because an alert did not work.
 *
 * @since  1.0.0
 */
final class Whats360 extends CMSPlugin implements SubscriberInterface
{
	/**
	 * Changes already raised in this request.
	 *
	 * Phoca Cart raises the order save event and the first status change for the
	 * same new order, and the admin status screen raises its own event beside the
	 * library one. The key is the order, the event and the status it landed in,
	 * which is one change however many times it is announced.
	 *
	 * @var    array<string, bool>
	 * @since  1.0.0
	 */
	private static array $fired = [];

	/**
	 * Phoca Cart status code to event key.
	 *
	 * Phoca Cart ships these codes with its own statuses: P pending, C confirmed,
	 * CL canceled, S shipped, RF refunded, CE completed, E failed, D denied, CRV
	 * canceled reversal, RV reversed. A shop may rename the title of a status but
	 * the code travels with it, so the code is what is mapped here. A code with no
	 * entry sends nothing, which is the point: a status the owner was not asked to
	 * hear about is not a moment to send a message.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.0.0
	 */
	public static function statusEvents(): array
	{
		return [
			'C'   => 'order_confirmed',
			'CO'  => 'order_confirmed',
			'S'   => 'order_shipped',
			'CE'  => 'order_delivered',
			'CL'  => 'order_cancelled',
			'D'   => 'order_cancelled',
			'RF'  => 'order_refunded',
			'RV'  => 'order_refunded',
			'CRV' => 'order_refunded',
		];
	}

	/**
	 * The events this bridge listens to.
	 *
	 * Phoca Cart dispatches both through the application dispatcher, so a system
	 * plugin has to name them here to be called at all.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.0.0
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onPhocaCartAfterOrderSave'    => 'onAfterOrderSave',
			'onPhocaCartOrderStatusChange' => 'onOrderStatusChange',
		];
	}

	/**
	 * An order was stored.
	 *
	 * Phoca Cart raises this on every order save, and a save is not always a new
	 * order: an owner editing an existing order saves it again. So this handler
	 * only speaks for the one case the status event cannot cover, an order stored
	 * without any status at all. When the order does have a status, the status
	 * event that follows carries the creation, and firing here as well would send
	 * the same message twice.
	 *
	 * @param   EventInterface  $event  The Phoca Cart event.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function onAfterOrderSave(EventInterface $event): void
	{
		$args = $event->getArguments();
		$row  = $args['row'] ?? null;

		if (!\is_object($row) || !isset($row->id)) {
			return;
		}

		$orderId  = (int) $row->id;
		$statusId = isset($row->status_id) ? (int) $row->status_id : 0;

		if ($orderId < 1 || $statusId > 0) {
			return;
		}

		$this->fire('order_created', $orderId, $statusId);
	}

	/**
	 * An order moved to another status.
	 *
	 * Phoca Cart also raises this for a new order, with the old status at 0, which
	 * is how a created order is recognised without guessing from a timestamp.
	 *
	 * @param   EventInterface  $event  The Phoca Cart event.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function onOrderStatusChange(EventInterface $event): void
	{
		$args = $event->getArguments();

		$orderId  = (int) ($args['orderId'] ?? 0);
		$oldId    = (int) ($args['oldStatusId'] ?? 0);
		$newId    = (int) ($args['newStatusId'] ?? 0);

		if ($orderId < 1 || $newId < 1) {
			return;
		}

		if ($oldId === $newId) {
			return;
		}

		$key = $oldId === 0 ? 'order_created' : $this->eventForStatus($newId);

		if ($key === '') {
			return;
		}

		$this->fire($key, $orderId, $newId);
	}

	/**
	 * The event key for one status id.
	 *
	 * The code is read from the status table and mapped. A shop that left the code
	 * empty is matched on the status title instead, in English and Arabic, because
	 * that is all the shop has left to say which step it is. When neither says
	 * anything the order is not announced: silence is better than the wrong
	 * message.
	 *
	 * @param   int  $statusId  Phoca Cart status id.
	 *
	 * @return  string  Event key, or an empty string when this status has none.
	 *
	 * @since   1.0.0
	 */
	private function eventForStatus(int $statusId): string
	{
		$status = $this->statusRow($statusId);

		if ($status === null) {
			return '';
		}

		$code = strtoupper(trim((string) ($status->code ?? '')));
		$map  = self::statusEvents();

		if ($code !== '' && isset($map[$code])) {
			return $map[$code];
		}

		return $this->eventForTitle((string) ($status->title ?? ''));
	}

	/**
	 * The event key for a status title, used only when the status has no code.
	 *
	 * @param   string  $title  The status title as the shop stored it.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function eventForTitle(string $title): string
	{
		$title = strtolower(trim($title));

		if ($title === '') {
			return '';
		}

		// The default statuses are stored as language keys, so the key is matched
		// before the translated sentence: a shop running the site in Arabic still
		// has the English key in the column.
		$pairs = [
			'order_confirmed' => ['confirmed', 'confirm', 'status_confirmed', 'مؤكد', 'تم التأكيد'],
			'order_shipped'   => ['shipped', 'ship', 'status_shipped', 'تم الشحن', 'مشحون'],
			'order_delivered' => ['completed', 'complete', 'delivered', 'status_completed', 'مكتمل', 'تم التوصيل'],
			'order_cancelled' => ['canceled', 'cancelled', 'denied', 'status_canceled', 'ملغي', 'ملغى', 'مرفوض'],
			'order_refunded'  => ['refunded', 'reversed', 'status_refunded', 'مسترد', 'مرتجع'],
		];

		foreach ($pairs as $key => $needles) {
			foreach ($needles as $needle) {
				if (strpos($title, $needle) !== false) {
					return $key;
				}
			}
		}

		return '';
	}

	/**
	 * One status row, or null when the table or the row is not there.
	 *
	 * @param   int  $statusId  Phoca Cart status id.
	 *
	 * @return  object|null
	 *
	 * @since   1.0.0
	 */
	private function statusRow(int $statusId)
	{
		if ($statusId < 1) {
			return null;
		}

		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName(['title', 'code']))
				->from($db->quoteName('#__phocacart_order_statuses'))
				->where($db->quoteName('id') . ' = :id')
				->bind(':id', $statusId, ParameterType::INTEGER);
			$db->setQuery($query, 0, 1);

			return $db->loadObject();
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * Read one Phoca Cart order and raise the generic event.
	 *
	 * @param   string  $event     Event key.
	 * @param   int     $orderId   Phoca Cart order id.
	 * @param   int     $statusId  The status the order is in.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function fire(string $event, int $orderId, int $statusId): void
	{
		if ($orderId < 1 || $event === '') {
			return;
		}

		// One change, one alert. The second announcement of the same change is
		// dropped here rather than left to the core plugin's own duplicate check,
		// which would still write a second row in the log the shop owner reads.
		$key = $orderId . '|' . $event . '|' . $statusId;

		if (isset(self::$fired[$key])) {
			return;
		}

		self::$fired[$key] = true;

		try {
			$order = $this->orderRow($orderId);
		} catch (\Throwable $e) {
			$this->logFailure('order ' . $orderId . ' could not be read: ' . $e->getMessage());

			return;
		}

		if ($order === null) {
			return;
		}

		$customer = $this->customerRow($orderId);
		$status   = $this->statusRow((int) ($order->status_id ?? $statusId));

		$data = [
			'event'          => $event,
			'store'          => 'phocacart',
			'order_id'       => $orderId,
			'status_id'      => (int) ($order->status_id ?? $statusId),
			'order_number'   => $this->orderNumber($order, $orderId),
			'order_total'    => $this->orderTotal($order, $orderId),
			'order_currency' => $this->currencyCode($order),
			'customer_name'  => $this->customerName($customer),
			'order_status'   => $this->statusLabel($status, (int) ($order->status_id ?? 0)),
			'tracking_link'  => $this->trackingLink($order),
			'customer_phone' => $this->customerPhone($customer),
			'language'       => $this->orderLanguage($order),
		];

		try {
			$app = Factory::getApplication();
			$app->getDispatcher()->dispatch(
				'onWhats360PcOrderAlert',
				new Event('onWhats360PcOrderAlert', ['data' => $data])
			);
		} catch (\Throwable $e) {
			// A broken listener must never break a Phoca Cart order, and a dispatch
			// that fails must not vanish either: the reason goes to the log the shop
			// owner can read.
			$this->logFailure('order event could not be dispatched: ' . $e->getMessage());
		}
	}

	/**
	 * Write one bridge failure to the Joomla log.
	 *
	 * @param   string  $message  What happened.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function logFailure(string $message): void
	{
		try {
			Log::add('Whats360 Order Alerts: ' . $message, Log::ERROR, 'plg_system_whats360');
		} catch (\Throwable $e) {
			// A logger that is not available must not break an order either.
		}
	}

	/**
	 * The order row.
	 *
	 * @param   int  $orderId  Phoca Cart order id.
	 *
	 * @return  object|null
	 *
	 * @since   1.0.0
	 */
	private function orderRow(int $orderId)
	{
		$db    = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->select($db->quoteName([
				'id', 'order_number', 'status_id', 'currency_id', 'currency_code',
				'tracking_link_custom', 'tracking_number', 'shipping_id', 'amount_pay',
				'language', 'user_lang', 'default_lang',
			]))
			->from($db->quoteName('#__phocacart_orders'))
			->where($db->quoteName('id') . ' = :id')
			->bind(':id', $orderId, ParameterType::INTEGER);
		$db->setQuery($query, 0, 1);

		return $db->loadObject();
	}

	/**
	 * The number the shop shows the customer.
	 *
	 * @param   object  $order    Order row.
	 * @param   int     $orderId  Order id.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function orderNumber($order, int $orderId): string
	{
		$number = isset($order->order_number) ? trim((string) $order->order_number) : '';

		return $number !== '' ? $number : (string) $orderId;
	}

	/**
	 * The order total as the shop shows it.
	 *
	 * Phoca Cart keeps the total in its own table, one row per line, and the line
	 * the customer paid is the gross total. A shop configured for net prices has
	 * only the net line published, so the net one is the fallback, and the amount
	 * stored on the order itself is the last answer rather than a zero.
	 *
	 * @param   object  $order    Order row.
	 * @param   int     $orderId  Order id.
	 *
	 * @return  float
	 *
	 * @since   1.0.0
	 */
	private function orderTotal($order, int $orderId): float
	{
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);

			foreach ([['brutto'], ['netto'], ['brutto', 'netto']] as $types) {
				$query = $db->getQuery(true)
					->select($db->quoteName('amount'))
					->from($db->quoteName('#__phocacart_order_total'))
					->where($db->quoteName('order_id') . ' = :oid')
					->whereIn($db->quoteName('type'), $types)
					->bind(':oid', $orderId, ParameterType::INTEGER)
					->order($db->quoteName('ordering') . ' ASC');
				$db->setQuery($query, 0, 1);
				$amount = $db->loadResult();

				if ($amount !== null && $amount !== '') {
					return (float) $amount;
				}
			}
		} catch (\Throwable $e) {
			// No total table row: the order's own amount is used below.
		}

		return isset($order->amount_pay) ? (float) $order->amount_pay : 0.0;
	}

	/**
	 * The three letter currency code.
	 *
	 * The order keeps the code it was placed in. An older order that has none is
	 * resolved through the currency id, and an order that resolves to nothing
	 * sends no currency rather than the wrong one.
	 *
	 * @param   object  $order  Order row.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function currencyCode($order): string
	{
		$code = isset($order->currency_code) ? strtoupper(trim((string) $order->currency_code)) : '';

		if ($code !== '') {
			return $code;
		}

		$currencyId = isset($order->currency_id) ? (int) $order->currency_id : 0;

		if ($currencyId < 1) {
			return '';
		}

		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('code'))
				->from($db->quoteName('#__phocacart_currencies'))
				->where($db->quoteName('id') . ' = :cid')
				->bind(':cid', $currencyId, ParameterType::INTEGER);
			$db->setQuery($query, 0, 1);

			return strtoupper(trim((string) $db->loadResult()));
		} catch (\Throwable $e) {
			return '';
		}
	}

	/**
	 * The customer's billing record for this order.
	 *
	 * Phoca Cart stores the billing address with type 0 and the shipping address
	 * with type 1, both in the same table. A shop that collected only a shipping
	 * address still gets a name and a phone from the row it has.
	 *
	 * @param   int  $orderId  Order id.
	 *
	 * @return  object|null
	 *
	 * @since   1.0.0
	 */
	private function customerRow(int $orderId)
	{
		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName([
					'name_first', 'name_middle', 'name_last', 'company', 'phone_1', 'phone_mobile',
				]))
				->from($db->quoteName('#__phocacart_order_users'))
				->where($db->quoteName('order_id') . ' = :oid')
				->bind(':oid', $orderId, ParameterType::INTEGER)
				->order($db->quoteName('type') . ' ASC, ' . $db->quoteName('id') . ' ASC');
			$db->setQuery($query, 0, 1);

			return $db->loadObject();
		} catch (\Throwable $e) {
			return null;
		}
	}

	/**
	 * First, middle and last name of the customer, or the company when a shop
	 * collected only that.
	 *
	 * @param   object|null  $customer  Billing record.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function customerName($customer): string
	{
		if (!\is_object($customer)) {
			return '';
		}

		$parts = [];

		foreach (['name_first', 'name_middle', 'name_last'] as $field) {
			if (isset($customer->$field) && trim((string) $customer->$field) !== '') {
				$parts[] = trim((string) $customer->$field);
			}
		}

		$name = trim(implode(' ', $parts));

		if ($name !== '') {
			return $name;
		}

		return isset($customer->company) ? trim((string) $customer->company) : '';
	}

	/**
	 * The phone the customer gave on this order.
	 *
	 * @param   object|null  $customer  Billing record.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function customerPhone($customer): string
	{
		if (!\is_object($customer)) {
			return '';
		}

		foreach (['phone_1', 'phone_mobile'] as $field) {
			if (isset($customer->$field) && trim((string) $customer->$field) !== '') {
				return trim((string) $customer->$field);
			}
		}

		return '';
	}

	/**
	 * The status name the shop shows, translated when it is stored as a key.
	 *
	 * @param   object|null  $status    Status row.
	 * @param   int          $statusId  Status id, used when the row is missing.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function statusLabel($status, int $statusId): string
	{
		$title = \is_object($status) && isset($status->title) ? trim((string) $status->title) : '';

		if ($title === '') {
			return $statusId > 0 ? (string) $statusId : '';
		}

		$translated = Text::_($title);

		return $translated !== '' ? $translated : $title;
	}

	/**
	 * The tracking URL for this order, empty when the shop has none.
	 *
	 * Phoca Cart keeps a custom link on the order and a link template on the
	 * shipping method, which is completed with the tracking number. Only an
	 * http(s) URL is returned, so a number or a free text field can never end up
	 * in the message as a broken link.
	 *
	 * @param   object  $order  Order row.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function trackingLink($order): string
	{
		$custom = isset($order->tracking_link_custom) ? trim((string) $order->tracking_link_custom) : '';

		if ($custom !== '' && preg_match('#^https?://#i', $custom)) {
			return $custom;
		}

		$number    = isset($order->tracking_number) ? trim((string) $order->tracking_number) : '';
		$shippingId = isset($order->shipping_id) ? (int) $order->shipping_id : 0;

		if ($number === '' || $shippingId < 1) {
			return '';
		}

		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('tracking_link'))
				->from($db->quoteName('#__phocacart_shipping_methods'))
				->where($db->quoteName('id') . ' = :sid')
				->bind(':sid', $shippingId, ParameterType::INTEGER);
			$db->setQuery($query, 0, 1);
			$link = trim((string) $db->loadResult());

			if ($link !== '' && preg_match('#^https?://#i', $link)) {
				return $link . rawurlencode($number);
			}
		} catch (\Throwable $e) {
			// No shipping method row: there is simply no link to send.
		}

		return '';
	}

	/**
	 * The language the order was placed in.
	 *
	 * Phoca Cart keeps the order language, the user's language and the site
	 * default on the order. The first one that is filled is the one the customer
	 * read, which is the one the message should be written in.
	 *
	 * @param   object  $order  Order row.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function orderLanguage($order): string
	{
		foreach (['language', 'user_lang', 'default_lang'] as $field) {
			if (isset($order->$field) && trim((string) $order->$field) !== '') {
				return trim((string) $order->$field);
			}
		}

		return '';
	}
}
