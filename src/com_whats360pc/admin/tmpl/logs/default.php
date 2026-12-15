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

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Whats360Pc\Component\Whats360Pc\Administrator\View\Logs\HtmlView $this */

$filters = [
	''        => Text::_('COM_WHATS360PC_ALL'),
	'sent'    => Text::_('COM_WHATS360PC_SENT'),
	'failed'  => Text::_('COM_WHATS360PC_FAILED'),
	'unknown' => Text::_('COM_WHATS360PC_UNKNOWN'),
	'skipped' => Text::_('COM_WHATS360PC_SKIPPED'),
];
?>
<div class="container-fluid">
	<h1><?php echo Text::_('COM_WHATS360PC_LOGS'); ?></h1>
	<p class="text-muted"><?php echo Text::_('COM_WHATS360PC_LOGS_INTRO'); ?></p>

	<?php if ($this->error !== '') : ?>
		<div class="alert alert-warning"><?php echo htmlspecialchars($this->error, ENT_QUOTES, 'UTF-8'); ?></div>
	<?php endif; ?>

	<ul class="nav nav-pills mb-3">
		<?php foreach ($filters as $key => $label) : ?>
			<li class="nav-item">
				<a class="nav-link<?php echo $this->status === $key ? ' active' : ''; ?>"
					href="<?php echo Route::_('index.php?option=com_whats360pc&view=logs' . ($key !== '' ? '&status=' . $key : '')); ?>">
					<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
					<span class="badge bg-secondary"><?php echo (int) ($key === '' ? array_sum($this->counts) : ($this->counts[$key] ?? 0)); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ($this->rows === []) : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_WHATS360PC_NO_ROWS'); ?></div>
	<?php else : ?>
		<table class="table table-striped table-sm align-middle">
			<thead>
				<tr>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_ID'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_CREATED'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_EVENT'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_ORDER'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_RECIPIENT'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_STATUS'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_HTTP'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_MESSAGE'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_REASON'); ?></th>
					<th scope="col"><?php echo Text::_('COM_WHATS360PC_COL_RESPONSE'); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->rows as $row) : ?>
					<tr>
						<td><?php echo (int) $row->id; ?></td>
						<td><?php echo htmlspecialchars((string) $row->created, ENT_QUOTES, 'UTF-8'); ?></td>
						<td><?php echo htmlspecialchars((string) $row->event, ENT_QUOTES, 'UTF-8'); ?></td>
						<td><?php echo (int) $row->order_id; ?></td>
						<td><?php echo htmlspecialchars((string) $row->recipient, ENT_QUOTES, 'UTF-8'); ?></td>
						<td><?php echo htmlspecialchars((string) $row->status, ENT_QUOTES, 'UTF-8'); ?></td>
						<td><?php echo (int) $row->http_code; ?></td>
						<td><small><?php echo htmlspecialchars((string) $row->message, ENT_QUOTES, 'UTF-8'); ?></small></td>
						<td><small><?php echo htmlspecialchars((string) ($row->reason ?? ''), ENT_QUOTES, 'UTF-8'); ?></small></td>
						<td><small><?php echo htmlspecialchars((string) $row->response, ENT_QUOTES, 'UTF-8'); ?></small></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
