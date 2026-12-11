<?php
namespace Dazzlink\Component\Greetings\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

/**
 * Light text markup of the messages, {variables}, component parameters and bank accounts.
 * Taken over unchanged (in behaviour) from the Dashboard (com_supportplans) so that texts
 * written there look the same here.
 */
final class Markup
{
    /**
     * Upper case for Greek text the way Greek is written in capitals: without accents
     * ("Ελένη" -> "ΕΛΕΝΗ"), keeping the diaeresis.
     */
    public static function upperGr(string $text): string
    {
        $text = mb_strtoupper($text, 'UTF-8');
        $text = strtr($text, ['Ά' => 'Α', 'Έ' => 'Ε', 'Ή' => 'Η', 'Ί' => 'Ι', 'Ό' => 'Ο', 'Ύ' => 'Υ', 'Ώ' => 'Ω', 'Ϊ́' => 'Ϊ', 'Ϋ́' => 'Ϋ', 'ΐ' => 'Ϊ', 'ΰ' => 'Ϋ']);
        return preg_replace('/[\x{0301}\x{0384}]/u', '', $text);
    }

    /** Bank accounts of the settings: [['name' => …, 'iban' => …, 'beneficiary' => …], …]. */
    public static function banks($params = null): array
    {
        $params = $params ?: ComponentHelper::getParams(Greetings::OPTION);
        $banks = [];
        $decoded = json_decode((string) $params->get('bank_accounts', ''), true);
        foreach (is_array($decoded) ? $decoded : [] as $bank) {
            $row = ['name' => trim((string) ($bank['name'] ?? '')), 'iban' => trim((string) ($bank['iban'] ?? '')), 'beneficiary' => trim((string) ($bank['beneficiary'] ?? ''))];
            if (implode('', $row) !== '') {
                $banks[] = $row;
            }
        }
        return $banks;
    }

    /** Replace {placeholders} in plain text. */
    public static function vars(string $text, array $vars): string
    {
        return preg_replace_callback('/\{([\p{L}\p{N}_]+)\}/u', static fn($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $text);
    }

    /**
     * Stores one value in the component parameters (#__extensions.params) and in the
     * parameters already loaded for this request.
     */
    public static function saveParam(string $name, $value): void
    {
        self::saveParams([$name => $value]);
    }

    /** Stores several values at once (one read and one write of #__extensions). */
    public static function saveParams(array $values): void
    {
        $db = Factory::getContainer()->get('DatabaseDriver');
        $q = Greetings::query($db)->select([$db->quoteName('extension_id'), $db->quoteName('params')])->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . '=' . $db->quote('component'))
            ->where($db->quoteName('element') . '=' . $db->quote(Greetings::OPTION));
        $row = $db->setQuery($q)->loadObject();
        if (!$row) {
            throw new \RuntimeException(Greetings::OPTION . ' not found');
        }
        $params = json_decode((string) $row->params, true);
        $params = is_array($params) ? $params : [];
        foreach ($values as $k => $v) {
            $params[$k] = $v;
        }
        $q = Greetings::query($db)->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . '=' . $db->quote(json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)))
            ->where($db->quoteName('extension_id') . '=' . (int) $row->extension_id);
        $db->setQuery($q)->execute();
        try {
            $loaded = ComponentHelper::getParams(Greetings::OPTION);
            foreach ($values as $k => $v) {
                $loaded->set($k, $v);
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Light markup to HTML blocks:
     *
     *   ## Τίτλος / ### Τίτλος   sub-headings
     *   - στοιχείο / 1. στοιχείο lists
     *   **έντονα** *πλάγια* __υπογράμμιση__ [κείμενο](https://…)
     *   {variables}
     *
     * Blank lines separate paragraphs. The text is escaped: only the markup becomes HTML.
     */
    public static function render(string $text, array $vars = []): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", self::vars($text, $vars));
        $lines = explode("\n", $text);
        $html = [];
        $para = [];
        $list = null;
        $flushPara = static function () use (&$para, &$html) {
            if ($para) {
                $html[] = '<p>' . implode('<br>', $para) . '</p>';
                $para = [];
            }
        };
        $flushList = static function () use (&$list, &$html) {
            if ($list) {
                $tag = $list['type'];
                $html[] = '<' . $tag . '><li>' . implode('</li><li>', $list['items']) . '</li></' . $tag . '>';
                $list = null;
            }
        };
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') {
                $flushPara();
                $flushList();
                continue;
            }
            if (preg_match('/^(#{2,3})\s+(.+)$/u', $trim, $m)) {
                $flushPara();
                $flushList();
                $tag = strlen($m[1]) === 2 ? 'h3' : 'h4';
                $html[] = '<' . $tag . '>' . self::inline($m[2]) . '</' . $tag . '>';
                continue;
            }
            $type = null;
            if (preg_match('/^[-*•▪]\s+(.+)$/u', $trim, $m)) {
                $type = 'ul';
                $content = $m[1];
            } elseif (preg_match('/^\d+[.)]\s+(.+)$/u', $trim, $m)) {
                $type = 'ol';
                $content = $m[1];
            }
            if ($type !== null) {
                $flushPara();
                if ($list && $list['type'] !== $type) {
                    $flushList();
                }
                if (!$list) {
                    $list = ['type' => $type, 'items' => []];
                }
                $list['items'][] = self::inline($content);
                continue;
            }
            $flushList();
            $para[] = self::inline($trim);
        }
        $flushPara();
        $flushList();
        return implode("\n", $html);
    }

    private static function inline(string $text): string
    {
        $out = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $out = preg_replace('/\*\*\*(.+?)\*\*\*/u', '<strong><em>$1</em></strong>', $out);
        $out = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $out);
        $out = preg_replace('/(^|[^*])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/u', '$1<em>$2</em>', $out);
        $out = preg_replace('/__(.+?)__/u', '<u>$1</u>', $out);
        $out = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/u', static fn($m) => '<a href="' . $m[2] . '">' . $m[1] . '</a>', $out);
        return $out;
    }
}
