<?php
/**
 * @package     Whats360 Order Alerts
 * @subpackage  plg_system_whats360pcc
 *
 * @copyright   (C) 2026 Whats360
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * SPDX-License-Identifier: GPL-2.0-or-later
 */

namespace Whats360\Plugin\System\Whats360Pcc\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Moves the plugin's settings out to a file and back.
 *
 * Three rules decide the shape of this class.
 *
 * A secret never leaves the site. The API token, the HookURL secret and the
 * Gemini key are left out of the export and named in a note inside the file, so
 * a settings file can be mailed or dropped in a shared folder without handing
 * over the account. A masked value was rejected as the alternative: importing a
 * mask over a working token breaks sending in a way nobody sees until an order
 * is missed.
 *
 * An import validates everything before it writes anything, so a wrong or
 * foreign file cannot leave half the settings applied.
 *
 * An import only ever writes keys the plugin actually declares, and it keeps the
 * secrets the site already has.
 *
 * @since  1.0.0
 */
final class SettingsFile
{
	/**
	 * Format marker, so a file that is not ours is recognised at once.
	 *
	 * @var    string
	 * @since  1.0.0
	 */
	public const FORMAT = 'whats360-order-alerts-settings';

	/**
	 * Format version.
	 *
	 * @var    int
	 * @since  1.0.0
	 */
	public const VERSION = 1;

	/**
	 * Parameters that are never written out.
	 *
	 * @var    array<int, string>
	 * @since  1.0.0
	 */
	public const SECRETS = ['token', 'hook_secret', 'ai_key'];

	/**
	 * Database.
	 *
	 * @var    DatabaseInterface
	 * @since  1.0.0
	 */
	private $db;

	/**
	 * Constructor.
	 *
	 * @param   ?DatabaseInterface  $db  Database, for tests.
	 *
	 * @since   1.0.0
	 */
	public function __construct(?DatabaseInterface $db = null)
	{
		$this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);
	}

	/**
	 * Every parameter name the plugin's own form declares.
	 *
	 * Read from the manifest, so the list cannot drift away from the fields the
	 * screen really has.
	 *
	 * @return  array<int, string>
	 *
	 * @since   1.0.0
	 */
	public function knownKeys(): array
	{
		$file = JPATH_PLUGINS . '/system/whats360pcc/whats360pcc.xml';

		if (!is_file($file)) {
			return [];
		}

		$xml = simplexml_load_file($file);

		if ($xml === false) {
			return [];
		}

		$out = [];

		foreach ($xml->xpath('//field[@name]') ?: [] as $field) {
			$name = (string) $field['name'];

			if ($name !== '' && $name !== 'campaigns' && !\in_array($name, self::SECRETS, true)) {
				$out[$name] = $name;
			}
		}

		return array_values($out);
	}

	/**
	 * The file contents for a download.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	public function export(): array
	{
		$params = $this->savedParams();
		$values = [];

		foreach ($this->knownKeys() as $key) {
			if ($params->exists($key)) {
				$values[$key] = $params->get($key);
			}
		}

		return [
			'format'      => self::FORMAT,
			'format_ver'  => self::VERSION,
			'element'     => 'whats360pcc',
			'type'        => 'plugin',
			'folder'      => 'system',
			'exported_at' => gmdate('c'),
			'secrets'     => [
				'omitted' => array_values(self::SECRETS),
				'note'    => Text::_('PLG_SYSTEM_WHATS360PCC_IMPORT_SECRETS_NOTE'),
			],
			'settings'    => $values,
		];
	}

	/**
	 * Validate a file and, only then, apply it.
	 *
	 * @param   string  $json  The uploaded file as text.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	public function import(string $json): array
	{
		$data = json_decode(trim($json), true);

		if (!\is_array($data)) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_NOT_JSON');
		}

		if (($data['format'] ?? '') !== self::FORMAT) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_NOT_OURS');
		}

		if ((int) ($data['format_ver'] ?? 0) !== self::VERSION) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_VERSION');
		}

		if (($data['element'] ?? '') !== 'whats360pcc') {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_OTHER_PLUGIN');
		}

		$settings = $data['settings'] ?? null;

		if (!\is_array($settings)) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_NO_SETTINGS');
		}

		$known  = array_flip($this->knownKeys());
		$values = [];
		$ignored = 0;

		foreach ($settings as $key => $value) {
			$key = (string) $key;

			if (\in_array($key, self::SECRETS, true)) {
				$ignored++;
				continue;
			}

			if (!isset($known[$key])) {
				$ignored++;
				continue;
			}

			if (\is_array($value)) {
				$values[$key] = $value;
			} elseif (\is_scalar($value) || $value === null) {
				$values[$key] = $value;
			} else {
				return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_BAD_VALUE');
			}
		}

		if ($values === []) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_NOTHING');
		}

		$params = $this->savedParams();

		foreach ($values as $key => $value) {
			$params->set($key, $value);
		}

		if (!$this->write($params->toString())) {
			return $this->fail('PLG_SYSTEM_WHATS360PCC_IMPORT_WRITE');
		}

		return [
			'ok'       => true,
			'headline' => Text::sprintf('PLG_SYSTEM_WHATS360PCC_IMPORT_DONE', \count($values), $ignored),
			'applied'  => array_keys($values),
			'ignored'  => $ignored,
		];
	}

	/**
	 * The plugin's saved parameters.
	 *
	 * @return  Registry
	 *
	 * @since   1.0.0
	 */
	private function savedParams(): Registry
	{
		$db  = $this->db;
		$sql = $db->getQuery(true)
			->select($db->quoteName('params'))
			->from($db->quoteName('#__extensions'))
			->where($db->quoteName('element') . ' = :element')
			->where($db->quoteName('folder') . ' = :folder')
			->bind(':element', $element, ParameterType::STRING)
			->bind(':folder', $folder, ParameterType::STRING);

		$element = 'whats360pcc';
		$folder  = 'system';

		$db->setQuery($sql);
		$raw = (string) $db->loadResult();

		return new Registry($raw === '' ? '{}' : $raw);
	}

	/**
	 * Write the parameters back in one statement.
	 *
	 * @param   string  $json  Encoded parameters.
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	private function write(string $json): bool
	{
		$db = $this->db;

		$sql = $db->getQuery(true)
			->update($db->quoteName('#__extensions'))
			->set($db->quoteName('params') . ' = :params')
			->where($db->quoteName('element') . ' = :element')
			->where($db->quoteName('folder') . ' = :folder')
			->bind(':params', $json, ParameterType::STRING)
			->bind(':element', $element, ParameterType::STRING)
			->bind(':folder', $folder, ParameterType::STRING);

		$element = 'whats360pcc';
		$folder  = 'system';

		$db->setQuery($sql);

		try {
			return (bool) $db->execute();
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	 * A refusal, in the shape the screen shows.
	 *
	 * @param   string  $key  Language key.
	 *
	 * @return  array<string, mixed>
	 *
	 * @since   1.0.0
	 */
	private function fail(string $key): array
	{
		return ['ok' => false, 'headline' => Text::_($key), 'body' => ''];
	}
}
