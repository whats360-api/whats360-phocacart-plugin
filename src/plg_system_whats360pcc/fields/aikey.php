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

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;

/**
 * The Gemini API key: saved, never shown again.
 *
 * The box always renders empty, and a saved key is never written into the page,
 * so it cannot be read from the screen, the page source or a browser password
 * manager. Leaving the box empty on save keeps the key that is already stored;
 * typing a new one replaces it; ticking the box beside it removes the stored key.
 *
 * @since  1.2.5
 */
class JFormFieldAiKey extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.2.5
	 */
	protected $type = 'AiKey';

	/**
	 * An empty box, and whether a key is already saved.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	protected function getInput(): string
	{
		$saved = $this->saved() !== '';

		$html = '<input type="password" name="' . htmlspecialchars((string) $this->name, ENT_QUOTES, 'UTF-8') . '"'
			. ' id="' . htmlspecialchars((string) $this->id, ENT_QUOTES, 'UTF-8') . '"'
			. ' value="" autocomplete="new-password" spellcheck="false"'
			. ' class="form-control" style="max-width:32em"'
			. ' placeholder="' . htmlspecialchars(Text::_('PLG_SYSTEM_WHATS360PCC_AI_KEY_PLACEHOLDER'), ENT_QUOTES, 'UTF-8') . '" />';

		$html .= '<div class="small mt-1 ' . ($saved ? 'text-success' : 'text-muted') . '">'
			. Text::_($saved ? 'PLG_SYSTEM_WHATS360PCC_AI_KEY_SAVED' : 'PLG_SYSTEM_WHATS360PCC_AI_KEY_NONE')
			. '</div>';

		$html .= '<div class="form-check mt-2">'
			. '<input class="form-check-input" type="checkbox" value="1"'
			. ' name="' . htmlspecialchars('whats360_clear_' . (string) $this->fieldname, ENT_QUOTES, 'UTF-8') . '"'
			. ' id="' . htmlspecialchars((string) $this->id, ENT_QUOTES, 'UTF-8') . '_clear" />'
			. '<label class="form-check-label small" for="' . htmlspecialchars((string) $this->id, ENT_QUOTES, 'UTF-8') . '_clear">'
			. Text::_('PLG_SYSTEM_WHATS360PCC_AI_KEY_CLEAR')
			. '</label>'
			. '</div>';

		return $html;
	}

	/**
	 * Keep the saved key when the box is submitted empty.
	 *
	 * @param   mixed  $value  Submitted value.
	 * @param   mixed  $group  Group the field belongs to.
	 * @param   mixed  $input  The input object.
	 * @param   mixed  $form   The form.
	 *
	 * @return  mixed
	 *
	 * @since   1.2.5
	 */
	public function filter($value, $group = null, $input = null, $form = null)
	{
		$value = trim((string) parent::filter($value, $group, $input, $form));
		$value = (string) preg_replace('/\s+/u', '', $value);

		if ($value !== '') {
			return $value;
		}

		// An empty box keeps the saved key, unless the box beside it was ticked:
		// then the stored key goes and an empty string is saved.
		if ($this->cleared()) {
			return '';
		}

		return $this->saved();
	}

	/**
	 * Whether the box beside this field was ticked to remove the saved value.
	 *
	 * The tick box is not a form field, so it never reaches the saved settings:
	 * it is read from the request here, and only this field acts on it.
	 *
	 * @return  bool
	 *
	 * @since   1.5.13
	 */
	private function cleared(): bool
	{
		try {
			$flag = Factory::getApplication()->getInput()->post->get('whats360_clear_' . (string) $this->fieldname, '', 'string');
		} catch (\Throwable $e) {
			return false;
		}

		return trim((string) $flag) === '1';
	}

	/**
	 * The key that is stored now, or an empty string.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function saved(): string
	{
		$plugin = PluginHelper::getPlugin('system', 'whats360pcc');

		if (!$plugin || empty($plugin->params)) {
			return '';
		}

		return trim((string) (new Registry($plugin->params))->get('ai_key', ''));
	}
}
