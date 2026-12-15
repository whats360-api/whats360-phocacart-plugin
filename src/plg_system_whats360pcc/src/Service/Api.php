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
 * The one place this plugin talks to the messaging service.
 *
 * Every screen and every event calls this class and nothing else, so the
 * transport lives here once: the base address, the token, the parameter names,
 * the response envelope and the error codes. Adding a screen later means
 * calling a method here, not writing a second HTTP client.
 *
 * The service answers with {success: true, message, response} or
 * {success: false, error}. Everything below is turned into one shape:
 * ['ok' => bool, 'code' => int, 'message' => string, 'data' => mixed, 'error' => string].
 *
 * @since  1.1.0
 */
final class Api
{
	/**
	 * Base address of the service API.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	public const BASE = 'https://whats360.live/api/v1';

	/**
	 * Account API token. Never written to a log, a page or an exception message.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $token;

	/**
	 * Seconds one request may take.
	 *
	 * @var    int
	 * @since  1.1.0
	 */
	private $timeout;

	/**
	 * Base address actually used. Defaults to the documented host.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	private $base;

	/**
	 * Other secrets to remove from any text before it reaches a log row: the
	 * HookURL secret and the Gemini key.
	 *
	 * @var    array<int, string>
	 * @since  1.5.13
	 */
	private $secrets = [];

	/**
	 * Constructor.
	 *
	 * @param   string  $token    Account API token.
	 * @param   int     $timeout  Seconds one request may take.
	 *
	 * @since   1.1.0
	 */
	public function __construct(string $token, int $timeout = 20, string $base = '')
	{
		$this->token   = trim($token);
		$this->timeout = $timeout > 0 ? $timeout : 20;
		$base          = rtrim(trim($base), '/');
		$this->base    = $base !== '' ? $base : self::BASE;
	}

	/**
	 * Whether a token is present.
	 *
	 * @return  bool
	 *
	 * @since   1.1.0
	 */
	public function hasToken(): bool
	{
		return $this->token !== '';
	}

	/**
	 * Send one text message.
	 *
	 * @param   string  $device   Device (instance) identifier.
	 * @param   string  $jid      Recipient as 201234567890@s.whatsapp.net.
	 * @param   string  $message  Message text.
	 * @param   string  $key      Idempotency key, so the service can drop a repeat of a request it already took.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function sendText(string $device, string $jid, string $message, string $key = ''): array
	{
		$params = ['instance_id' => $device, 'jid' => $jid, 'msg' => $message];

		if ($key !== '') {
			$params['idempotency_key'] = $key;
		}

		return $this->request('GET', 'send-text', $params);
	}

	/**
	 * Whether a failed request provably never left this server.
	 *
	 * A timeout, an empty reply or a connection reset can all happen after the
	 * request reached the service, so the message may have gone out. Everything
	 * else that fails before an answer - a host that does not resolve, a refused
	 * connection, a certificate that does not verify - fails before any byte of
	 * the request is accepted, and the send is free to try again.
	 *
	 * @param   string  $message  The transport error text.
	 *
	 * @return  string  unknown or failed.
	 *
	 * @since   1.6.0
	 */
	public static function stateForError(string $message): string
	{
		$unclear = '/timed out|timeout|too slow|empty reply|reset by peer|connection reset|broken pipe|premature|closed without|unexpected end/i';

		return preg_match($unclear, $message) ? 'unknown' : 'failed';
	}

	/**
	 * Send one media message. Same envelope as sendText, one parameter more.
	 *
	 * @param   string  $kind      image, video, audio or doc.
	 * @param   string  $device    Device identifier.
	 * @param   string  $jid       Recipient as 201234567890@s.whatsapp.net.
	 * @param   string  $url       Public URL of the file.
	 * @param   string  $caption   Caption, where the kind takes one.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function sendMedia(string $kind, string $device, string $jid, string $url, string $caption = ''): array
	{
		$map = [
			'image' => ['send-image', 'imageurl'],
			'video' => ['send-video', 'videourl'],
			'audio' => ['send-audio', 'audiourl'],
			'doc'   => ['send-doc', 'docurl'],
		];

		$kind = strtolower(trim($kind));

		if (!isset($map[$kind])) {
			return self::failure(0, 'unknown media kind');
		}

		$params = ['instance_id' => $device, 'jid' => $jid, $map[$kind][1] => $url];

		// Audio takes no caption on the documented surface.
		if ($caption !== '' && $kind !== 'audio') {
			$params['caption'] = $caption;
		}

		return $this->request('GET', $map[$kind][0], $params);
	}

	/**
	 * Connect, disconnect, show the QR, or delete a device.
	 *
	 * @param   string  $action  connect, disconnect, qr, qr-page or delete.
	 * @param   string  $device  Device identifier.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function device(string $action, string $device): array
	{
		$action = strtolower(trim($action));

		if (!\in_array($action, ['connect', 'disconnect', 'qr', 'qr-page', 'delete'], true)) {
			return self::failure(0, 'unknown device action');
		}

		return $this->request('GET', 'instances/' . $action, ['instance_id' => $device]);
	}

	/**
	 * Every device on the account.
	 *
	 * The service answers this one endpoint differently from the rest: the list
	 * sits under "instances", beside a "count", not under "response". Verified
	 * against the live service on 10 December 2026: `{"count":1,"instances":
	 * [{"id":…,"name":…,"channel":…,"status":"connected","phone":…, …}],
	 * "success":true}`. The device identifier the other calls want is that
	 * "id".
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function instances(): array
	{
		return $this->request('GET', 'instances', [], [], 'instances');
	}

	/**
	 * One device's connection state.
	 *
	 * @param   string  $device  Device identifier.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function instanceStatus(string $device): array
	{
		return $this->request('GET', 'instances/status', ['instance_id' => $device]);
	}

	/**
	 * Create a device.
	 *
	 * @param   string  $id    Requested device identifier.
	 * @param   string  $name  Display name.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function createInstance(string $id, string $name = ''): array
	{
		$params = ['id' => $id];

		if ($name !== '') {
			$params['name'] = $name;
		}

		return $this->request('GET', 'instances/create', $params);
	}

	/**
	 * Campaign calls, for the campaign screen that follows.
	 *
	 * @param   string  $action  list, create, recipients, start, pause, resume, stop, status or delete.
	 * @param   string  $device  Device identifier.
	 * @param   array   $params  Extra parameters (campaign_id, for instance).
	 * @param   array   $body    JSON body for the POST calls that take one.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public function campaign(string $action, string $device, array $params = [], array $body = []): array
	{
		$action = strtolower(trim($action));

		if (!\in_array($action, ['list', 'create', 'recipients', 'start', 'pause', 'resume', 'stop', 'status', 'delete'], true)) {
			return self::failure(0, 'unknown campaign action');
		}

		$path   = $action === 'list' ? 'campaigns' : 'campaigns/' . $action;
		$params = array_merge(['instance_id' => $device], $params);
		$method = \in_array($action, ['create', 'recipients', 'start', 'pause', 'resume', 'stop', 'delete'], true) ? 'POST' : 'GET';

		return $this->request($method, $path, $params, $body);
	}

	/**
	 * Run one request and normalise the answer.
	 *
	 * @param   string  $method  GET or POST.
	 * @param   string  $path    Path below the base, without a leading slash.
	 * @param   array   $params      Query parameters, token added here.
	 * @param   array   $body        JSON body, for the POST calls that take one.
	 * @param   string  $payloadKey  Key the answer's payload sits under. Almost
	 *                               every call answers under "response"; the
	 *                               device list answers under "instances".
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	private function request(string $method, string $path, array $params = [], array $body = [], string $payloadKey = 'response'): array
	{
		if ($this->token === '') {
			return self::failure(0, 'no token');
		}

		$params['token'] = $this->token;
		$url             = $this->base . '/' . ltrim($path, '/') . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
		$headers         = ['Accept' => 'application/json'];

		try {
			$http = (new HttpFactory())->getHttp(['follow_location' => 0]);

			if (strtoupper($method) === 'POST') {
				$headers['Content-Type'] = 'application/json';
				$response = $http->post($url, json_encode((object) $body), $headers, $this->timeout);
			} else {
				$response = $http->get($url, $headers, $this->timeout);
			}

			$code = (int) $response->getStatusCode();
			$raw  = (string) $response->getBody();
			$json = json_decode($raw, true);

			if (\is_array($json) && isset($json['success']) && $json['success'] === true) {
				return [
					'ok'      => true,
					'code'    => $code,
					'message' => isset($json['message']) ? (string) $json['message'] : '',
					'data'    => $json[$payloadKey] ?? $json['response'] ?? [],
					'error'   => '',
					'raw'     => $this->redact($raw),
					'state'   => 'sent',
				];
			}

			$error = \is_array($json) && isset($json['error']) ? (string) $json['error'] : self::codeMessage($code);

			return [
				'ok'      => false,
				'code'    => $code,
				'message' => '',
				'data'    => [],
				'error'   => $this->redact($error),
				'raw'     => $this->redact($raw),
				'state'   => 'failed',
			];
		} catch (\Throwable $e) {
			$error = $this->redact($e->getMessage());

			return [
				'ok'      => false,
				'code'    => 0,
				'message' => '',
				'data'    => [],
				'error'   => $error,
				'raw'     => '',
				'state'   => self::stateForError($error),
			];
		}
	}

	/**
	 * A failed answer, in the same shape as a real one.
	 *
	 * @param   int     $code     HTTP code, or 0 when no request was made.
	 * @param   string  $message  What went wrong.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.1.0
	 */
	public static function failure(int $code, string $message): array
	{
		return [
			'ok'      => false,
			'code'    => $code,
			'message' => '',
			'data'    => [],
			'error'   => $message,
			'raw'     => '',
			'state'   => 'failed',
		];
	}

	/**
	 * What an HTTP code means, in words, when the service sends no error text.
	 *
	 * @param   int  $code  HTTP code.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	private static function codeMessage(int $code): string
	{
		switch ($code) {
			case 400:
				return 'missing parameter';
			case 401:
				return 'token is not valid or has expired';
			case 403:
				return 'rate or message limit reached';
			case 404:
				return 'device not found';
			case 463:
				return 'this number has no open conversation window on WhatsApp yet';
			case 500:
				return 'service error';
			default:
				return 'request failed with HTTP ' . $code;
		}
	}

	/**
	 * Register one more secret to remove from log text.
	 *
	 * The token is known here already; the HookURL secret and the Gemini key
	 * arrive this way, so one redaction covers every secret the plugin holds.
	 *
	 * @param   string  $secret  The secret value. An empty one is ignored.
	 *
	 * @return  void
	 *
	 * @since   1.5.13
	 */
	public function addSecret(string $secret): void
	{
		$secret = trim($secret);

		if ($secret !== '' && !\in_array($secret, $this->secrets, true)) {
			$this->secrets[] = $secret;
		}
	}

	/**
	 * Remove every secret this plugin holds from any text before it reaches a
	 * log row: the token, the HookURL secret and the Gemini key, each as it was
	 * sent and URL-encoded. The token is removed exactly as it was before.
	 *
	 * @param   string  $text  Text that may contain a secret.
	 *
	 * @return  string
	 *
	 * @since   1.1.0
	 */
	public function redact(string $text): string
	{
		$secrets = $this->secrets;

		if ($this->token !== '' && !\in_array($this->token, $secrets, true)) {
			array_unshift($secrets, $this->token);
		}

		// Longest first: a secret that contains another one has to go whole, or
		// the shorter match leaves the rest of it in the text.
		usort($secrets, static fn (string $a, string $b): int => \strlen($b) <=> \strlen($a));

		foreach ($secrets as $secret) {
			$text = str_replace([$secret, rawurlencode($secret)], '***', $text);
		}

		return $text;
	}
}
