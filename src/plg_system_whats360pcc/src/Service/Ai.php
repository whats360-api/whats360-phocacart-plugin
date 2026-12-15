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
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

/**
 * Writes a draft message with Google Gemini, from the shop owner's own settings.
 *
 * One place only: the button next to the message field calls this through
 * com_ajax, and nothing else in the plugin does. The key travels in the request
 * header to Google and nowhere else: it is never written to a log, an answer or
 * a page.
 *
 * A draft is text and nothing more. Nothing here sends a message, and the
 * answer is only ever written into the message field for the owner to edit.
 *
 * @since  1.2.5
 */
final class Ai
{
	/**
	 * Address of the generateContent method, with the model appended.
	 *
	 * @var    string
	 * @since  1.2.5
	 */
	public const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * The placeholders this plugin really substitutes, and the only ones a draft
	 * may contain. Anything else the model writes in braces is removed.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	public const PLACEHOLDERS = ['{order_number}', '{order_total}', '{order_currency}', '{customer_name}', '{site_name}'];

	/**
	 * The order situations the button can draft for.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	public const EVENTS = ['created', 'confirmed', 'shipped', 'delivered', 'cancelled', 'refunded'];

	/**
	 * Tones the button offers.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	public const TONES = ['friendly', 'formal', 'casual', 'apologetic', 'enthusiastic'];

	/**
	 * Languages the button offers.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	public const LANGUAGES = [
		'English',
		'Arabic',
		'French',
		'Spanish',
		'German',
		'Italian',
		'Portuguese',
		'Turkish',
		'Dutch',
		'Russian',
		'Hindi',
		'Indonesian',
		'Urdu',
		'Chinese (Simplified)',
	];

	/**
	 * Gemini models the owner can pick. All of them take text and return text.
	 *
	 * @var    array<int, string>
	 * @since  1.2.5
	 */
	public const MODELS = [
		'gemini-2.5-flash',
		'gemini-2.5-flash-lite',
		'gemini-2.5-pro',
		'gemini-3-flash-preview',
		'gemini-3.1-flash-lite',
		'gemini-3.1-flash-lite-preview',
		'gemini-3.1-pro-preview',
		'gemini-3.1-pro-preview-customtools',
		'gemini-3.5-flash',
		'gemini-3.5-flash-lite',
		'gemini-3.6-flash',
		'gemini-3.7-flash',
		'gemini-3.8-flash',
		'gemini-4-carbon',
		'gemini-4-hydrogen',
		'gemini-4-neon',
		'gemini-flash-latest',
		'gemini-flash-lite-latest',
		'gemini-pro-latest',
	];

	/**
	 * What the model is for. Kept short: the rules travel with the request.
	 *
	 * @var    string
	 * @since  1.2.5
	 */
	private const SYSTEM = 'You write short transactional WhatsApp messages for an online shop. You answer with the message text only: no quotes, no headings, no explanation, no markdown.';

	/**
	 * Plugin parameters.
	 *
	 * @var    Registry
	 * @since  1.2.5
	 */
	private $params;

	/**
	 * Seconds one request to Google may take.
	 *
	 * @var    int
	 * @since  1.2.5
	 */
	private $timeout = 30;

	/**
	 * Constructor.
	 *
	 * @param   Registry  $params  Plugin parameters.
	 *
	 * @since   1.2.5
	 */
	public function __construct(Registry $params)
	{
		$this->params = $params;
	}

	/**
	 * Whether the owner turned AI drafts on.
	 *
	 * @return  bool
	 *
	 * @since   1.2.5
	 */
	public function enabled(): bool
	{
		return (int) $this->params->get('ai_enabled', 0) === 1;
	}

	/**
	 * The model in use, always one of the offered ones.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	public function model(): string
	{
		$model = (string) $this->params->get('ai_model', 'gemini-3.5-flash-lite');

		return \in_array($model, self::MODELS, true) ? $model : 'gemini-3.5-flash-lite';
	}

	/**
	 * The longest message a draft may be, in characters.
	 *
	 * @return  int
	 *
	 * @since   1.2.5
	 */
	public function maxLength(): int
	{
		$max = (int) $this->params->get('ai_max_length', 320);

		if ($max < 40) {
			$max = 40;
		}

		if ($max > 2000) {
			$max = 2000;
		}

		return $max;
	}

	/**
	 * Write one draft.
	 *
	 * @param   string  $event     One of EVENTS; anything else falls back to the first.
	 * @param   string  $tone      One of TONES; anything else falls back to the first.
	 * @param   string  $language  One of LANGUAGES; anything else falls back to English.
	 *
	 * @return  array{ok: bool, headline: string, body: string, text: string}
	 *
	 * @since   1.2.5
	 */
	public function draft(string $event, string $tone, string $language): array
	{
		if (!$this->enabled()) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_AI_ERR_DISABLED');
		}

		$key = trim((string) $this->params->get('ai_key', ''));

		if ($key === '') {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_AI_ERR_NO_KEY');
		}

		$event    = \in_array($event, self::EVENTS, true) ? $event : self::EVENTS[0];
		$tone     = \in_array($tone, self::TONES, true) ? $tone : self::TONES[0];
		$language = \in_array($language, self::LANGUAGES, true) ? $language : self::LANGUAGES[0];
		$max      = $this->maxLength();

		$payload = [
			'systemInstruction' => [
				'parts' => [['text' => self::SYSTEM]],
			],
			'contents'          => [
				[
					'role'  => 'user',
					'parts' => [['text' => $this->prompt($event, $tone, $language, $max)]],
				],
			],
			'generationConfig'  => [
				'temperature'     => 0.85,
				'maxOutputTokens' => (int) min(4096, max(256, (int) ceil($max * 1.5))),
			],
		];

		$url = self::ENDPOINT . rawurlencode($this->model()) . ':generateContent';

		try {
			$http     = (new HttpFactory())->getHttp(['follow_location' => 0]);
			$response = $http->post(
				$url,
				json_encode($payload),
				['Content-Type' => 'application/json', 'x-goog-api-key' => $key],
				$this->timeout
			);
		} catch (\Throwable $e) {
			return $this->fail(
				'PLG_SYSTEM_WHATS360PCC_AI_ERR_UNREACHABLE',
				$this->redact($e->getMessage(), $key)
			);
		}

		$code = (int) $response->getStatusCode();
		$raw  = (string) $response->getBody();
		$json = json_decode($raw, true);
		$json = \is_array($json) ? $json : [];

		if ($code < 200 || $code > 299) {
			$message = isset($json['error']['message']) ? (string) $json['error']['message'] : '';

			return $this->fail(
				'PLG_SYSTEM_WHATS360PCC_AI_ERR_HTTP',
				$this->redact($message !== '' ? $message : Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_NO_DETAIL'), $key),
				$code
			);
		}

		$text = '';

		foreach ((array) ($json['candidates'][0]['content']['parts'] ?? []) as $part) {
			if (isset($part['text'])) {
				$text .= (string) $part['text'];
			}
		}

		$text = $this->clean($text, $max);

		if ($text === '') {
			$block = (string) ($json['promptFeedback']['blockReason'] ?? '');

			if ($block !== '') {
				return $this->fail('PLG_SYSTEM_WHATS360PCC_AI_ERR_BLOCKED', $block);
			}

			return $this->fail('PLG_SYSTEM_WHATS360PCC_AI_ERR_EMPTY');
		}

		return [
			'ok'       => true,
			'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_AI_OK'),
			'body'     => $this->model(),
			'text'     => $text,
		];
	}

	/**
	 * The models this key can actually use for text.
	 *
	 * Google is the only authority here: a model id that is not in this answer is
	 * not offered by the settings screen and is not accepted by a draft.
	 *
	 * @return  array{ok: bool, headline: string, body: string, models: array<int, array{id: string, name: string}>}
	 *
	 * @since   1.2.5
	 */
	public function models(): array
	{
		$key = trim((string) $this->params->get('ai_key', ''));

		if ($key === '') {
			return ['ok' => false, 'headline' => Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_NO_KEY'), 'body' => '', 'models' => []];
		}

		try {
			$http     = (new HttpFactory())->getHttp(['follow_location' => 0]);
			$response = $http->get('https://generativelanguage.googleapis.com/v1beta/models?pageSize=1000', ['x-goog-api-key' => $key], $this->timeout);
		} catch (\Throwable $e) {
			return [
				'ok'       => false,
				'headline' => Text::sprintf('PLG_SYSTEM_WHATS360PCC_AI_ERR_UNREACHABLE', $this->redact($e->getMessage(), $key)),
				'body'     => '',
				'models'   => [],
			];
		}

		$code = (int) $response->getStatusCode();
		$json = json_decode((string) $response->getBody(), true);
		$json = \is_array($json) ? $json : [];

		if ($code < 200 || $code > 299) {
			$message = isset($json['error']['message']) ? (string) $json['error']['message'] : Text::_('PLG_SYSTEM_WHATS360PCC_AI_ERR_NO_DETAIL');

			return [
				'ok'       => false,
				'headline' => Text::sprintf('PLG_SYSTEM_WHATS360PCC_AI_ERR_HTTP', $code, $this->redact($message, $key)),
				'body'     => '',
				'models'   => [],
			];
		}

		$models = [];

		foreach ((array) ($json['models'] ?? []) as $model) {
			$name    = (string) ($model['name'] ?? '');
			$id      = str_starts_with($name, 'models/') ? substr($name, 7) : $name;
			$methods = (array) ($model['supportedGenerationMethods'] ?? []);

			if ($id === '' || !str_starts_with($id, 'gemini-') || !\in_array('generateContent', $methods, true)) {
				continue;
			}

			// Chat models only: an image, audio, live, computer-use, robotics or
			// embedding model cannot write a message, so it is never offered.
			if (preg_match('/(embedding|tts|image|live|audio|transcribe|computer-use|computer_use|robotic|veo|imagen)/i', $id)) {
				continue;
			}

			$models[] = ['id' => $id, 'name' => (string) ($model['displayName'] ?? $id)];
		}

		usort($models, static fn (array $a, array $b): int => strcmp($a['id'], $b['id']));

		return ['ok' => true, 'headline' => (string) \count($models), 'body' => '', 'models' => $models];
	}

	/**
	 * The instruction sent to the model.
	 *
	 * @param   string  $event     Situation key.
	 * @param   string  $tone      Tone key.
	 * @param   string  $language  Language name.
	 * @param   int     $max       Longest message, in characters.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function prompt(string $event, string $tone, string $language, int $max): string
	{
		$situations = [
			'created'     => 'The shop has just received a new order and thanks the customer for it.',
			'confirmed'   => 'The order has just been confirmed, which means the payment went through.',
			'shipped'     => 'The order has just been shipped.',
			'delivered'   => 'The order has just been delivered.',
			'cancelled'   => 'The order has just been cancelled.',
			'refunded'    => 'The order has just been refunded.',
		];

		$tones = [
			'friendly'     => 'warm and friendly, like a shop that knows its customer',
			'formal'       => 'formal and polite, with no slang and no contractions',
			'casual'       => 'relaxed and casual, with short sentences',
			'apologetic'   => 'sorry and reassuring, taking responsibility without excuses',
			'enthusiastic' => 'upbeat and enthusiastic',
		];

		$lines = [
			'Write one WhatsApp message that an online shop sends to one customer.',
			'',
			'Situation: ' . ($situations[$event] ?? $situations['created']),
			'Tone: ' . ($tones[$tone] ?? $tones['friendly']) . '.',
			'Language: write the whole message in ' . $language . '. Do not mix in another language.',
			'',
			'You may use these placeholders, exactly as written, and only where they read naturally:',
			'{order_number} the order number, {order_total} the order total, {order_currency} the currency code, {customer_name} the customer name, {site_name} the shop name.',
			'',
			'Rules:',
			'- Use no other placeholder, variable, bracket or field. Nothing in curly braces except the five above.',
			'- Do not invent a tracking number, a link, a date, a discount, a delivery time or a product name.',
			'- Keep it under ' . $max . ' characters.',
			'- Plain text, at most one emoji, no markdown, no quotes around the message.',
			'- Answer with the message only.',
		];

		return implode("\n", $lines);
	}

	/**
	 * Turn the model's answer into the text that goes into the field.
	 *
	 * Removes wrapping quotes and code fences, removes every placeholder this
	 * plugin does not substitute, tidies the spacing, and cuts the text to the
	 * owner's maximum at a word boundary.
	 *
	 * @param   string  $text  Raw answer.
	 * @param   int     $max   Longest message, in characters.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function clean(string $text, int $max): string
	{
		$text = trim($text);
		$text = (string) preg_replace('/^```[a-zA-Z]*\s*|\s*```$/u', '', $text);
		$strip = " \t\n\r\"'`“”‘’*_" . \chr(0) . \chr(11);
		$text  = trim($text, $strip);

		$text = (string) preg_replace_callback(
			'/\{[^{}\n]{1,40}\}/u',
			static function (array $m): string {
				return \in_array($m[0], self::PLACEHOLDERS, true) ? $m[0] : '';
			},
			$text
		);

		$text = (string) preg_replace('/[ \t]{2,}/u', ' ', $text);
		$text = (string) preg_replace('/\s+([,،.;:!?])/u', '$1', $text);
		$text = (string) preg_replace('/\n{3,}/u', "\n\n", $text);
		$text = trim($text);

		if ($max > 0 && mb_strlen($text, 'UTF-8') > $max) {
			$cut   = mb_substr($text, 0, $max, 'UTF-8');
			$space = mb_strrpos($cut, ' ', 0, 'UTF-8');

			if ($space !== false && $space > (int) ($max * 0.6)) {
				$cut = mb_substr($cut, 0, (int) $space, 'UTF-8');
			}

			$text = rtrim($cut, " \t\n\r,،;:.-");
		}

		return trim($text);
	}

	/**
	 * Take the key out of anything that might reach a screen or a log.
	 *
	 * @param   string  $text  Text that may contain the key.
	 * @param   string  $key   The key itself.
	 *
	 * @return  string
	 *
	 * @since   1.2.5
	 */
	private function redact(string $text, string $key): string
	{
		$text = trim($text);

		if ($key !== '') {
			$text = str_replace([$key, rawurlencode($key)], '***', $text);
		}

		return mb_substr($text, 0, 400, 'UTF-8');
	}

	/**
	 * One failure, in the shape the screen already understands.
	 *
	 * @param   string  $key   Language key of the message.
	 * @param   mixed   $arg   Value for the message, when it takes one.
	 * @param   int     $code  HTTP code, when there is one.
	 *
	 * @return  array{ok: bool, headline: string, body: string, text: string}
	 *
	 * @since   1.2.5
	 */
	private function fail(string $key, $arg = null, int $code = 0): array
	{
		$headline = Text::_($key);

		if ($arg !== null && $arg !== '') {
			$headline = $code > 0
				? Text::sprintf($key, $code, (string) $arg)
				: Text::sprintf($key, (string) $arg);
		} elseif ($code > 0) {
			$headline = Text::sprintf($key, $code, '');
		}

		return ['ok' => false, 'headline' => $headline, 'body' => '', 'text' => ''];
	}
}
