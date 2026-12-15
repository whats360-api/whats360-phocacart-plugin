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
 * The payment methods the service accepts, in one place.
 *
 * The guide renders this list instead of naming the methods in prose, so the
 * screen and the list can never disagree. It is the same list the WordPress
 * plugin draws with W360N_UI::payment_methods(): Visa, MasterCard, Vodafone
 * Cash, InstaPay and e-wallets.
 *
 * @since  1.2.7
 */
final class Payments
{
	/**
	 * The accepted methods, in the order they are shown.
	 *
	 * @var    array<int, string>
	 * @since  1.2.7
	 */
	private const METHODS = [
		'Visa',
		'MasterCard',
		'Vodafone Cash',
		'InstaPay',
		'e-wallets',
	];

	/**
	 * The list.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.2.7
	 */
	public static function methods(): array
	{
		return self::METHODS;
	}
}
