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

use Joomla\Http\HttpFactory;

/**
 * The one send path. The store adapter calls this and never learns which
 * transport is in use.
 *
 * Two transports, one answer shape:
 *
 * - hookurl: POST the three fields the service maps (phone, message, name) to
 *   the HookURL the owner created in the dashboard. The URL is bound to one
 *   device, so the site holds no token and no device id. An optional secret
 *   travels as X-Hook-Secret. This is the primary path.
 * - api: GET /send-text with token, instance_id, jid and msg. This is the
 *   fallback for an owner who has not created a HookURL.
 *
 * Both return ['ok' => bool, 'code' => int, 'message' => string, 'data' => mixed,
 * 'error' => string, 'raw' => string] so the log row is written the same way
 * whichever path ran.
 *
 * @since  1.1.0
 */
final class Sender
{
	/**
	 * Which transport to use: hookurl or api.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $mode;

	/**
	 * HookURL, when the hookurl transport is used.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $hookUrl;

	/**
	 * Optional X-Hook-Secret value.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $hookSecret;

	/**
	 * API client, when the api transport is used.
	 *
	 * @var    Api|null
	 * @since  1.1.0
	 */
	private $api;

	/**
	 * Device identifier, when the api transport is used.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $device;

	/**
	 * Seconds one request may take.
	 *
	 * @var    int
	 * @since  1.1.0
	 */
	private $timeout;

	/**
	 * Constructor.
	 *
	 * @param   array  $config  mode, hook_url, hook_secret, token, device, ai_key, timeout.
	 *
	 * @since   1.1.0
	 */
	public function __construct(array $config)
	{
		// API is the default: it needs nothing configured on the account beyond
		// the token and device, while a receiving link sends nothing until an
		// Incoming webhook exists behind it.
		$this->mode       = strtolower(trim((string) ($config['mode'] ?? 'api'))) === 'hookurl' ? 'hookurl' : 'api';
		$this->hookUrl    = trim((string) ($config['hook_url'] ?? ''));
		$this->hookSecret = trim((string) ($config['hook_secret'] ?? ''));
		$this->device     = trim((string) ($config['device'] ?? ''));
		$this->timeout    = (int) ($config['timeout'] ?? 20);
		$this->api        = new Api((string) ($config['token'] ?? ''), $this->timeout, (string) ($config['base_url'] ?? ''));

		// Every secret the plugin holds comes out of a log row, not just the
		// token: a hook endpoint that echoes its request headers would otherwise
		// write the X-Hook-Secret value into the answer column in plain text.
		$this->api->addSecret($this->hookSecret);
		$this->api->addSecret((string) ($config['ai_key'] ?? ''));
	}

	/**
	 * Whether this configuration can send at all. Checked before an order is touched.
	 *
	 * @return  bool
	 *
	 * @since   1.1.0
	 */
	public function configured(): bool
	{
		if ($this->mode === 'api') {
			return $this->device !== '' && $this->api->hasToken();
		}

		return $this->hookUrl !== '';
	}

	/**
	 * Which transport is selected.
	 *
	 * @return  string
	 *
	 * @since   1.1.3
	 */
	public function mode(): string
	{
		return $this->mode;
	}

	/**
	 * What is missing before this configuration can send, as a language key.
	 *
	 * The answer names the field that is actually empty for the mode in play, so
	 * the log never tells an owner to fill in a token when the HookURL is what
	 * the selected mode needs.
	 *
	 * @return  string  Empty when nothing is missing.
	 *
	 * @since   1.1.3
	 */
	public function missing(): string
	{
		if ($this->mode === 'api') {
			$noToken  = !$this->api->hasToken();
			$noDevice = $this->device === '';

			if ($noToken && $noDevice) {
				return 'PLG_SYSTEM_WHATS360PCC_SKIP_NO_TOKEN_NO_DEVICE';
			}

			if ($noToken) {
				return 'PLG_SYSTEM_WHATS360PCC_SKIP_NO_TOKEN';
			}

			if ($noDevice) {
				return 'PLG_SYSTEM_WHATS360PCC_SKIP_NO_DEVICE';
			}

			return '';
		}

		return $this->hookUrl === '' ? 'PLG_SYSTEM_WHATS360PCC_SKIP_NO_HOOKURL' : '';
	}

	/**
	 * Send one message.
	 *
	 * @param   string  $jid      Recipient in JID form; the phone is taken from it for the HookURL.
	 * @param   string  $message  Message text.
	 * @param   string  $name     Customer name, for the webhook's name field.
	 * @param   string  $key      Idempotency key for this one message, empty when there is none.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function send(string $jid, string $message, string $name = '', string $key = ''): array
	{
		if (!$this->configured()) {
			return Api::failure(0, 'not configured');
		}

		if ($this->mode === 'api') {
			return $this->api->sendText($this->device, $jid, $message, $key);
		}

		return $this->post($jid, $message, $name, $key);
	}

	/**
	 * POST the mapped fields to the HookURL.
	 *
	 * @param   string  $jid      Recipient in JID form.
	 * @param   string  $message  Message text.
	 * @param   string  $name     Customer name.
	 * @param   string  $key      Idempotency key for this one message.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	private function post(string $jid, string $message, string $name, string $key = ''): array
	{
		// The API path keeps the JID exactly as it is, because that is the form the
		// service has been proven to accept there. The receiving link takes the
		// documented shape, which shows an international number with a leading +.
		$digits = preg_replace('/\D/', '', (string) preg_replace('/@.*$/', '', $jid));
		$phone  = $digits === '' ? '' : '+' . $digits;
		$body   = ['phone' => $phone, 'message' => $message, 'name' => $name];

		$headers = ['Accept' => 'application/json', 'Content-Type' => 'application/json'];

		if ($this->hookSecret !== '') {
			$headers['X-Hook-Secret'] = $this->hookSecret;
		}

		// The receiving link drops a repeat of the same key, so a request that is
		// sent twice - a retry after a timeout, or two requests for one order -
		// still reaches the customer once.
		if ($key !== '') {
			$headers['X-Idempotency-Key'] = $key;
		}

		try {
			$http     = (new HttpFactory())->getHttp(['follow_location' => 0]);
			$response = $http->post($this->hookUrl, json_encode($body), $headers, $this->timeout);
			$code     = (int) $response->getStatusCode();
			$raw      = (string) $response->getBody();
			$json     = json_decode($raw, true);
			$rawSafe  = $this->api->redact($raw);
			$verdict  = $this->verdict($code, \is_array($json) ? $json : null, $rawSafe);

			return [
				'ok'      => $verdict['ok'],
				'code'    => $code,
				'message' => $verdict['message'],
				'data'    => \is_array($json) ? $json : [],
				'error'   => $verdict['ok'] ? '' : $verdict['error'],
				'raw'     => $rawSafe,
				'state'   => $verdict['state'],
			];
		} catch (\Throwable $e) {
			$error = $this->api->redact($e->getMessage());

			return [
				'ok'      => false,
				'code'    => 0,
				'message' => '',
				'data'    => [],
				'error'   => $error,
				'raw'     => '',
				'state'   => Api::stateForError($error),
			];
		}
	}

	/**
	 * Decide what a receiving link's answer means.
	 *
	 * The link's success reply is not the API's envelope: it carries an
	 * "extracted" object holding the fields the mapping pulled out, alongside a
	 * status. A 2xx carrying those extracted fields, or a status this method
	 * recognises as acceptance, is a success. A status that clearly says failure
	 * is a failure. Anything else is reported as unconfirmed rather than guessed
	 * in either direction, and the raw body is kept either way.
	 *
	 * @param   int         $code     HTTP code.
	 * @param   array|null  $json     Decoded body, or null when it was not JSON.
	 * @param   string      $rawSafe  Body with every secret removed.
	 *
	 * @return  array<string, mixed>  ok, message, error, state.
	 *
	 * @since   1.2.2
	 */
	private function verdict(int $code, ?array $json, string $rawSafe): array
	{
		if ($code < 200 || $code >= 300) {
			return [
				'ok'      => false,
				'message' => '',
				'error'   => 'Whats360 refused the request (HTTP ' . $code . '): ' . mb_substr($rawSafe, 0, 300),
				'state'   => 'failed',
			];
		}

		$status = '';

		if (\is_array($json)) {
			foreach (['status', 'state', 'result'] as $key) {
				if (isset($json[$key]) && \is_scalar($json[$key])) {
					$status = strtolower(trim((string) $json[$key]));

					break;
				}
			}
		}

		$extracted = \is_array($json) && isset($json['extracted']) && \is_array($json['extracted']) ? $json['extracted'] : [];
		$hasFields = $extracted !== [] && (
			isset($extracted['message_field'])
			|| isset($extracted['phone_field'])
			|| isset($extracted['name_field'])
		);

		$good = ['success', 'ok', 'accepted', 'sent', 'queued', 'processed', 'received', '1', 'true'];
		$bad  = ['error', 'failed', 'failure', 'rejected', 'invalid', 'unauthorised', 'unauthorized', 'denied', '0', 'false'];

		if (\in_array($status, $bad, true)) {
			return [
				'ok'      => false,
				'message' => '',
				'error'   => 'Whats360 answered HTTP ' . $code . ' with status "' . $status . '": ' . mb_substr($rawSafe, 0, 300),
				'state'   => 'failed',
			];
		}

		if (\in_array($status, $good, true) || $hasFields) {
			$message = \is_array($json) && isset($json['message']) && \is_scalar($json['message']) ? (string) $json['message'] : '';

			return ['ok' => true, 'message' => $message, 'error' => '', 'state' => 'sent'];
		}

		return [
			'ok'      => false,
			'message' => '',
			'error'   => 'Whats360 answered HTTP ' . $code . ' but this plugin cannot tell whether a message was sent'
				. ($status !== '' ? ' (status "' . $status . '")' : ' (no status in the answer)')
				. '. The message may have gone out. The answer was: ' . mb_substr($rawSafe, 0, 300),
			'state'   => 'unknown',
		];
	}
}
