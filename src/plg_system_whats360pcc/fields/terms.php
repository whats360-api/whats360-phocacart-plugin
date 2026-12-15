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

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Whats360\Plugin\System\Whats360Pcc\Service\Terms;

/**
 * The terms of use, as a tab next to the Guide.
 *
 * The wording lives in the language files, one key per point, so the Arabic
 * screen shows the Arabic terms and the English screen shows the English ones,
 * and neither is a copy of the other. Nothing here is generated at run time: the
 * text a shop owner reads is the text that was approved.
 *
 * @since  1.4.0
 */
class JFormFieldTerms extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.4.0
	 */
	protected $type = 'Terms';

	/**
	 * The terms screen.
	 *
	 * @return  string
	 *
	 * @since   1.4.0
	 */
	public function getInput(): string
	{
		$html = '<div class="whats360pc-terms" id="whats360pc-terms">';
		$html .= '<h3>' . Text::_('PLG_SYSTEM_WHATS360PCC_TERMS_TITLE') . '</h3>';

		foreach (Terms::points() as $index => $key) {
			$html .= '<p><strong>' . ($index + 1) . '.</strong> ' . Text::_($key) . '</p>';
		}

		$html .= '<h4>' . Text::_('PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_TITLE') . '</h4><ul>';

		foreach (Terms::support() as $key => $url) {
			$html .= '<li><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">'
				. Text::_($key) . '</a></li>';
		}

		$html .= '<li><a href="' . htmlspecialchars(Terms::whatsapp(), ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">'
			. Text::_('PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_WHATSAPP') . '</a>: 201030741766</li>';
		$html .= '</ul></div>';

		return $html;
	}

	/**
	 * Nothing is stored for this field.
	 *
	 * @return  string
	 *
	 * @since   1.4.0
	 */
	public function getLabel(): string
	{
		return '';
	}
}
