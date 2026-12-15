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

namespace Whats360\Plugin\System\Whats360Pcc\Admin\Tab;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Whats360\Plugin\System\Whats360Pcc\Admin\TabInterface;

/**
 * The Phoca Cart screen: which order events are on, and what they say.
 *
 * This is the store screen. On the WordPress build there is one of these per
 * store plugin, and this one registers exactly the same way.
 *
 * @since  1.1.0
 */
final class Whats360Tab implements TabInterface
{
	/**
	 * Plugin parameters.
	 *
	 * @var    Registry
	 * @since  1.1.0
	 */
	private $params;

	/**
	 * Constructor.
	 *
	 * @param   Registry  $params  Plugin parameters.
	 *
	 * @since   1.1.0
	 */
	public function __construct(Registry $params)
	{
		$this->params = $params;
	}

	/**
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function id(): string
	{
		return 'stores';
	}

	/**
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function label(): string
	{
		return Text::_('PLG_SYSTEM_WHATS360PCC_TAB_STORES');
	}

	/**
	 * The screen only applies where Phoca Cart is installed.
	 *
	 * @return  bool
	 *
	 * @since   1.1.0
	 */
	public function available(): bool
	{
		return true;
	}

	/**
	 * What the two order events are set to, in plain words.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function render(): string
	{
		$events = [
			'PLG_SYSTEM_WHATS360PCC_EVENT_CREATED'   => (int) $this->params->get('enable_created', 1),
			'PLG_SYSTEM_WHATS360PCC_EVENT_CONFIRMED' => (int) $this->params->get('enable_confirmed', 0),
			'PLG_SYSTEM_WHATS360PCC_EVENT_SHIPPED'   => (int) $this->params->get('enable_shipped', 0),
			'PLG_SYSTEM_WHATS360PCC_EVENT_DELIVERED' => (int) $this->params->get('enable_delivered', 0),
			'PLG_SYSTEM_WHATS360PCC_EVENT_CANCELLED' => (int) $this->params->get('enable_cancelled', 0),
			'PLG_SYSTEM_WHATS360PCC_EVENT_REFUNDED'  => (int) $this->params->get('enable_refunded', 0),
		];

		$html = '<p>' . Text::_('PLG_SYSTEM_WHATS360PCC_STORES_INTRO') . '</p>';
		$html .= '<table class="table"><tbody>';

		foreach ($events as $label => $on) {
			$html .= '<tr><td>' . htmlspecialchars((string) Text::_($label), ENT_QUOTES, 'UTF-8') . '</td><td>'
				. ($on ? Text::_('JON') : Text::_('JOFF')) . '</td></tr>';
		}

		$html .= '</tbody></table>';

		return $html;
	}
}
