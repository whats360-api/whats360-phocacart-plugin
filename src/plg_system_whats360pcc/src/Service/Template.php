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

namespace Whats360\Plugin\System\Whats360Pcc\Service;

defined('_JEXEC') or die;

/**
 * Turns a message template and a set of values into the text that is sent.
 *
 * The rule is the same one the WordPress build uses: a placeholder whose value
 * is empty takes its label with it, so the customer never reads
 * "Currency: ." A label is only removed when the placeholder sits at the end of
 * it, so a longer label is never cut in half.
 *
 * @since  1.1.0
 */
final class Template
{
	/**
	 * Every placeholder a message may use. The template field, the save check
	 * and the editor's variable list all read this one list.
	 *
	 * @var    array<int, string>
	 * @since  1.0.0
	 */
	public const VARIABLES = [
		'order_number',
		'order_total',
		'order_currency',
		'customer_name',
		'order_status',
		'tracking_link',
		'customer_phone',
		'site_name',
	];

	/**
	 * Fill a template.
	 *
	 * @param   string  $template  Template text with {placeholders}.
	 * @param   array   $data      Placeholder => value, braces included in the key.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public static function render(string $template, array $data): string
	{
		$replace = [];

		foreach ($data as $key => $value) {
			$replace[$key] = \is_scalar($value) ? (string) $value : '';
		}

		$text = $template;

		foreach ($replace as $key => $value) {
			if ($value !== '') {
				continue;
			}

			$text = (string) preg_replace(
				'/(^|[.!?।]\s+)[\p{L}\p{M} ]{2,24}:\s*' . preg_quote((string) $key, '/') . '\s*[.،।!?]?/u',
				'$1',
				$text
			);
		}

		$text = strtr($text, $replace);
		$text = (string) preg_replace('/\{[a-z_]+\}/', '', $text);
		$text = (string) preg_replace('/\s+([,،.।!?])/u', '$1', $text);
		$text = (string) preg_replace('/([,،])\s*\1/u', '$1', $text);
		$text = (string) preg_replace('/[ \t]{2,}/u', ' ', $text);

		return trim($text);
	}
}
