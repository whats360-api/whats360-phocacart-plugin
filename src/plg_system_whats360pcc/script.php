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
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;

/**
 * Creates the log table when the plugin is installed and removes it when the
 * plugin is uninstalled, together with the settings Joomla stored for it.
 *
 * @since  1.0.0
 */
final class PlgSystemWhats360InstallerScript implements InstallerScriptInterface
{
	/**
	 * Runs before the files are copied.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function preflight(string $type, InstallerAdapter $adapter): bool
	{
		return true;
	}

	/**
	 * Creates the log table. Called on install and on update, so an update
	 * never loses the rows already written.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function postflight(string $type, InstallerAdapter $adapter): bool
	{
		// Joomla runs postflight as the last step of an uninstall too, with the
		// route as $type. Creating the table there would undo the drop that just
		// happened, and the site would keep an empty table for ever.
		if ($type !== 'uninstall') {
			$this->createTable();
		}

		return true;
	}

	/**
	 * Runs on install, update and uninstall after the adapter has finished.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 * @param   string            $type     install, update or uninstall.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function install(InstallerAdapter $adapter): bool
	{
		$this->createTable();

		return true;
	}

	/**
	 * Runs on update.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function update(InstallerAdapter $adapter): bool
	{
		$this->createTable();

		return true;
	}

	/**
	 * Runs on uninstall, after Joomla has removed the files and the settings.
	 *
	 * @param   InstallerAdapter  $adapter  The installer adapter.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function uninstall(InstallerAdapter $adapter): bool
	{
		$db = Factory::getContainer()->get(DatabaseInterface::class);
		$db->setQuery('DROP TABLE IF EXISTS ' . $db->quoteName('#__whats360pc_order_alerts_log'))->execute();
		$db->setQuery('DROP TABLE IF EXISTS ' . $db->quoteName('#__whats360pc_order_alerts_claim'))->execute();

		return true;
	}

	/**
	 * Create the log table if it is not there yet.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	private function createTable(): void
	{
		$db      = Factory::getContainer()->get(DatabaseInterface::class);
		$charset = 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__whats360pc_order_alerts_log') . ' (
			' . $db->quoteName('id') . ' INT UNSIGNED NOT NULL AUTO_INCREMENT,
			' . $db->quoteName('created') . ' DATETIME NULL DEFAULT NULL,
			' . $db->quoteName('event') . ' VARCHAR(40) NOT NULL DEFAULT "",
			' . $db->quoteName('order_id') . ' INT UNSIGNED NOT NULL DEFAULT 0,
			' . $db->quoteName('recipient') . ' VARCHAR(190) NOT NULL DEFAULT "",
			' . $db->quoteName('status') . ' VARCHAR(20) NOT NULL DEFAULT "",
			' . $db->quoteName('http_code') . ' INT NOT NULL DEFAULT 0,
			' . $db->quoteName('message') . ' TEXT NULL,
			' . $db->quoteName('reason') . ' TEXT NULL,
			' . $db->quoteName('response') . ' TEXT NULL,
			PRIMARY KEY (' . $db->quoteName('id') . '),
			KEY ' . $db->quoteName('idx_order') . ' (' . $db->quoteName('order_id') . ', ' . $db->quoteName('event') . ')
		) ' . $charset;

		$db->setQuery($sql)->execute();

		$this->createClaimTable();

		$this->ensureColumns();
	}

	/**
	 * Create the claim table if it is not there yet.
	 *
	 * One row per message the plugin is about to send, with a unique index on the
	 * fingerprint. That index is the duplicate check: the insert either creates
	 * the row, which makes this request the only one allowed to send, or it is
	 * ignored because another request already holds it. An update never drops the
	 * table, so a claim that is still being written survives an upgrade.
	 *
	 * @return  void
	 *
	 * @since   1.6.0
	 */
	private function createClaimTable(): void
	{
		$db      = Factory::getContainer()->get(DatabaseInterface::class);
		$charset = 'DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

		$sql = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__whats360pc_order_alerts_claim') . ' (
			' . $db->quoteName('id') . ' INT UNSIGNED NOT NULL AUTO_INCREMENT,
			' . $db->quoteName('fingerprint') . ' CHAR(40) NOT NULL,
			' . $db->quoteName('created') . ' DATETIME NULL DEFAULT NULL,
			' . $db->quoteName('updated') . ' DATETIME NULL DEFAULT NULL,
			' . $db->quoteName('event') . ' VARCHAR(40) NOT NULL DEFAULT "",
			' . $db->quoteName('order_id') . ' INT UNSIGNED NOT NULL DEFAULT 0,
			' . $db->quoteName('recipient') . ' VARCHAR(190) NOT NULL DEFAULT "",
			' . $db->quoteName('outcome') . ' VARCHAR(10) NOT NULL DEFAULT "claimed",
			' . $db->quoteName('attempts') . ' INT UNSIGNED NOT NULL DEFAULT 1,
			' . $db->quoteName('http_code') . ' INT NOT NULL DEFAULT 0,
			PRIMARY KEY (' . $db->quoteName('id') . '),
			UNIQUE KEY ' . $db->quoteName('idx_fingerprint') . ' (' . $db->quoteName('fingerprint') . '),
			KEY ' . $db->quoteName('idx_order') . ' (' . $db->quoteName('order_id') . ', ' . $db->quoteName('event') . ')
		) ' . $charset;

		try {
			$db->setQuery($sql)->execute();
		} catch (\Throwable $e) {
			// A database that refuses the table leaves the plugin on the older
			// log based check rather than stopping every message.
		}
	}

	/**
	 * Add columns that newer versions need, without touching the rows already there.
	 *
	 * @return  void
	 *
	 * @since   1.2.3
	 */
	private function ensureColumns(): void
	{
		$db      = Factory::getContainer()->get(DatabaseInterface::class);
		$table   = '#__whats360pc_order_alerts_log';
		$columns = [];

		try {
			$columns = (array) $db->getTableColumns($table);
		} catch (\Throwable $e) {
			// If the table cannot be inspected there is nothing safe to do here.
			return;
		}

		if (!isset($columns['reason'])) {
			$sql = 'ALTER TABLE ' . $db->quoteName($table)
				. ' ADD COLUMN ' . $db->quoteName('reason') . ' TEXT NULL';

			try {
				$db->setQuery($sql)->execute();
			} catch (\Throwable $e) {
				// An older database that refuses the change keeps working; the
				// column is written by name and simply goes missing.
			}
		}
	}
}

return new PlgSystemWhats360InstallerScript();
