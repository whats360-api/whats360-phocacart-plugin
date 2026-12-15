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

defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Registry\Registry;
use Whats360\Plugin\System\Whats360Pcc\Service\Recipients;

/**
 * The Campaigns screen: the campaigns on a device, the form that creates one,
 * and the recipient list built from the shop's own orders.
 *
 * Every button talks to the plugin's one AJAX entry point, which checks the same
 * capability as the settings screen and the form token, so this field renders
 * markup and nothing else. A recipient only reaches the service after the admin
 * ticks it here.
 *
 * @since  1.0.0
 */
class JFormFieldCampaigns extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	protected $type = 'Campaigns';

	/**
	 * Escape for HTML.
	 *
	 * @param   string  $text  Text.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}

	/**
	 * One text input row.
	 *
	 * @param   string  $name   Field name.
	 * @param   string  $label  Language key or text.
	 * @param   string  $value  Value.
	 * @param   string  $type   Input type.
	 * @param   string  $hint   Help line.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function row(string $name, string $label, string $value = '', string $type = 'text', string $hint = ''): string
	{
		$id = 'w360pc_camp_' . preg_replace('/[^a-z0-9_]/i', '_', $name);

		return '<div class="mb-2"><label class="form-label small" for="' . $id . '">' . $this->e($label) . '</label>'
			. '<input class="form-control form-control-sm" type="' . $this->e($type) . '" id="' . $id . '"'
			. ' name="' . $this->e($name) . '" value="' . $this->e($value) . '">'
			. ($hint !== '' ? '<div class="form-text small">' . $this->e($hint) . '</div>' : '')
			. '</div>';
	}

	/**
	 * The screen.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	protected function getInput(): string
	{
		$plugin  = PluginHelper::getPlugin('system', 'whats360pcc');
		$saved   = new Registry((string) ($plugin->params ?? '{}'));
		$device  = (string) $saved->get('device', '');
		$country = (string) $saved->get('country_code', '');

		$token = Session::getFormToken();
		$ajax  = Route::_('index.php?option=com_ajax&plugin=whats360pcc&group=system&format=json', false);

		$statuses = [];

		try {
			$statuses = (new Recipients())->statuses();
		} catch (\Throwable $e) {
			$statuses = [];
		}

		$html = '<div class="whats360pc-campaigns" data-ajax="' . $this->e($ajax) . '">'
			. '<input type="hidden" name="' . $this->e($token) . '" value="1">';

		/* Campaigns on the device. */
		$html .= '<h4 class="mt-2">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_LIST_TITLE')) . '</h4>'
			. '<p class="small text-muted">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_LIST_INTRO')) . '</p>'
			. $this->row('camp_device', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_DEVICE'), $device, 'text', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_DEVICE_HINT'))
			. '<button type="button" class="btn btn-sm btn-primary" data-w360="list">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_LOAD')) . '</button>'
			. '<div class="mt-2" data-w360-out="list"></div>';

		/* Create. */
		$html .= '<hr><h4>' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_CREATE_TITLE')) . '</h4>'
			. '<p class="small text-muted">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_CREATE_INTRO')) . '</p>'
			. '<div class="row"><div class="col-md-6">'
			. $this->row('camp_name', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NAME'), '', 'text', '')
			. $this->row('camp_type', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_TYPE'), 'transactional', 'text', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_TYPE_HINT'))
			. $this->row('camp_timezone', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_TIMEZONE'), 'Africa/Cairo', 'text', '')
			. $this->row('camp_scheduled', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_SCHEDULED'), '', 'datetime-local', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_SCHEDULED_HINT'))
			. $this->row('camp_variables', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_VARIABLES'), '', 'text', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_VARIABLES_HINT'))
			. '</div><div class="col-md-6">'
			. $this->row('camp_daily', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_DAILY'), '500', 'number', '')
			. $this->row('camp_min_delay', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_MIN_DELAY'), '3000', 'number', '')
			. $this->row('camp_max_delay', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_MAX_DELAY'), '7000', 'number', '')
			. $this->row('camp_hours', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_HOURS'), '8-22', 'text', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_HOURS_HINT'))
			. $this->row('camp_exclusions', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_EXCLUSIONS'), '', 'text', '')
			. '</div></div>'
			. '<div class="mb-2"><label class="form-label small" for="w360pc_camp_message">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_MESSAGE')) . '</label>'
			. '<textarea class="form-control form-control-sm" rows="3" id="w360pc_camp_message" name="camp_message">'
			. '</textarea><div class="form-text small">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_MESSAGE_HINT')) . '</div></div>'
			. '<button type="button" class="btn btn-sm btn-success" data-w360="create">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_CREATE')) . '</button>'
			. '<div class="mt-2" data-w360-out="create"></div>';

		/* Recipients from the shop. */
		$html .= '<hr><h4>' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_RECIPIENTS_TITLE')) . '</h4>'
			. '<p class="small text-muted">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_RECIPIENTS_INTRO')) . '</p>';

		if ($statuses === []) {
			$html .= '<p class="small">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NO_STATUSES')) . '</p>';
		} else {
			$html .= '<div class="mb-2"><span class="form-label small d-block">'
				. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_STATUSES')) . '</span>';

			foreach ($statuses as $id => $title) {
				$html .= '<label class="form-check form-check-inline"><input class="form-check-input" type="checkbox"'
					. ' name="camp_status[]" value="' . (int) $id . '">'
					. '<span class="form-check-label small">' . $this->e($title) . '</span></label>';
			}

			$html .= '</div>'
				. '<button type="button" class="btn btn-sm btn-secondary" data-w360="recipients">'
				. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_LOAD_RECIPIENTS')) . '</button>'
				. '<div class="mt-2" data-w360-out="recipients"></div>'
				. $this->row('camp_target', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_TARGET'), '', 'text', Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_TARGET_HINT'))
				. '<button type="button" class="btn btn-sm btn-success" data-w360="add">'
				. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_ADD_SELECTED')) . '</button>'
				. '<div class="mt-2" data-w360-out="add"></div>';
		}

		$html .= '<input type="hidden" data-w360-country value="' . $this->e($country) . '">'
			. '</div>';

		return $html . $this->script();
	}

	/**
	 * The script that talks to the AJAX entry point.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function script(): string
	{
		$labels = json_encode(
			[
				'id'      => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_ID'),
				'name'    => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_NAME'),
				'status'  => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_STATUS'),
				'type'    => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_TYPE'),
				'act'     => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_ACTIONS'),
				'phone'   => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_PHONE'),
				'pick'    => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_COL_PICK'),
				'none'    => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_NONE'),
				'failed'  => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_FAILED'),
				'skipped' => Text::_('PLG_SYSTEM_WHATS360PCC_CAMP_SKIPPED'),
			],
			JSON_THROW_ON_ERROR
		);

		return <<<JS
<script>
(function () {
	var root = document.querySelector('.whats360pc-campaigns');

	if (!root) {
		return;
	}

	var L = {$labels};
	var tokenName = root.querySelector('input[type=hidden][name]').name;
	var tokenValue = '1';

	function post(data) {
		var body = new FormData();
		body.append(tokenName, tokenValue);

		Object.keys(data).forEach(function (key) {
			var value = data[key];

			if (Array.isArray(value)) {
				value.forEach(function (item, i) {
					if (typeof item === 'object') {
						Object.keys(item).forEach(function (k) {
							body.append(key + '[' + i + '][' + k + ']', item[k]);
						});
					} else {
						body.append(key + '[]', item);
					}
				});

				return;
			}

			body.append(key, value);
		});

		return fetch(root.getAttribute('data-ajax'), { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (json) {
				if (json && json.data && typeof json.data === 'object') {
					return json.data;
				}

				return json;
			});
	}

	function out(name, html) {
		var box = root.querySelector('[data-w360-out="' + name + '"]');

		if (box) {
			box.innerHTML = html;
		}
	}

	function esc(text) {
		return String(text === undefined || text === null ? '' : text).replace(/[&<>"]/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
		});
	}

	function report(name, result) {
		if (!result || result.ok) {
			out(name, '<div class="alert alert-success py-1 px-2 small">' + esc((result && (result.headline || '')) || 'OK') + '</div>');

			return;
		}

		out(name, '<div class="alert alert-danger py-1 px-2 small">' + esc(result.headline || L.failed) + '<br><code>'
			+ esc(typeof result.body === 'string' ? result.body : JSON.stringify(result.body)) + '</code></div>');
	}

	function device() {
		var input = root.querySelector('[name=camp_device]');

		return input ? input.value : '';
	}

	root.addEventListener('click', function (event) {
		var button = event.target.closest('[data-w360]');

		if (!button) {
			return;
		}

		var what = button.getAttribute('data-w360');

		if (what === 'list') {
			post({ action: 'campaign', op: 'list', device: device() }).then(function (result) {
				var rows = (result && result.body && result.body.campaigns) || [];

				if (!rows.length) {
					out('list', '<p class="small text-muted">' + esc(L.none) + '</p>');

					return;
				}

				var html = '<table class="table table-sm"><thead><tr><th>' + esc(L.id) + '</th><th>' + esc(L.name)
					+ '</th><th>' + esc(L.status) + '</th><th>' + esc(L.type) + '</th><th>' + esc(L.act) + '</th></tr></thead><tbody>';

				rows.forEach(function (c) {
					var id = esc(c.id || '');
					var acts = ['start', 'pause', 'resume', 'stop', 'delete'].map(function (a) {
						return '<button type="button" class="btn btn-sm btn-outline-secondary me-1" data-w360="act" data-campaign="' + id
							+ '" data-act="' + a + '">' + a + '</button>';
					}).join('');

					html += '<tr><td><code>' + id + '</code></td><td>' + esc(c.name) + '</td><td>' + esc(c.status)
						+ '</td><td>' + esc(c.campaign_type) + '</td><td>' + acts + '</td></tr>';
				});

				out('list', html + '</tbody></table>');
			});

			return;
		}

		if (what === 'act') {
			post({
				action: 'campaign',
				op: 'act',
				device: device(),
				campaign_id: button.getAttribute('data-campaign'),
				campaign_action: button.getAttribute('data-act')
			}).then(function (result) { report('list', result); });

			return;
		}

		if (what === 'create') {
			var value = function (name) {
				var input = root.querySelector('[name=' + name + ']');

				return input ? input.value : '';
			};
			var hours = value('camp_hours').split('-');
			var message = root.querySelector('[name=camp_message]');

			post({
				action: 'campaign',
				op: 'create',
				device: device(),
				name: value('camp_name'),
				message_content: message ? message.value : '',
				campaign_type: value('camp_type'),
				timezone: value('camp_timezone'),
				scheduled_at_local: value('camp_scheduled'),
				variables: value('camp_variables'),
				exclusions: value('camp_exclusions'),
				daily_limit: value('camp_daily'),
				min_delay_ms: value('camp_min_delay'),
				max_delay_ms: value('camp_max_delay'),
				send_hour_start: (hours[0] || '8').trim(),
				send_hour_end: (hours[1] || '22').trim()
			}).then(function (result) { report('create', result); });

			return;
		}

		if (what === 'recipients') {
			var statuses = Array.prototype.map.call(root.querySelectorAll('[name="camp_status[]"]:checked'), function (box) {
				return box.value;
			});

			post({ action: 'recipients', statuses: statuses }).then(function (result) {
				if (!result || !result.ok) {
					report('recipients', result);

					return;
				}

				var list = result.recipients || [];

				if (!list.length) {
					out('recipients', '<p class="small text-muted">' + esc(L.none) + '</p>');

					return;
				}

				var html = '<p class="small text-muted">' + esc(L.skipped) + ': ' + esc(result.skipped || 0) + '</p>'
					+ '<table class="table table-sm"><thead><tr><th>' + esc(L.pick) + '</th><th>' + esc(L.phone)
					+ '</th><th>' + esc(L.name) + '</th></tr></thead><tbody>';

				list.forEach(function (r, i) {
					html += '<tr><td><input type="checkbox" class="form-check-input" data-w360-pick data-phone="' + esc(r.phone)
						+ '" data-name="' + esc(r.name) + '" id="w360pc_pick_' + i + '"></td><td><code>' + esc(r.phone)
						+ '</code></td><td>' + esc(r.name) + '</td></tr>';
				});

				out('recipients', html + '</tbody></table>');
			});

			return;
		}

		if (what === 'add') {
			var picked = Array.prototype.map.call(root.querySelectorAll('[data-w360-pick]:checked'), function (box) {
				return { phone: box.getAttribute('data-phone'), name: box.getAttribute('data-name') };
			});
			var target = root.querySelector('[name=camp_target]');

			post({
				action: 'campaign',
				op: 'recipients',
				device: device(),
				campaign_id: target ? target.value : '',
				recipients: picked
			}).then(function (result) { report('add', result); });
		}
	});
})();
</script>
JS;
	}
}
