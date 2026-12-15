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
use Joomla\CMS\Uri\Uri;

/**
 * The HookURL setup steps, and a button that sends one test event and shows
 * exactly what the link answered.
 *
 * The steps live on the screen because a receiving link with no Incoming webhook
 * behind it answers 200 and sends nothing, and because the webhook only produces
 * a message when its WhatsApp auto reply box is filled in. Both are silent
 * failures an owner would otherwise never see.
 *
 * @since  1.2.1
 */
class JFormFieldHookSteps extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.2.1
	 */
	protected $type = 'HookSteps';

	/**
	 * Render the steps and the test button.
	 *
	 * @return  string
	 *
	 * @since   1.2.1
	 */
	protected function getInput(): string
	{
		// Both halves always render. The steps say in their own heading that they
		// are only needed in HookURL mode, which is better than a screen that hides
		// them until someone works out that the mode has to be saved first.
		$html = $this->renderSteps() . $this->renderTestButton();

		// This field must never render nothing. A settings screen that quietly
		// loses its test button is exactly the failure nobody notices.
		if (trim($html) === '') {
			$html = $this->renderTestButton();
		}

		return $html;
	}

	/**
	 * The four HookURL setup steps.
	 *
	 * @return  string
	 *
	 * @since   1.2.3
	 */
	private function renderSteps(): string
	{
		return '<div class="alert alert-info" style="max-width:60em">'
			. '<strong>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEPS_TITLE') . '</strong>'
			. '<div class="mt-2">' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEPS_ONLY') . '</div>'
			. '<ol class="mb-2 mt-2">'
			. '<li>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEP1') . '</li>'
			. '<li>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEP2') . '</li>'
			. '<li>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEP3') . '</li>'
			. '<li>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_STEP4') . '</li>'
			. '</ol>'
			. '<div class="mb-2">' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_NOTE_URL') . '</div>'
			. '<div>' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOK_NOTE') . '</div>'
			. '</div>';
	}

	/**
	 * The test button and the script behind it.
	 *
	 * @return  string
	 *
	 * @since   1.2.3
	 */
	private function renderTestButton(): string
	{
		$id    = 'whats360pc-test';
		$token = Session::getFormToken();
		$url   = Uri::root() . 'administrator/index.php?option=com_ajax&plugin=whats360pcc&group=system&format=json';

		return '<button type="button" class="btn btn-secondary" id="' . $id . '-button">'
			. Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_BUTTON') . '</button>'
			. '<div id="' . $id . '-out" class="mt-2" style="max-width:60em"></div>'
			. '<script>'
			. 'document.addEventListener("DOMContentLoaded",function(){'
			. 'var b=document.getElementById("' . $id . '-button");'
			. 'if(!b){return;}'
			. 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");}'
			. 'function val(n){var el=document.querySelector("[name=\'jform[params]["+n+"]\']");return el?el.value:"";}'
			. 'b.addEventListener("click",function(){'
			. 'var out=document.getElementById("' . $id . '-out");'
			. 'out.innerHTML="' . Text::_('PLG_SYSTEM_WHATS360PCC_HOOKTEST_WORKING') . '";'
			. 'var d=new FormData();'
			. 'd.append("' . $token . '","1");'
			. 'd.append("mode",val("mode"));'
			. 'd.append("hook_url",val("hook_url"));'
			. 'd.append("hook_secret",val("hook_secret"));'
			. 'd.append("token",val("token"));'
			. 'd.append("device",val("device"));'
			. 'd.append("base_url",val("base_url"));'
			. 'd.append("recipients",val("recipients"));'
			. 'fetch("' . $url . '",{method:"POST",body:d,credentials:"same-origin"})'
			. '.then(function(r){return r.text();})'
			. '.then(function(t){'
			. 'var box=document.createElement("div");var raw=t||"";var j=null;'
			. 'try{j=JSON.parse(raw);}catch(e){}'
			. 'var d2=null;'
			. 'if(j&&j.data){d2=Array.isArray(j.data)?j.data[0]:j.data;}'
			. 'if(!d2||typeof d2!=="object"){box.className="alert alert-warning";box.textContent=raw!==""?raw:"No answer came back from this site.";}'
			. 'else{var ok=!!d2.ok;box.className="alert "+(ok?"alert-success":"alert-danger");'
			. 'var head=d2.headline||d2.message||(ok?"OK":"No answer");'
			. 'var body=(d2.body===undefined||d2.body===null)?"":String(d2.body);'
			. 'box.innerHTML="<strong>"+esc(head)+"</strong>"+(body!==""?"<br><code>"+esc(body)+"</code>":"");}'
			. 'out.innerHTML="";out.appendChild(box);})'
			. '.catch(function(e){var box=document.createElement("div");box.className="alert alert-warning";box.textContent="The request did not complete: "+e.message;out.innerHTML="";out.appendChild(box);});'
			. '});'
			. '});'
			. '</script>';
	}
}
