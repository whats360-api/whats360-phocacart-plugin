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
 * The ordered list of admin screens.
 *
 * @since  1.1.0
 */
final class TabRegistry
{
	/**
	 * Screens, keyed by id, in the order they were added.
	 *
	 * @var    TabInterface[]
	 * @since  1.1.0
	 */
	private $tabs = [];

	/**
	 * Add a screen. Adding the same id twice replaces it, so a later screen can
	 * take over an earlier one without the registry knowing why.
	 *
	 * @param   TabInterface  $tab  The screen.
	 *
	 * @return  $this
	 *
	 * @since   1.1.0
	 */
	public function add(TabInterface $tab): self
	{
		$this->tabs[$tab->id()] = $tab;

		return $this;
	}

	/**
	 * Every registered screen, available or not.
	 *
	 * @return  TabInterface[]
	 *
	 * @since   1.1.0
	 */
	public function all(): array
	{
		return $this->tabs;
	}

	/**
	 * The screens that apply on this site.
	 *
	 * @return  TabInterface[]
	 *
	 * @since   1.1.0
	 */
	public function available(): array
	{
		$out = [];

		foreach ($this->tabs as $id => $tab) {
			if ($tab->available()) {
				$out[$id] = $tab;
			}
		}

		return $out;
	}

	/**
	 * One screen by id, or null.
	 *
	 * @param   string  $id  Screen id.
	 *
	 * @return  TabInterface|null
	 *
	 * @since   1.1.0
	 */
	public function get(string $id): ?TabInterface
	{
		return $this->tabs[$id] ?? null;
	}
}
