<?php
namespace Dazzlink\Component\Greetings\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/** Small rendering helpers shared by the administrator templates. */
final class Ui
{
    public static function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** Administrator URL of the component ("view=campaign&id=3"). */
    public static function url(string $query = '', bool $xhtml = true): string
    {
        return Route::_('index.php?option=' . Greetings::OPTION . ($query !== '' ? '&' . ltrim($query, '&') : ''), $xhtml);
    }

    /** URL of a GET task with the form token (downloads). */
    public static function taskUrl(string $task, string $query = ''): string
    {
        return self::url('task=' . $task . ($query !== '' ? '&' . ltrim($query, '&') : '') . '&' . Session::getFormToken() . '=1');
    }

    /** POST form with one button (every change goes through POST + form token). */
    public static function button(string $task, array $fields, string $label, string $confirm = '', string $class = 'btn btn-sm btn-outline-primary'): string
    {
        $html = '<form class="d-inline" method="post" action="' . self::e(self::url('', false)) . '"'
            . ($confirm !== '' ? ' onsubmit="return confirm(' . self::e(json_encode($confirm, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) . ');"' : '') . '>';
        $fields['task'] = $task;
        foreach ($fields as $k => $v) {
            $html .= '<input type="hidden" name="' . self::e($k) . '" value="' . self::e($v) . '">';
        }
        return $html . HTMLHelper::_('form.token') . '<button type="submit" class="' . self::e($class) . '">' . self::e($label) . '</button></form>';
    }

    public static function status(string $status, array $labels): string
    {
        // The status pills of the Dashboard.
        $map = ['active' => 'accepted', 'sent' => 'accepted', 'queued' => 'sent', 'sending' => 'sent', 'failed' => 'rejected', 'inactive' => 'rejected', 'draft' => 'draft',
            'scheduled' => 'paused', 'cancelled' => 'rejected'];
        return '<span class="sp-offer-status is-' . ($map[$status] ?? 'draft') . '">' . self::e($labels[$status] ?? $status) . '</span>';
    }

    /** Joomla's Options of the component (connection, sender, scheduling), back here after saving. */
    public static function optionsUrl(): string
    {
        return Route::_('index.php?option=com_config&view=component&component=' . Greetings::OPTION . '&return=' . base64_encode('index.php?option=' . Greetings::OPTION . '&view=dashboard'));
    }

    /** Sandboxed preview of an e-mail (no scripts, no access to the administrator). */
    public static function preview(string $html): string
    {
        return '<iframe class="sp-n-preview" sandbox="" srcdoc="' . self::e($html) . '" title="Προεπισκόπηση email"></iframe>';
    }

    public static function select(string $name, array $options, $current, ?string $placeholder = null, string $attrs = ''): string
    {
        $html = '<select name="' . self::e($name) . '" ' . $attrs . '>';
        if ($placeholder !== null) {
            $html .= '<option value="">' . self::e($placeholder) . '</option>';
        }
        foreach ($options as $v => $l) {
            $html .= '<option value="' . self::e($v) . '"' . ((string) $current === (string) $v ? ' selected' : '') . '>' . self::e($l) . '</option>';
        }
        return $html . '</select>';
    }

    /** Variables of the texts with their meaning. */
    public static function variablesHelp(array $extra = []): string
    {
        $vars = $extra + [
            '{greeting}' => 'προσφώνηση (της επαφής ή η γενική)',
            '{client_name}' => 'όνομα', '{client_company}' => 'εταιρεία', '{client_email}' => 'email',
            '{company}' => 'η επωνυμία σας',
        ];
        $html = '<p class="sp-n-help">Μεταβλητές: ';
        foreach ($vars as $k => $l) {
            $html .= '<code>' . self::e($k) . '</code> ' . self::e($l) . ' · ';
        }
        return rtrim($html, ' ·') . '. Η μορφοποίηση γίνεται με τα κουμπιά του επεξεργαστή. Emojis γράφονται απευθείας (Windows: <kbd>Win</kbd>+<kbd>.</kbd>, Mac: <kbd>Ctrl</kbd>+<kbd>⌘</kbd>+<kbd>Space</kbd>).</p>';
    }

    /**
     * The English versions of setting fields ("<key>_en"), in a collapsible block: $fields
     * [key => [label, 'input'|'textarea', rows]]. Values are the saved ones or the default translation.
     */
    public static function englishFields(array $fields, string $intro = ''): string
    {
        $params = Greetings::params();
        $html = '<details class="sp-wide sp-n-en"><summary>🇬🇧 English — κείμενα για επαφές με «Επικοινωνία στα αγγλικά»</summary>'
            . '<p class="sp-n-help">' . ($intro !== '' ? self::e($intro) . ' ' : '') . 'Οι μεταβλητές είναι οι ίδιες με τα ελληνικά. Ό,τι μείνει κενό παίρνει την προεπιλεγμένη αγγλική μετάφραση.</p><div class="sp-grid">';
        foreach ($fields as $key => $f) {
            [$label, $type] = [$f[0], $f[1] ?? 'input'];
            $saved = $params->get($key . '_en', null);
            $val = is_string($saved) && trim($saved) !== '' ? $saved : (Greetings::DEFAULTS_EN[$key] ?? '');
            $name = self::e($key . '_en');
            if ($type === 'input') {
                $html .= '<label class="sp-wide">' . self::e($label) . '<input name="' . $name . '" value="' . self::e($val) . '"></label>';
            } else {
                $html .= '<div class="sp-wide sp-field"><span class="sp-field-label">' . self::e($label) . '</span><textarea name="' . $name . '" rows="' . (int) ($f[2] ?? 10) . '"'
                    . ($type === 'editor' ? ' data-sp-editor' : '') . '>' . self::e($val) . '</textarea></div>';
            }
        }
        return $html . '</div></details>';
    }

    /** Pagination links of a list. */
    public static function pages(int $total, int $page, int $perPage, string $query): string
    {
        $pages = (int) ceil($total / max(1, $perPage));
        if ($pages <= 1) {
            return '';
        }
        $html = '<div class="sp-n-pages">';
        for ($i = 1; $i <= $pages; $i++) {
            if ($pages > 12 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 2) {
                if ($i === 3 || $i === $pages - 2) $html .= ' … ';
                continue;
            }
            $html .= $i === $page ? '<span>' . $i . '</span>' : '<a href="' . self::url($query . '&p=' . $i) . '">' . $i . '</a>';
        }
        return $html . '</div>';
    }
}
