<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  com_whats360pc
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

namespace Whats360Pc\Component\Whats360Pc\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Default controller: shows the requested view, the log by default.
 *
 * The log holds recipient numbers and message text, so it is not enough that
 * Joomla hides the menu item from groups without the permission: this screen
 * refuses the request itself, for every view it serves.
 *
 * @since  1.0.0
 */
class DisplayController extends BaseController
{
	/**
	 * The default view.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	protected $default_view = 'logs';

	/**
	 * Refuse the screen to anyone who is not a Super User.
	 *
	 * @param   boolean  $cachable   Whether the view is cacheable.
	 * @param   boolean  $urlparams  URL parameters that make up the cache key.
	 *
	 * @return  static
	 *
	 * @throws  \Exception  403 when the user may not see the log.
	 *
	 * @since   1.1.2
	 */
	public function display($cachable = false, $urlparams = [])
	{
		$identity = Factory::getApplication()->getIdentity();

		if ($identity === null || !$identity->authorise('core.admin', 'com_whats360pc')) {
			throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		return parent::display($cachable, $urlparams);
	}
}
