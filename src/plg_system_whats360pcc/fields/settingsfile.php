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
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Export and import of the plugin's settings.
 *
 * Both buttons post to the plugin's AJAX entry point, which checks the same
 * capability as the rest of the screen and the form token. The file is built and
 * checked on the server; this field only shows the two buttons and hands the
 * bytes to the browser or back to the server.
 *
 * @since  1.0.0
 */
class JFormFieldSettingsfile extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	protected $type = 'Settingsfile';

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
	 * The two buttons and the file input.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	protected function getInput(): string
	{
		$token = Session::getFormToken();
		$ajax  = Route::_('index.php?option=com_ajax&plugin=whats360pcc&group=system&format=json', false);

		$html = '<div class="whats360pc-settingsfile" data-ajax="' . $this->e($ajax) . '">'
			. '<input type="hidden" name="' . $this->e($token) . '" value="1">'
			. '<p class="small text-muted">' . $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_SETTINGSFILE_INTRO')) . '</p>'
			. '<button type="button" class="btn btn-sm btn-primary" data-w360-sf="export">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_EXPORT')) . '</button>'
			. '<hr>'
			. '<div class="mb-2"><label class="form-label small" for="w360pc_sf_file">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_IMPORT_FILE')) . '</label>'
			. '<input class="form-control form-control-sm" type="file" id="w360pc_sf_file" accept="application/json,.json"></div>'
			. '<button type="button" class="btn btn-sm btn-success" data-w360-sf="import">'
			. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_IMPORT')) . '</button>'
			. '<div class="mt-2" data-w360-sf-out></div>'
			. '</div>';

		return $html . $this->script();
	}

	/**
	 * The script.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function script(): string
	{
		$labels = json_encode(
			[
				'failed'   => Text::_('PLG_SYSTEM_WHATS360PCC_IMPORT_FAILED'),
				'noFile'   => Text::_('PLG_SYSTEM_WHATS360PCC_IMPORT_NO_FILE'),
				'filename' => 'whats360-order-alerts-settings.json',
			],
			JSON_THROW_ON_ERROR
		);

		return <<<JS
<script>
(function () {
	var root = document.querySelector('.whats360pc-settingsfile');

	if (!root) {
		return;
	}

	var L = {$labels};
	var hidden = root.querySelector('input[type=hidden][name]');

	function post(data) {
		var body = new FormData();
		body.append(hidden.name, '1');

		Object.keys(data).forEach(function (key) { body.append(key, data[key]); });

		return fetch(root.getAttribute('data-ajax'), { method: 'POST', body: body, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (json) { return (json && json.data) ? json.data : json; });
	}

	function out(html) {
		var box = root.querySelector('[data-w360-sf-out]');

		if (box) {
			box.innerHTML = html;
		}
	}

	function esc(text) {
		return String(text === undefined || text === null ? '' : text).replace(/[&<>"]/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
		});
	}

	root.addEventListener('click', function (event) {
		var button = event.target.closest('[data-w360-sf]');

		if (!button) {
			return;
		}

		if (button.getAttribute('data-w360-sf') === 'export') {
			post({ action: 'export' }).then(function (result) {
				if (!result || !result.ok) {
					out('<div class="alert alert-danger py-1 px-2 small">' + esc((result && result.headline) || L.failed) + '</div>');

					return;
				}

				var blob = new Blob([JSON.stringify(result.file, null, 2)], { type: 'application/json' });
				var url = URL.createObjectURL(blob);
				var link = document.createElement('a');
				link.href = url;
				link.download = L.filename;
				document.body.appendChild(link);
				link.click();
				document.body.removeChild(link);
				URL.revokeObjectURL(url);
				out('<div class="alert alert-success py-1 px-2 small">' + esc(result.headline) + '</div>');
			});

			return;
		}

		var input = root.querySelector('#w360pc_sf_file');

		if (!input || !input.files || !input.files.length) {
			out('<div class="alert alert-warning py-1 px-2 small">' + esc(L.noFile) + '</div>');

			return;
		}

		input.files[0].text().then(function (text) {
			return post({ action: 'import', file_content: text });
		}).then(function (result) {
			if (!result || !result.ok) {
				out('<div class="alert alert-danger py-1 px-2 small">' + esc((result && result.headline) || L.failed) + '</div>');

				return;
			}

			out('<div class="alert alert-success py-1 px-2 small">' + esc(result.headline) + '</div>');
		});
	});
})();
</script>
JS;
	}
}
