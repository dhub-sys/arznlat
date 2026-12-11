<?php
namespace Dazzlink\Component\Greetings\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;

/**
 * Message settings (texts, appearance) and internal state, in #__greetings_settings:
 * one row per name, the value JSON-encoded. Kept apart from the component Options, which
 * Joomla rewrites as a whole when they are saved.
 */
final class Store
{
    public const TABLE = '#__greetings_settings';

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $db = Factory::getContainer()->get('DatabaseDriver');
                $rows = $db->setQuery(Greetings::query($db)->select([$db->quoteName('name'), $db->quoteName('value')])->from($db->quoteName(self::TABLE)))->loadObjectList();
                foreach ($rows as $r) {
                    $v = json_decode((string) $r->value, true);
                    self::$cache[(string) $r->name] = json_last_error() === JSON_ERROR_NONE ? $v : (string) $r->value;
                }
            } catch (\Throwable $e) {
                // Table not there yet (the installer creates it).
            }
        }
        return self::$cache;
    }

    public static function set(array $values): void
    {
        if (!$values) {
            return;
        }
        $db = Factory::getContainer()->get('DatabaseDriver');
        foreach ($values as $name => $value) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $db->setQuery('INSERT INTO ' . $db->quoteName(self::TABLE) . ' (' . $db->quoteName('name') . ',' . $db->quoteName('value') . ') VALUES ('
                . $db->quote((string) $name) . ',' . $db->quote($json) . ') ON DUPLICATE KEY UPDATE ' . $db->quoteName('value') . '=VALUES(' . $db->quoteName('value') . ')')->execute();
            if (self::$cache !== null) {
                self::$cache[(string) $name] = $value;
            }
        }
    }
}
