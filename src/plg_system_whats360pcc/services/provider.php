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

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Whats360\Plugin\System\Whats360Pcc\Extension\Whats360;

return new class () implements ServiceProviderInterface {
	/**
	 * Register the plugin with the service container.
	 *
	 * @param   Container  $container  The container.
	 *
	 * @return  void
	 */
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			static function (Container $container) {
				$plugin = new Whats360((array) PluginHelper::getPlugin('system', 'whats360pcc'));
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			}
		);
	}
};
