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

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
 * One message per event, and one per language inside each event.
 *
 * The value is a nested array: templates[event][language] = text. Joomla stores
 * the whole array as one parameter, so nothing here needs a table, and an
 * uninstall takes it with the rest of the settings.
 *
 * @since  1.2.8
 */
class JFormFieldTemplates extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.2.8
	 */
	protected $type = 'Templates';

	/**
	 * The events, in the order the plugin sends them.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.2.8
	 */
	public static function events(): array
	{
		return [
			'order_created'   => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_CREATED'),
			'order_confirmed' => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_CONFIRMED'),
			'order_shipped'   => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_SHIPPED'),
			'order_delivered' => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_DELIVERED'),
			'order_cancelled' => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_CANCELLED'),
			'order_refunded'  => Text::_('PLG_SYSTEM_WHATS360PCC_EVENT_REFUNDED'),
		];
	}

	/**
	 * The language codes the boxes are drawn for.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.2.8
	 */
	private function languages(): array
	{
		$list = (string) $this->form->getValue('template_languages', 'params', '');
		$list = str_replace(["\r", "\n", ";"], ',', $list);

		$out = [];

		foreach (explode(',', $list) as $tag) {
			$tag = trim($tag);

			if ($tag === '') {
				continue;
			}

			$out[] = $tag;
		}

		if ($out === []) {
			// Nothing declared: draw one box per event, in the site language.
			$out[] = (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
		}

		return array_values(array_unique($out));
	}


	/**
	 * Refuse a message that names a variable the plugin does not have.
	 *
	 * The screen marks the same thing as you type, but a value can arrive from an
	 * import or a copied parameter, so the check runs here too, on the way in.
	 * The single message box on the Plugin tab is checked from the same place,
	 * because it is filled by the same person in the same form.
	 *
	 * @param   mixed            $value  The field value.
	 * @param   string           $group  Group.
	 * @param   Registry|null    $input  Whole form data.
	 *
	 * @return  boolean|\RuntimeException
	 *
	 * @since   1.0.0
	 */
	public function validate($value, $group = null, $input = null)
	{
		$result = parent::validate($value, $group, $input);

		if ($result !== true) {
			return $result;
		}

		$texts = [];

		if (\is_array($value)) {
			array_walk_recursive(
				$value,
				static function ($item) use (&$texts) {
					if (\is_scalar($item)) {
						$texts[] = (string) $item;
					}
				}
			);
		} elseif (\is_scalar($value)) {
			$texts[] = (string) $value;
		}

		if ($input instanceof \Joomla\Registry\Registry) {
			$texts[] = (string) $input->get('template', '');
		}

		$known = array_flip(\Whats360\Plugin\System\Whats360Pcc\Service\Template::VARIABLES);

		foreach ($texts as $text) {
			if ($text === '' || !preg_match_all('/\{([a-z_]+)\}/', $text, $found)) {
				continue;
			}

			foreach ($found[1] as $name) {
				if (!isset($known[$name])) {
					return new \RuntimeException(Text::_('PLG_SYSTEM_WHATS360PCC_ERR_UNKNOWN_VARIABLE'));
				}
			}
		}

		return true;
	}
	/**
	 * Every variable a message may use, with the language key that explains it.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.0.0
	 */
	public static function variables(): array
	{
		$out = [];

		foreach (\Whats360\Plugin\System\Whats360Pcc\Service\Template::VARIABLES as $name) {
			$out[$name] = 'PLG_SYSTEM_WHATS360PCC_VAR_' . strtoupper($name);
		}

		return $out;
	}

	/**
	 * Escape for HTML output.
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
	 * The boxes, the variable list above each event, and the check that marks a
	 * variable the plugin does not know before the form is saved.
	 *
	 * @return  string
	 *
	 * @since   1.2.8
	 */
	protected function getInput(): string
	{
		$value = \is_array($this->value) ? $this->value : [];
		$langs = $this->languages();
		$vars  = self::variables();
		$html  = '<div class="whats360pc-templates">';

		foreach (self::events() as $event => $label) {
			$html .= '<div class="card mb-3"><div class="card-body">'
				. '<h4 class="card-title">' . $this->e($label) . '</h4>'
				. '<div class="mb-2 whats360pc-vars" data-event="' . $this->e($event) . '">'
				. '<span class="small text-muted me-2">'
				. $this->e(Text::_('PLG_SYSTEM_WHATS360PCC_TPL_VARIABLES'))
				. '</span>';

			foreach ($vars as $name => $descKey) {
				$html .= '<button type="button" class="btn btn-sm btn-outline-secondary me-1 mb-1 whats360pc-insert"'
					. ' data-event="' . $this->e($event) . '"'
					. ' data-var="' . $this->e('{' . $name . '}') . '"'
					. ' title="' . $this->e(Text::_($descKey)) . '">'
					. $this->e('{' . $name . '}') . '</button>';
			}

			$html .= '</div>';

			foreach ($langs as $lang) {
				$text = isset($value[$event][$lang]) ? (string) $value[$event][$lang] : '';
				$id   = 'whats360pc_tpl_' . $event . '_' . preg_replace('/[^A-Za-z0-9]/', '_', $lang);

				$html .= '<div class="mb-2">'
					. '<label class="form-label small" for="' . $id . '">'
					. $this->e($lang) . '</label>'
					. '<textarea class="form-control whats360pc-tpl" rows="3" id="' . $id . '"'
					. ' data-event="' . $this->e($event) . '"'
					. ' name="jform[params][templates][' . $event . '][' . $this->e($lang) . ']">'
					. $this->e($text)
					. '</textarea></div>';
			}

			$html .= '<div class="small text-danger whats360pc-tpl-error" data-event="'
				. $this->e($event) . '"></div>';

			$html .= '</div></div>';
		}

		$html .= '</div>';

		return $html . $this->script(array_keys($vars));
	}

	/**
	 * The small script that inserts a variable and marks one the plugin does not
	 * know. Server side, the same list is checked on save by the
	 * templatevariables rule, so a value that never saw this screen is caught too.
	 *
	 * @param   array<int, string>  $names  The variable names, without braces.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function script(array $names): string
	{
		$json = json_encode(array_values($names), JSON_THROW_ON_ERROR);
		$msg  = json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_TPL_UNKNOWN'), JSON_THROW_ON_ERROR);
		$last = json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_TPL_NONE'), JSON_THROW_ON_ERROR);

		return <<<JS
<script>
(function () {
	var known = {$json};
	var msg = {$msg};
	var none = {$last};
	var lastBox = null;

	document.querySelectorAll('.whats360pc-tpl').forEach(function (box) {
		box.addEventListener('focus', function () { lastBox = box; });
		box.addEventListener('input', function () { check(box); });
		check(box);
	});

	document.querySelectorAll('.whats360pc-insert').forEach(function (button) {
		button.addEventListener('click', function () {
			var event = button.getAttribute('data-event');
			var box = (lastBox && lastBox.getAttribute('data-event') === event)
				? lastBox
				: document.querySelector('.whats360pc-tpl[data-event="' + event + '"]');

			if (!box) {
				return;
			}

			var text = button.getAttribute('data-var');
			var start = box.selectionStart || 0;
			var end = box.selectionEnd || 0;
			box.value = box.value.slice(0, start) + text + box.value.slice(end);
			box.selectionStart = box.selectionEnd = start + text.length;
			box.focus();
			check(box);
		});
	});

	function check(box) {
		var found = [];
		var re = /\{([a-z_]+)\}/g;
		var match;

		while ((match = re.exec(box.value)) !== null) {
			if (known.indexOf(match[1]) === -1 && found.indexOf(match[1]) === -1) {
				found.push(match[1]);
			}
		}

		box.classList.toggle('is-invalid', found.length > 0);

		var out = document.querySelector('.whats360pc-tpl-error[data-event="' + box.getAttribute('data-event') + '"]');

		if (out) {
			out.textContent = found.length
				? msg.replace('%s', found.map(function (n) { return '{' + n + '}'; }).join(', '))
				: none;
		}
	}
})();
</script>
JS;
	}
}
