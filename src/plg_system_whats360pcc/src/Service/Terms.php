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

namespace Whats360\Plugin\System\Whats360Pcc\Service;

defined('_JEXEC') or die;

/**
 * The terms and the support addresses, in one place.
 *
 * The Terms tab and the Guide's Support block both read from here, so a link is
 * changed once and both screens follow. The wording itself lives in the language
 * files; this class only names the keys and holds the addresses.
 *
 * @since  1.4.6
 */
final class Terms
{
	/**
	 * The points of the terms, in order.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.4.6
	 */
	public static function points(): array
	{
		return [
			'PLG_SYSTEM_WHATS360PCC_TERMS_P1',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P2',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P3',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P4',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P5',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P6',
			'PLG_SYSTEM_WHATS360PCC_TERMS_P7',
		];
	}

	/**
	 * The support block: the label key and the address it opens.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.4.6
	 */
	public static function support(): array
	{
		return [
			'PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_START'       => 'https://whats360.live/user/',
			'PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_WALKTHROUGH' => 'https://youtu.be/-T4ANjGTJ34',
			'PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_PLAYLIST'    => 'https://www.youtube.com/playlist?list=PLYCgFoF0S_CxXOUIHBJqlv88rwu_PrhuC',
			'PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_TICKET'      => 'https://whats360.live/user/tickets',
		];
	}

	/**
	 * The WhatsApp link, with the message the customer sends already written.
	 *
	 * @return  string
	 *
	 * @since   1.4.6
	 */
	public static function whatsapp(): string
	{
		return 'https://wa.me/201030741766?text=%D9%85%D8%B1%D8%AD%D8%A8%D9%8B%D8%A7%D8%8C%20%D8%AC%D8%A7%D9%8A%20%D9%85%D9%86%20%D8%A8%D9%84%D8%AC%D9%86%20Whats360%20Order%20Alerts%20%D8%B9%D9%84%D9%89%20%D8%AC%D9%88%D9%85%D9%84%D8%A7%20%D9%88%D8%B9%D8%A7%D9%8A%D8%B2%20%D9%85%D8%B3%D8%A7%D8%B9%D8%AF%D8%A9';
	}
}
