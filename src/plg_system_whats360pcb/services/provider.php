<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  plg_system_whats360pcb
 *
 * @copyright   (C) 2026 Whats360
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Whats360\Plugin\System\Whats360Pcb\Extension\Whats360;

return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			static function (Container $container) {
				$plugin = new Whats360((array) PluginHelper::getPlugin('system', 'whats360pcb'));
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			}
		);
	}
};
