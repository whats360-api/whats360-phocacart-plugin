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

namespace Whats360\Plugin\System\Whats360Pcc\Admin;

defined('_JEXEC') or die;

/**
 * One screen in the plugin's admin area.
 *
 * Every screen is a class behind this interface, and the admin area asks the
 * registry for the list. That is how the WordPress build's tabs() works, and it
 * means a screen is added by writing a class and registering it, not by editing
 * a growing switch.
 *
 * @since  1.1.0
 */
interface TabInterface
{
	/**
	 * Stable identifier, used in the URL and as the array key.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function id(): string;

	/**
	 * Label shown to the shop owner.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function label(): string;

	/**
	 * Whether this screen applies on this site, for example whether Phoca Cart is installed.
	 *
	 * @return  bool
	 *
	 * @since   1.1.0
	 */
	public function available(): bool;

	/**
	 * The screen's HTML.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function render(): string;
}
