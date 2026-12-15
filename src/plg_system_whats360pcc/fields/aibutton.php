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

use Joomla\CMS\Session\Session;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/**
 * The AI button: pick a situation, a tone and a language, and get a draft
 * written into the message field above.
 *
 * The button writes text and does nothing else. It never saves the form, never
 * sends a message, and the owner can edit or discard what it wrote before
 * anything is saved. When AI drafts are switched off the button is not shown
 * at all, so a screen with no key never offers something that cannot work.
 *
 * @since  1.2.5
 */
class JFormFieldAiButton extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.2.5
	 */
	protected $type = 'AiButton';

	/**
	 * The order situations the button can draft for. These must stay in step
	 * with Ai::EVENTS, which is what the server accepts.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	private const EVENTS = ['created', 'confirmed', 'shipped', 'delivered', 'cancelled', 'refunded'];

	/**
	 * Tones the button offers. Must stay in step with Ai::TONES.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	private const TONES = ['friendly', 'formal', 'casual', 'apologetic', 'enthusiastic'];

	/**
	 * Languages the button offers. Must stay in step with Ai::LANGUAGES.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	private const LANGUAGES = [
		'English', 'Arabic', 'French', 'Spanish', 'German', 'Italian', 'Portuguese',
		'Turkish', 'Dutch', 'Russian', 'Hindi', 'Indonesian', 'Urdu', 'Chinese (Simplified)',
	];

	/**
	 * The button, the three choices and the answer area.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	protected function getInput(): string
	{
		$params = $this->pluginParams();

		if (!(int) $params->get('ai_enabled', 0)) {
			return '<div class="alert alert-info" style="max-width:60em">'
				. Text::_('PLG_SYSTEM_WHATS360PCC_AI_OFF')
				. '</div>';
		}

		$event    = $this->current('ai_event', 'created');
		$tone     = $this->current('ai_tone', 'friendly');
		$language = $this->current('ai_language', 'English');
		$max      = (int) $params->get('ai_max_length', 320);
		$max      = $max < 40 ? 40 : ($max > 2000 ? 2000 : $max);

		$html = '<div class="whats360pc-ai" style="max-width:60em">'
			. '<div class="alert alert-info mb-2">' . Text::_('PLG_SYSTEM_WHATS360PCC_AI_NOTE') . '</div>'
			. '<div class="d-flex flex-wrap gap-3 align-items-end">'
			. $this->select('event', 'PLG_SYSTEM_WHATS360PCC_AI_EVENT', self::EVENTS, $event, 'PLG_SYSTEM_WHATS360PCC_EVENT_')
			. $this->select('tone', 'PLG_SYSTEM_WHATS360PCC_AI_TONE', self::TONES, $tone, 'PLG_SYSTEM_WHATS360PCC_TONE_')
			. $this->select('language', 'PLG_SYSTEM_WHATS360PCC_AI_LANGUAGE', self::LANGUAGES, $language, '')
			. '</div>'
			. '<div class="mt-3">'
			. '<button type="button" class="btn btn-primary" id="whats360pc-ai-go">'
			. Text::_('PLG_SYSTEM_WHATS360PCC_AI_BUTTON') . '</button>'
			. ' <span class="small text-muted">'
			. Text::sprintf('PLG_SYSTEM_WHATS360PCC_AI_LENGTH_NOTE', $max) . '</span>'
			. '</div>'
			. '<div id="whats360pc-ai-out" class="mt-2"></div>'
			. '<div class="mt-1"><a href="#" id="whats360pc-ai-undo" class="small d-none">'
			. Text::_('PLG_SYSTEM_WHATS360PCC_AI_UNDO') . '</a></div>'
			. '</div>';

		return $html . $this->script();
	}

	/**
	 * One labelled select.
	 *
	 * @param   string  $id       Field key, used in the element id.
	 * @param   string  $label    Language key of the label.
	 * @param   array   $values   The values to offer.
	 * @param   string  $current  The value to preselect.
	 * @param   string  $prefix   Language key prefix for each value, or empty to show the value itself.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function select(string $id, string $label, array $values, string $current, string $prefix): string
	{
		$html = '<div><label class="form-label small mb-1" for="whats360pc-ai-' . $id . '">'
			. Text::_($label) . '</label>'
			. '<select class="form-select" id="whats360pc-ai-' . $id . '">';

		foreach ($values as $value) {
			$text = $prefix !== '' ? Text::_($prefix . strtoupper($value)) : $value;

			$html .= '<option value="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"'
				. ((string) $value === $current ? ' selected' : '') . '>'
				. htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8') . '</option>';
		}

		return $html . '</select></div>';
	}

	/**
	 * The request the button makes, and what it does with the answer.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function script(): string
	{
		$token = Session::getFormToken();
		$url   = Uri::root() . 'administrator/index.php?option=com_ajax&plugin=whats360pcc&group=system&format=json';

		$js = 'document.addEventListener("DOMContentLoaded",function(){'
			. 'var b=document.getElementById("whats360pc-ai-go");'
			. 'if(!b){return;}'
			. 'var out=document.getElementById("whats360pc-ai-out");'
			. 'var undo=document.getElementById("whats360pc-ai-undo");'
			. 'var field=document.querySelector("[name=\'jform[params][template]\']");'
			. 'var previous=null;'
			. 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");}'
			. 'function val(id){var el=document.getElementById(id);return el?el.value:"";}'
			. 'function say(cls,head,body){out.innerHTML="";var box=document.createElement("div");'
			. 'box.className="alert "+cls;box.innerHTML="<strong>"+esc(head)+"</strong>"+(body?"<br><code>"+esc(body)+"</code>":"");'
			. 'out.appendChild(box);}'
			. 'if(undo){undo.addEventListener("click",function(e){e.preventDefault();'
			. 'if(field&&previous!==null){field.value=previous;fire();}undo.classList.add("d-none");});}'
			. 'function fire(){if(!field){return;}'
			. 'field.dispatchEvent(new Event("input",{bubbles:true}));'
			. 'field.dispatchEvent(new Event("change",{bubbles:true}));}'
			. 'b.addEventListener("click",function(){'
			. 'if(!field){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_NO_FIELD')) . ',"");return;}'
			. 'b.disabled=true;out.innerHTML="";var wait=document.createElement("div");'
			. 'wait.className="text-muted";wait.textContent=' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_AI_WORKING')) . ';out.appendChild(wait);'
			. 'var d=new FormData();'
			. 'd.append("' . $token . '","1");'
			. 'd.append("action","ai");'
			. 'd.append("event",val("whats360pc-ai-event"));'
			. 'd.append("tone",val("whats360pc-ai-tone"));'
			. 'd.append("language",val("whats360pc-ai-language"));'
			. 'fetch("' . $url . '",{method:"POST",body:d,credentials:"same-origin"})'
			. '.then(function(r){return r.text();})'
			. '.then(function(t){'
			. 'var j=null;try{j=JSON.parse(t);}catch(e){}'
			. 'var a=null;if(j&&j.data){a=Array.isArray(j.data)?j.data[0]:j.data;}'
			. 'if(!a||typeof a!=="object"){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_ANSWER')) . ',t||"");return;}'
			. 'if(!a.ok){say("alert-danger",a.headline||' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_EMPTY')) . ',a.body||"");return;}'
			. 'previous=field.value;field.value=a.text||"";fire();'
			. 'say("alert-success",a.headline||"", "");'
			. 'if(undo){undo.classList.remove("d-none");}'
			. '})'
			. '.catch(function(e){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_ANSWER')) . ',e.message||"");})'
			. '.then(function(){b.disabled=false;});'
			. '});'
			. '});';

		return '<script>' . $js . '</script>';
	}

	/**
	 * The plugin's saved parameters.
	 *
	 * @return  Registry
	 *
	 * @since   1.2.5
	 */
	private function pluginParams(): Registry
	{
		$plugin = PluginHelper::getPlugin('system', 'whats360pcc');

		return new Registry($plugin && !empty($plugin->params) ? $plugin->params : '{}');
	}

	/**
	 * A setting as it stands on screen, falling back to the saved value.
	 *
	 * @param   string  $name     Parameter name.
	 * @param   string  $default  Value when nothing is saved.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function current(string $name, string $default): string
	{
		$value = '';

		if ($this->form instanceof \Joomla\CMS\Form\Form) {
			$value = (string) $this->form->getValue($name, 'params');
		}

		if ($value === '') {
			$value = (string) $this->pluginParams()->get($name, $default);
		}

		return $value !== '' ? $value : $default;
	}
}
