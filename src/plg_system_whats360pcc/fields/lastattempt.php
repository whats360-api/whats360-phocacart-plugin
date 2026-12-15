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
use Joomla\Database\DatabaseInterface;

/**
 * Read-only panel: the newest row of the plugin's log table.
 *
 * It exists so an owner can see whether the last order attempt was written and
 * what the service answered, without a second screen and without the plugin
 * exposing any URL of its own.
 *
 * @since  1.1.1
 */
class JFormFieldLastAttempt extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.1.1
	 */
	protected $type = 'LastAttempt';

	/**
	 * Render the panel.
	 *
	 * @return  string
	 *
	 * @since   1.1.1
	 */
	protected function getInput(): string
	{
		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select('*')
				->from($db->quoteName('#__whats360pc_order_alerts_log'))
				->order($db->quoteName('id') . ' DESC');
			$db->setQuery($query, 0, 1);
			$row = $db->loadAssoc();
		} catch (\Throwable $e) {
			return '<div class="alert alert-warning">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
		}

		if (!$row) {
			return '<div class="alert alert-info">' . Text::_('PLG_SYSTEM_WHATS360PCC_LAST_NONE') . '</div>';
		}

		$html = '<table class="table table-sm table-striped"><tbody>';

		foreach ($row as $key => $value) {
			$html .= '<tr><th scope="row">' . htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') . '</th><td><code>'
				. htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</code></td></tr>';
		}

		$html .= '</tbody></table>';

		return $html;
	}
}
