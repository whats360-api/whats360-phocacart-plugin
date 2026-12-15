<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  plg_system_whats360pcc
 *
 * @copyright   (C) 2026 Whats360
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Whats360\Plugin\System\Whats360Pcc\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Builds a campaign recipient list out of the shop's own customers.
 *
 * Read only: it selects orders and the billing address on them, and returns a
 * list for the admin to choose from. Nothing here writes, and nothing here
 * sends. A number appears once however many orders carry it, and a customer
 * without a usable number is counted and left out rather than guessed at.
 *
 * @since  1.0.0
 */
final class Recipients
{
	/**
	 * Database.
	 *
	 * @var    DatabaseInterface
	 * @since  1.0.0
	 */
	private $db;

	/**
	 * Constructor.
	 *
	 * @param   ?DatabaseInterface  $db  Database, for tests.
	 *
	 * @since   1.0.0
	 */
	public function __construct(?DatabaseInterface $db = null)
	{
		$this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);
	}

	/**
	 * The shop's own order statuses, as id => title.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.0.0
	 */
	public function statuses(): array
	{
		$db = $this->db;

		$query = $db->getQuery(true)
			->select([$db->quoteName('id'), $db->quoteName('title'), $db->quoteName('code')])
			->from($db->quoteName('#__phocacart_order_statuses'))
			->order($db->quoteName('id') . ' ASC');

		$db->setQuery($query);

		$out = [];

		foreach ((array) $db->loadAssocList() as $row) {
			$title = trim((string) ($row['title'] ?? ''));
			$code  = trim((string) ($row['code'] ?? ''));

			$out[(int) $row['id']] = $title !== '' ? $title : ($code !== '' ? $code : (string) $row['id']);
		}

		return $out;
	}

	/**
	 * Customers who have an order in one of these statuses.
	 *
	 * @param   array<int, int|string>  $statusIds  Status ids.
	 * @param   string                  $country    Country code for a number typed in local form.
	 * @param   int                     $limit      Rows to read.
	 *
	 * @return  array{recipients: array<int, array{phone: string, name: string, orders: int}>, skipped: int}
	 *
	 * @since   1.0.0
	 */
	public function byStatus(array $statusIds, string $country = '', int $limit = 5000): array
	{
		$ids = [];

		foreach ($statusIds as $id) {
			$id = (int) $id;

			if ($id > 0) {
				$ids[$id] = $id;
			}
		}

		if ($ids === []) {
			return ['recipients' => [], 'skipped' => 0];
		}

		$db = $this->db;

		$query = $db->getQuery(true)
			->select(
				[
					$db->quoteName('u.name_first'),
					$db->quoteName('u.name_last'),
					$db->quoteName('u.phone_1'),
					$db->quoteName('u.phone_mobile'),
				]
			)
			->from($db->quoteName('#__phocacart_orders', 'o'))
			->join(
				'INNER',
				$db->quoteName('#__phocacart_order_users', 'u')
				. ' ON ' . $db->quoteName('u.order_id') . ' = ' . $db->quoteName('o.id')
			)
			->where($db->quoteName('u.type') . ' = 0')
			->whereIn($db->quoteName('o.status_id'), array_values($ids), ParameterType::INTEGER)
			->order($db->quoteName('o.id') . ' DESC')
			->setLimit($limit);

		$db->setQuery($query);

		$rows = (array) $db->loadAssocList();

		$out     = [];
		$skipped = 0;

		foreach ($rows as $row) {
			$phone = self::normalize((string) ($row['phone_mobile'] ?? ''), $country);

			if ($phone === '') {
				$phone = self::normalize((string) ($row['phone_1'] ?? ''), $country);
			}

			if ($phone === '') {
				$skipped++;
				continue;
			}

			if (isset($out[$phone])) {
				$out[$phone]['orders']++;

				continue;
			}

			$name = trim(((string) ($row['name_first'] ?? '')) . ' ' . ((string) ($row['name_last'] ?? '')));

			$out[$phone] = [
				'phone'  => $phone,
				'name'   => $name,
				'orders' => 1,
			];
		}

		return ['recipients' => array_values($out), 'skipped' => $skipped];
	}

	/**
	 * Turn a number as the shop stored it into the international digits the
	 * service expects. A number typed with a leading zero is completed with the
	 * shop's country code, because a trunk zero is not part of an international
	 * number and sending it would reach nobody.
	 *
	 * @param   string  $raw      The stored number.
	 * @param   string  $country  Country calling code, digits only.
	 *
	 * @return  string  Digits, or an empty string when there is nothing usable.
	 *
	 * @since   1.0.0
	 */
	public static function normalize(string $raw, string $country = ''): string
	{
		$digits = (string) preg_replace('/\D+/', '', $raw);

		if ($digits === '') {
			return '';
		}

		if (str_starts_with($digits, '00')) {
			$digits = substr($digits, 2);
		}

		if (str_starts_with($digits, '0')) {
			$country = (string) preg_replace('/\D+/', '', $country);

			if ($country !== '') {
				$digits = $country . substr($digits, 1);
			} else {
				return '';
			}
		}

		return \strlen($digits) >= 8 && \strlen($digits) <= 15 ? $digits : '';
	}
}
