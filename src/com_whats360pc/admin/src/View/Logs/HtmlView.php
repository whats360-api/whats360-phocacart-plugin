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

namespace Whats360Pc\Component\Whats360Pc\Administrator\View\Logs;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * The log screen.
 *
 * @since  1.0.0
 */
class HtmlView extends BaseHtmlView
{
	/**
	 * Rows to show.
	 *
	 * @var    array<int, object>
	 * @since  1.0.0
	 */
	public $rows = [];

	/**
	 * Counts per status.
	 *
	 * @var    array<string, int>
	 * @since  1.0.0
	 */
	public $counts = [];

	/**
	 * Status filter in use.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	public $status = '';

	/**
	 * Error to show, if any.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	public $error = '';

	/**
	 * Display the view.
	 *
	 * @param   string|null  $tpl  Template name.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function display($tpl = null): void
	{
		$app          = Factory::getApplication();
		$status       = (string) $app->getInput()->getCmd('status', '');
		$this->status = \in_array($status, ['sent', 'failed', 'skipped'], true) ? $status : '';

		/** @var \Whats360Pc\Component\Whats360Pc\Administrator\Model\LogsModel $model */
		$model        = $this->getModel();
		$this->rows   = $model->getRows(100, $this->status);
		$this->counts = $model->getCounts();
		$this->error  = (string) $model->getError();

		ToolbarHelper::title(Text::_('COM_WHATS360PC_LOGS'), 'list');

		parent::display($tpl);
	}
}
