<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  pkg_whats360_pc_alerts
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
use Joomla\Database\DatabaseInterface;

/**
 * Package install script.
 *
 * The only job here is to say one thing out loud when it is true: this product
 * needs Phoca Cart, and on a site without it the plugin installs and then sits
 * there doing nothing. It never blocks the install, never disables anything and
 * never throws. When Phoca Cart is there it says nothing at all.
 *
 * @since  1.2.3
 */
class Pkg_Whats360_pc_alertsInstallerScript
{
	/**
	 * Runs after the package's extensions have been installed.
	 *
	 * @param   string  $type     Install type.
	 * @param   object  $adapter  The installer adapter.
	 *
	 * @return  bool
	 *
	 * @since   1.2.3
	 */
	public function postflight($type, $adapter)
	{
		// Joomla runs postflight as the last step of an uninstall too, with the
		// route as $type. Enabling a plugin that has just been removed and telling
		// the owner it is ready to use would both be untrue.
		if ($type === 'uninstall') {
			return true;
		}

		// A fresh install should be ready to work, not waiting for someone to find
		// the plugin and switch it on. With empty settings the worst it can do is
		// write a skipped row that says why, which is the behaviour we want.
		$this->enablePlugin();
		$this->dropPluginUpdateSite();

		if ($this->hasStore()) {
			// One line, because a fresh install otherwise lands on an empty settings
			// screen with no idea what to fill in.
			try {
				Factory::getApplication()->enqueueMessage(
					'Whats360 Order Alerts for Phoca Cart is installed and enabled. Open System -> Manage -> Plugins, filter for "Whats360", '
					. 'open "Whats360 Order Alerts", fill in the API token and the device, then press "Send a test and show the answer" to send one real message.',
					'info'
				);
			} catch (\Throwable $e) {
				// A message that cannot be shown is not a reason to fail an install.
			}

			return true;
		}

		try {
			Factory::getApplication()->enqueueMessage(
				'Whats360 Order Alerts for Phoca Cart is installed, but no supported store was found on this site. Nothing will be sent until a store is installed: '
				. 'The Phoca Cart bridge is included in this package; any other store or extension can send through the onWhats360PcOrderAlert event. '
				. 'Then fill in the API token and the device under System -> Manage -> Plugins -> "Whats360 Order Alerts".',
				'warning'
			);
		} catch (\Throwable $e) {
			// A message that cannot be shown is not a reason to fail an install.
		}

		return true;
	}

	/**
	 * Runs on uninstall, before the package's own extensions are removed.
	 *
	 * The plugin's script removes the same table when it is uninstalled, but the
	 * package is what a customer uninstalls, and this script is the one we know
	 * runs. Both paths use DROP TABLE IF EXISTS, so whichever runs first the
	 * other is harmless.
	 *
	 * @param   object  $adapter  The installer adapter.
	 *
	 * @return  bool
	 *
	 * @since   1.2.3
	 */
	public function uninstall($adapter)
	{
		$this->dropLogTable();

		return true;
	}

	/**
	 * Remove the log table if it is still there.
	 *
	 * @return  void
	 *
	 * @since   1.2.3
	 */
	private function dropLogTable(): void
	{
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);
			$db->setQuery('DROP TABLE IF EXISTS ' . $db->quoteName('#__whats360pc_order_alerts_log'))->execute();
		} catch (\Throwable $e) {
			// A table that cannot be dropped must not stop the uninstall, but it must
			// not disappear quietly either: say it in the installer output.
			try {
				Factory::getApplication()->enqueueMessage(
					'The log table could not be removed: ' . $e->getMessage(),
					'error'
				);
			} catch (\Throwable $ignored) {
			}
		}
	}

	/**
	 * Switch the plugins on after install.
	 *
	 * @return  void
	 *
	 * @since   1.2.3
	 */
	private function enablePlugin(): void
	{
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);
			$db->setQuery(
				'UPDATE ' . $db->quoteName('#__extensions')
				. ' SET ' . $db->quoteName('enabled') . ' = 1'
				. ' WHERE ' . $db->quoteName('type') . ' = ' . $db->quote('plugin')
				. ' AND ' . $db->quoteName('element') . ' IN ('
				. implode(',', $db->quote(['whats360pcc', 'whats360pcb'])) . ')'
			)->execute();
		} catch (\Throwable $e) {
			// An install that cannot enable a plugin is still a valid install.
		}
	}

	/**
	 * Remove the update site the plugin used to declare for itself.
	 *
	 * Only the package registers an update site now, so a site that installed an
	 * earlier build must not keep a second entry pointing at the same URL. The
	 * plugin's own extension id is used, so the package's entry is never touched.
	 *
	 * @return  void
	 *
	 * @since   1.2.3
	 */
	private function dropPluginUpdateSite(): void
	{
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);

			$query = $db->getQuery(true)
				->select($db->quoteName('extension_id'))
				->from($db->quoteName('#__extensions'))
				->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
				->where($db->quoteName('element') . ' = ' . $db->quote('whats360pcc'))
				->where($db->quoteName('folder') . ' = ' . $db->quote('system'));
			$db->setQuery($query);
			$extensionId = (int) $db->loadResult();

			if ($extensionId < 1) {
				return;
			}

			$query = $db->getQuery(true)
				->select($db->quoteName('update_site_id'))
				->from($db->quoteName('#__update_sites_extensions'))
				->where($db->quoteName('extension_id') . ' = :eid')
				->bind(':eid', $extensionId, \Joomla\Database\ParameterType::INTEGER);
			$db->setQuery($query);
			$siteIds = (array) $db->loadColumn();

			if ($siteIds === []) {
				return;
			}

			$query = $db->getQuery(true)
				->delete($db->quoteName('#__update_sites_extensions'))
				->whereIn($db->quoteName('update_site_id'), $siteIds);
			$db->setQuery($query)->execute();

			foreach ($siteIds as $siteId) {
				$query = $db->getQuery(true)
					->select('COUNT(*)')
					->from($db->quoteName('#__update_sites_extensions'))
					->where($db->quoteName('update_site_id') . ' = :sid')
					->bind(':sid', $siteId, \Joomla\Database\ParameterType::INTEGER);
				$db->setQuery($query);

				if ((int) $db->loadResult() === 0) {
					$query = $db->getQuery(true)
						->delete($db->quoteName('#__update_sites'))
						->where($db->quoteName('id') . ' = :sid')
						->bind(':sid', $siteId, \Joomla\Database\ParameterType::INTEGER);
					$db->setQuery($query)->execute();
				}
			}
		} catch (\Throwable $e) {
			// A leftover update entry is untidy, not a reason to fail an install.
		}
	}

	/**
	 * Whether a store with a bridge in this package is on this site.
	 *
	 * @return  bool
	 *
	 * @since   1.6.0
	 */
	private function hasStore(): bool
	{
		foreach (['phocacart'] as $store) {
			if (is_dir(JPATH_ROOT . '/components/com_' . $store)) {
				return true;
			}

			if (is_dir(JPATH_ADMINISTRATOR . '/components/com_' . $store)) {
				return true;
			}
		}

		return false;
	}
}
