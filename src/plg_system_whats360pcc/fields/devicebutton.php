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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

/**
 * The device button: ask the Whats360 account which devices it has, and put the
 * right instance id into the device box.
 *
 * The service names a device by its instance id, and the dashboard shows a
 * different label for the same device, so an owner who copies what the screen
 * shows gets "instance not found". This button removes that step: it asks the
 * service itself, and writes the answer into the box.
 *
 * It reads the token from the form when one was just typed, and from the saved
 * settings otherwise, exactly as the test button does. It writes nothing else,
 * never saves the form, and says plainly what went wrong when the token is
 * missing or the answer is not what this plugin knows.
 *
 * @since  1.0.0
 */
class JFormFieldDeviceButton extends FormField
{
	/**
	 * Field type.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	protected $type = 'DeviceButton';

	/**
	 * The button and the place its answer is written.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	protected function getInput(): string
	{
		$html = '<div id="whats360pc-device-out" class="mb-2" role="status" aria-live="polite"></div>';
		$html .= '<button type="button" class="btn btn-outline-primary" id="whats360pc-device-go">'
			. htmlspecialchars(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_BTN'), ENT_QUOTES, 'UTF-8')
			. '</button>';

		return $html . $this->script();
	}

	/**
	 * The label is the field's own label, so the button sits under its heading.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	protected function getLabel(): string
	{
		return '';
	}

	/**
	 * The request the button makes, and what it does with the answer.
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	private function script(): string
	{
		$token = Session::getFormToken();
		$url   = Uri::root() . 'administrator/index.php?option=com_ajax&plugin=whats360pcc&group=system&format=json';

		$js = 'document.addEventListener("DOMContentLoaded",function(){'
			. 'var b=document.getElementById("whats360pc-device-go");'
			. 'if(!b){return;}'
			. 'var out=document.getElementById("whats360pc-device-out");'
			. 'var device=document.querySelector("[name=\'jform[params][device]\']");'
			. 'var tokenBox=document.querySelector("[name=\'jform[params][token]\']");'
			. 'var baseBox=document.querySelector("[name=\'jform[params][base_url]\']");'
			. 'function esc(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;");}'
			. 'function say(cls,head,body){out.innerHTML="";var box=document.createElement("div");'
			. 'box.className="alert "+cls;'
			. 'box.innerHTML="<strong>"+esc(head)+"</strong>"+(body?"<br><code>"+esc(body)+"</code>":"");'
			. 'out.appendChild(box);}'
			. 'function fire(){if(!device){return;}'
			. 'device.dispatchEvent(new Event("input",{bubbles:true}));'
			. 'device.dispatchEvent(new Event("change",{bubbles:true}));}'
			. 'b.addEventListener("click",function(){'
			. 'if(!device){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_FIELD')) . ',"");return;}'
			. 'b.disabled=true;out.innerHTML="";var wait=document.createElement("div");'
			. 'wait.className="text-muted";wait.textContent=' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_WORKING')) . ';'
			. 'out.appendChild(wait);'
			. 'var d=new FormData();'
			. 'd.append("' . $token . '","1");'
			. 'd.append("action","device");'
			. 'd.append("token",tokenBox?tokenBox.value:"");'
			. 'd.append("base_url",baseBox?baseBox.value:"");'
			. 'fetch("' . $url . '",{method:"POST",body:d,credentials:"same-origin"})'
			. '.then(function(r){return r.text();})'
			. '.then(function(t){'
			. 'b.disabled=false;'
			. 'var j=null;try{j=JSON.parse(t);}catch(e){}'
			. 'var a=null;if(j&&j.data){a=Array.isArray(j.data)?j.data[0]:j.data;}'
			. 'if(!a||typeof a!=="object"){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_ANSWER')) . ',t||"");return;}'
			. 'if(!a.ok){say("alert-danger",a.headline||' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_ANSWER')) . ',a.body||"");return;}'
			. 'if(!a.device){say("alert-warning",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_SHAPE')) . ',a.body||"");return;}'
			. 'device.value=a.device;fire();'
			. 'say("alert-success",(a.headline||"")+" "+a.device,a.body||"");'
			. '})'
			. '.catch(function(e){b.disabled=false;'
			. 'say("alert-danger",' . json_encode(Text::_('PLG_SYSTEM_WHATS360PCC_DEVICE_ERR_ANSWER')) . ',String(e&&e.message?e.message:e));});'
			. '});'
			. '});';

		return '<script>' . $js . '</script>';
	}
}
