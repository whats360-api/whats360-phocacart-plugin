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

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Whats360\Plugin\System\Whats360Pcc\Service\Payments;
use Whats360\Plugin\System\Whats360Pcc\Service\Terms;

/**
 * The guide: one section per tab, the steps from a fresh install to a message
 * arriving, the real names of the screens and fields, and the links that lead
 * somewhere.
 *
 * Each section carries a stable id. The question mark in each tab header jumps
 * here: it switches to this tab and scrolls to the section for that tab. The
 * ids are the contract between the two, so a tab with an icon always has a
 * section, and a section never points at a tab that is not there.
 *
 * The steps stay short on purpose. The full documentation lives outside the
 * plugin, so this screen points at it instead of copying it, and every link
 * here is one that was opened and checked before it shipped.
 *
 * @since  1.2.6
 */
class JFormFieldGuide extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.2.6
	 */
	protected $type = 'Guide';

	/**
	 * The tab each section explains: the tab title as Joomla draws it, and the
	 * id of the section here. The Guide tab itself is not in this list.
	 *
	 * @return  array<string, string>
	 *
	 * @since   1.2.9
	 */
	public static function sections(): array
	{
		return [
			'PLG_SYSTEM_WHATS360PCC_TAB_PLUGIN'    => 'whats360pc-guide-plugin',
			'PLG_SYSTEM_WHATS360PCC_TAB_TEMPLATES' => 'whats360pc-guide-templates',
			'PLG_SYSTEM_WHATS360PCC_TAB_AI'        => 'whats360pc-guide-ai',
			'PLG_SYSTEM_WHATS360PCC_TAB_TERMS'     => 'whats360pc-guide-terms',
		];
	}

	/**
	 * The guide.
	 *
	 * @return  string
	 *
	 * @since   1.2.6
	 */
	protected function getInput(): string
	{
		// The list lives in the plugin's own service class. Register the plugin
		// namespace first, so the tab still draws if the map is not loaded yet.
		if (!class_exists(Payments::class)) {
			\JLoader::registerNamespace(
				'Whats360\\Plugin\\System\\Whats360Pcc',
				JPATH_PLUGINS . '/system/whats360pcc/src',
				false,
				false,
				'psr4'
			);
		}

		$html = '<div class="whats360pc-guide" style="max-width:60em">'
			. '<div class="alert alert-info">' . Text::_('PLG_SYSTEM_WHATS360PCC_GUIDE_INTRO') . '</div>';

		foreach (self::sections() as $titleKey => $id) {
			$html .= '<section id="' . $id . '" class="mb-4" tabindex="-1">'
				. '<h3 class="h4">' . Text::_($titleKey) . '</h3>'
				. '<p>' . Text::_('PLG_SYSTEM_WHATS360PCC_GUIDE_' . $this->suffix($id) . '_INTRO') . '</p>'
				. '<ol class="mb-0">';

			foreach ($this->steps($id) as $step) {
				$html .= '<li class="mb-2">' . Text::_($step) . '</li>';
			}

			$html .= '</ol></section>';
		}

		$html .= '<div class="card"><div class="card-body">'
			. '<h4 class="card-title">' . Text::_('PLG_SYSTEM_WHATS360PCC_GUIDE_LINKS_TITLE') . '</h4>'
			. '<ul>';

		foreach ($this->links() as $label => $link) {
			$html .= '<li>' . $label . ': <a href="' . htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') . '"'
				. ' target="_blank" rel="noopener noreferrer">'
				. htmlspecialchars($link['text'], ENT_QUOTES, 'UTF-8') . '</a></li>';
		}

		$html .= '</ul>'
			. '<h4 class="card-title mt-3">' . Text::_('PLG_SYSTEM_WHATS360PCC_GUIDE_PAY_TITLE') . '</h4>'
			. '<p class="mb-1">' . Text::_('PLG_SYSTEM_WHATS360PCC_GUIDE_PAY_INTRO') . '</p>'
			. '<ul class="mb-0">';

		foreach (Payments::methods() as $method) {
			$html .= '<li>' . htmlspecialchars($method, ENT_QUOTES, 'UTF-8') . '</li>';
		}

		$html .= '</ul></div></div>'
			. $this->script()
			. '</div>';

		return $html;
	}

	/**
	 * "whats360pc-guide-ai" becomes "AI", so the language keys stay readable.
	 *
	 * @param   string  $id  Section id.
	 *
	 * @return  string
	 *
	 * @since   1.2.9
	 */
	private function suffix(string $id): string
	{
		return strtoupper(str_replace('-', '_', substr($id, \strlen('whats360pc-guide-'))));
	}

	/**
	 * The steps that belong to one section.
	 *
	 * @param   string  $id  Section id.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.2.9
	 */
	private function steps(string $id): array
	{
		$suffix = $this->suffix($id);
		$steps  = [];

		foreach ([1, 2, 3, 4, 5, 6] as $n) {
			$key = 'PLG_SYSTEM_WHATS360PCC_GUIDE_' . $suffix . '_STEP' . $n;

			if (Text::_($key) !== $key) {
				$steps[] = $key;
			}
		}

		return $steps;
	}

	/**
	 * The links. Every address here was opened and checked before it shipped.
	 *
	 * @return  array<string, array{text: string, url: string}>
	 *
	 * @since   1.2.6
	 */
	private function links(): array
	{
		$links = [];

		foreach (Terms::support() as $key => $url) {
			$links[Text::_($key)] = ['text' => $url, 'url' => $url];
		}

		$links[Text::_('PLG_SYSTEM_WHATS360PCC_TERMS_SUPPORT_WHATSAPP')] = [
			'text' => 'wa.me/201030741766',
			'url'  => Terms::whatsapp(),
		];

		return $links;
	}

	/**
	 * The question mark in each tab header.
	 *
	 * It is a real link with a title and an aria-label, so the keyboard reaches
	 * it and a screen reader names it. Clicking it opens the Guide tab and puts
	 * the reader on that tab's section.
	 *
	 * @return  string
	 *
	 * @since   1.2.9
	 */
	private function script(): string
	{
		$map = [];

		foreach (self::sections() as $titleKey => $id) {
			$map[Text::_($titleKey)] = $id;
		}

		$json = json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

		return '<script>(function(){'
			. 'var map=' . $json . ';'
			. 'function go(id){'
			. 'var tab=null;'
			. 'document.querySelectorAll("[role=tab]").forEach(function(t){'
			. 'if(t.textContent.trim()===' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_TAB_GUIDE')) . ')tab=t;});'
			. 'if(tab)tab.click();'
			. 'setTimeout(function(){'
			. 'var s=document.getElementById(id);'
			. 'if(!s)return;s.scrollIntoView({block:"start"});'
			. 'window.scrollBy(0,-90);'
			. 'try{s.focus({preventScroll:true});}catch(e){s.focus();}'
			. '},60);}'
			. 'document.addEventListener("DOMContentLoaded",function(){'
			. 'document.querySelectorAll("[role=tab]").forEach(function(t){'
			. 'var id=map[t.textContent.trim()];'
			. 'if(!id||t.querySelector(".whats360pc-help"))return;'
			. 'var a=document.createElement("a");'
			. 'a.className="whats360pc-help ms-1";'
			. 'a.href="#"+id;'
			. 'a.title=' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_HELP_TITLE')) . ';'
			. 'a.setAttribute("aria-label",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_HELP_TITLE')) . '+" "+t.textContent.trim());'
			. 'a.innerHTML="<span aria-hidden=\"true\">?</span>";'
			. 'a.addEventListener("click",function(e){e.preventDefault();e.stopPropagation();go(id);});'
			. 'a.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();e.stopPropagation();go(id);}});'
			. 't.appendChild(a);});});'
			. '})();</script>';
	}
}
