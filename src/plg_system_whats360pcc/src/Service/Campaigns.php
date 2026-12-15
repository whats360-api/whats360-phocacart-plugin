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
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

/**
 * The campaigns screen's server side.
 *
 * It speaks to the service through Api::campaign(), which is the same call the
 * order path uses, and it keeps the rules the WordPress build settled on: a
 * campaign belongs to a device, pacing numbers are clamped to the ranges the
 * service accepts, a start time is converted to a Unix timestamp in the timezone
 * the admin typed, and a recipient only ever reaches the service when the admin
 * ticked it.
 *
 * @since  1.0.0
 */
final class Campaigns
{
	/**
	 * The device a campaign works on when none is given.
	 *
	 * @var    Registry
	 * @since  1.0.0
	 */
	private $params;

	/**
	 * Constructor.
	 *
	 * @param   Registry  $params  Plugin parameters.
	 *
	 * @since   1.0.0
	 */
	public function __construct(Registry $params)
	{
		$this->params = $params;
	}

	/**
	 * The API client, built from the saved token.
	 *
	 * @return  Api
	 *
	 * @since   1.0.0
	 */
	private function api(): Api
	{
		return new Api((string) $this->params->get('token', ''));
	}

	/**
	 * The device to use: what was asked for, else the saved one.
	 *
	 * @param   string  $device  Device from the request.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	public function device(string $device = ''): string
	{
		$device = trim($device);

		return $device !== '' ? $device : trim((string) $this->params->get('device', ''));
	}

	/**
	 * Run one campaign operation.
	 *
	 * @param   string  $op   list, create, act, status or recipients.
	 * @param   array   $in   Request values.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	public function run(string $op, array $in): array
	{
		$device = $this->device((string) ($in['device'] ?? ''));
		$api    = $this->api();

		if (!$api->hasToken()) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NO_TOKEN'), 'body' => ''];
		}

		if ($device === '') {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NO_DEVICE'), 'body' => ''];
		}

		if ($op === 'list') {
			return $api->campaign('list', $device, ['limit' => 20, 'offset' => 0]);
		}

		if ($op === 'status') {
			return $api->campaign('status', $device, ['campaign_id' => (string) ($in['campaign_id'] ?? '')]);
		}

		if ($op === 'act') {
			$action = strtolower(trim((string) ($in['campaign_action'] ?? '')));

			if (!\in_array($action, ['start', 'pause', 'resume', 'stop', 'delete'], true)) {
				return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_ACTION'), 'body' => ''];
			}

			return $api->campaign($action, $device, ['campaign_id' => (string) ($in['campaign_id'] ?? '')]);
		}

		if ($op === 'create') {
			return $this->create($api, $device, $in);
		}

		if ($op === 'recipients') {
			$list = [];

			foreach ((array) ($in['recipients'] ?? []) as $item) {
				$phone = Recipients::normalize((string) ($item['phone'] ?? ''), (string) $this->params->get('country_code', ''));
				$name  = trim((string) ($item['name'] ?? ''));

				if ($phone === '') {
					continue;
				}

				$list[] = ['phone' => $phone, 'name' => $name !== '' ? $name : $phone];
			}

			if ($list === []) {
				return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NO_RECIPIENTS'), 'body' => ''];
			}

			return $api->campaign('recipients', $device, ['campaign_id' => (string) ($in['campaign_id'] ?? '')], ['recipients' => $list]);
		}

		return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_ACTION'), 'body' => ''];
	}

	/**
	 * Create a campaign from the form values.
	 *
	 * @param   Api     $api     Client.
	 * @param   string  $device  Device.
	 * @param   array   $in      Form values.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function create(Api $api, string $device, array $in): array
	{
		$clamp = static function ($value, int $min, int $max, int $fallback): int {
			if (!is_numeric($value)) {
				return $fallback;
			}

			return max($min, min($max, (int) $value));
		};

		$name    = trim((string) ($in['name'] ?? ''));
		$message = trim((string) ($in['message_content'] ?? ''));

		if ($name === '' || $message === '') {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NEED_NAME'), 'body' => ''];
		}

		$timezone = trim((string) ($in['timezone'] ?? ''));

		if ($timezone === '') {
			$timezone = (string) Factory::getApplication()->get('offset', 'UTC');
		}

		try {
			$zone = new \DateTimeZone($timezone);
		} catch (\Exception $e) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_TIMEZONE'), 'body' => ''];
		}

		$start = $clamp($in['send_hour_start'] ?? null, 0, 23, 8);
		$end   = $clamp($in['send_hour_end'] ?? null, 0, 23, 22);

		if ($start > $end) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_HOURS'), 'body' => ''];
		}

		$min = $clamp($in['min_delay_ms'] ?? null, 0, 600000, 3000);
		$max = $clamp($in['max_delay_ms'] ?? null, 0, 600000, 7000);

		if ($min > $max) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_DELAYS'), 'body' => ''];
		}

		$pauseMin = $clamp($in['batch_pause_min'] ?? null, 0, 1440, 0);
		$pauseMax = $clamp($in['batch_pause_max'] ?? null, 0, 1440, 300);

		if ($pauseMin > $pauseMax) {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_DELAYS'), 'body' => ''];
		}

		$body = [
			'name'                  => $name,
			'message_content'       => $message,
			'campaign_type'         => ((string) ($in['campaign_type'] ?? '')) === 'promotional' ? 'promotional' : 'transactional',
			'timezone'              => $timezone,
			'daily_limit'           => $clamp($in['daily_limit'] ?? null, 1, 1000, 500),
			'min_delay_ms'          => $min,
			'max_delay_ms'          => $max,
			'batch_size'            => $clamp($in['batch_size'] ?? null, 1, 50, 20),
			'batch_pause_min'       => $pauseMin,
			'batch_pause_max'       => $pauseMax,
			'rate_limit_global'     => $clamp($in['rate_limit_global'] ?? null, 0, 1000, 15),
			'rate_limit_per_device' => $clamp($in['rate_limit_per_device'] ?? null, 0, 1000, 10),
			'send_hour_start'       => $start,
			'send_hour_end'         => $end,
			'variables'             => trim((string) ($in['variables'] ?? '')),
			'content_variants'      => '[]',
		];

		$when = trim((string) ($in['scheduled_at_local'] ?? ''));

		if ($when !== '') {
			try {
				$body['scheduled_at'] = (new \DateTimeImmutable($when, $zone))->getTimestamp();
			} catch (\Exception $e) {
				return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_TIMEZONE'), 'body' => ''];
			}
		}

		$media = trim((string) ($in['media_url'] ?? ''));

		if ($media !== '') {
			if (!preg_match('#^https?://#i', $media)) {
				return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_BAD_MEDIA'), 'body' => ''];
			}

			$body['media_url']  = $media;
			$body['media_type'] = (string) ($in['media_type'] ?? '');
		}

		$exclusions = array_filter(array_map('trim', explode(',', (string) ($in['exclusions'] ?? ''))));

		if ($exclusions !== []) {
			$body['exclusions'] = array_values($exclusions);
		}

		return $api->campaign('create', $device, [], $body);
	}
}
