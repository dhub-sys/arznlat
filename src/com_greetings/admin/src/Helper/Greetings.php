<?php
namespace Dazzlink\Component\Greetings\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/**
 * Ευχές & Αποστολές: contacts, greeting campaigns (with ready-made templates), automatic
 * name day wishes and the e-mail queue.
 *
 * Every e-mail is first written to #__greetings_messages (the queue and the log), then sent
 * by the queue: from the Joomla Scheduled Task "Ευχές & Αποστολές" or immediately for manual
 * actions. Each message is claimed with an atomic UPDATE before it is sent, so two
 * overlapping runs never send the same message twice.
 */
final class Greetings
{
    public const OPTION = 'com_greetings';

    public const T_CONTACTS = '#__greetings_contacts';
    public const T_CAMPAIGNS = '#__greetings_campaigns';
    public const T_MESSAGES = '#__greetings_messages';

    /** Type of the Joomla Scheduled Task routine (plg_task_greetings). */
    public const TASK_TYPE = 'greetings.run';

    public const MAX_ATTEMPTS = 3;

    public const CONTACT_STATUSES = ['active' => 'Ενεργή', 'inactive' => 'Ανενεργή'];
    public const KINDS = ['campaign' => 'Αποστολή', 'greeting' => 'Ευχές ονομαστικής εορτής', 'test' => 'Δοκιμαστικό', 'notice' => 'Ειδοποίηση διαχειριστή'];
    public const MESSAGE_STATUSES = ['queued' => 'Σε αναμονή', 'sending' => 'Αποστέλλεται', 'sent' => 'Εστάλη', 'failed' => 'Απέτυχε', 'cancelled' => 'Ακυρώθηκε'];
    public const CAMPAIGN_STATUSES = ['draft' => 'Πρόχειρη', 'scheduled' => 'Προγραμματισμένη', 'queued' => 'Σε αποστολή'];

    /* ================================================================ settings */

    public static function defaults(): array
    {
        return [
            // Business (e-mail header and footer).
            'brand_name' => '', 'brand_address' => '', 'brand_phone' => '', 'brand_email' => '', 'brand_website' => '',
            'email_logo' => '', 'accent_color' => '#367d22', 'secondary_color' => '#ffffff',
            'footer' => '',
            'font' => 'geom', 'font_outlook' => 'aptos',
            // Sender of the greetings and campaigns (empty = the sender of Joomla's Global Configuration).
            'from_name' => '', 'from_email' => '', 'reply_to' => '',
            // Central archive: a hidden copy of every message to the contacts (not the tests).
            'archive_email' => '',
            // Sending rate of the mailings: at most N messages per M minutes (0 = no limit).
            'bulk_rate_count' => 0, 'bulk_rate_minutes' => 60,
            // Hours of the day in which the mailings go out ("08:00"–"21:00"; empty = all day).
            'bulk_hours_from' => '', 'bulk_hours_to' => '',
            // Language of new contacts and main text of new mailings: 'el' or 'en'.
            'default_lang' => 'el',
            // Where the tests go (empty = the e-mail of the administrator who sends them) and who is
            // told when someone unsubscribes (empty = nobody). Comma separated lists.
            'test_email' => '', 'unsub_notify' => '',
            // Top bar of the e-mails: 'show' (logo or name), 'line' (only the coloured line), 'none'.
            'email_header' => 'show',
            // Salutation of the e-mails when the contact has none of their own.
            'greeting' => 'Αγαπητέ/ή πελάτη',
            // Sending.
            'timezone' => '', 'send_time' => '09:30', 'batch_size' => 20,
            // Name day wishes: sent on the contact's name day, at the send time.
            'nameday_enabled' => 1,
            'nameday_subject' => '🎉 Χρόνια πολλά!',
            'nameday_body' => "{banner}\n\n{greeting},\n\nσήμερα γιορτάζετε και θέλαμε να είμαστε από τους πρώτους που θα σας ευχηθούν **χρόνια πολλά**! 🎂🥳\n\nΝα έχετε υγεία, χαρά και αγάπη, και κάθε σας μέρα να είναι γεμάτη όμορφες στιγμές και επιτυχίες! ✨\n\nΜε τις θερμότερες ευχές,\n{company} 🎈",
            'nameday_image' => '',
            // Colours of the {banner}: background (1 colour, or 2-3 for a gradient) and text.
            'banner_gradient' => 1,
            'banner_bg1' => '#ff5f8f', 'banner_bg2' => '#ff9a3c', 'banner_bg3' => '#ffc93c',
            'banner_text' => '#ffffff',
        ];
    }

    /** Messages queued now were started by hand (from the administrator), not by the scheduled task. */
    public static bool $manual = false;

    /** Language of the message being built: 'el' or 'en' (contacts with "Επικοινωνία στα αγγλικά"). */
    private static string $lang = 'el';

    /** English texts of the settings ("<key>_en" in the parameters, else these). */
    public const DEFAULTS_EN = [
        'greeting' => 'Dear client',
        'nameday_subject' => '🎉 Happy Name Day!',
        'nameday_body' => "{banner}\n\n{greeting},\n\nToday is your name day and we wanted to be among the first to wish you **many happy returns**! 🎂🥳\n\nWishing you health, joy and love, and every day full of beautiful moments and success! ✨\n\nWarm wishes,\n{company} 🎈",
    ];

    /** Fixed texts of the messages: Greek => English. */
    private const TR = [
        'Διαγραφή από τις ενημερώσεις' => 'Unsubscribe from updates',
        'Χρόνια Πολλά!' => 'Happy Name Day!', 'Χαρούμενη γιορτή, γεμάτη χαμόγελα! 🌟' => 'A joyful celebration full of smiles! 🌟',
        '🌸 Υγεία' => '🌸 Health', '💛 Χαρά' => '💛 Joy', '❤️ Αγάπη' => '❤️ Love', '⭐ Επιτυχία' => '⭐ Success',
    ];

    /**
     * Settings of the component (Joomla's «Επιλογές»: connection, sender, scheduling) live in
     * #__extensions.params; everything else (message texts, appearance, internal state) lives in
     * #__greetings_settings, so that saving the Options never wipes it.
     */
    public const COMPONENT_KEYS = [
        'from_name', 'from_email', 'reply_to', 'archive_email',
        'timezone', 'send_time', 'batch_size', 'bulk_rate_count', 'bulk_rate_minutes',
    ];

    private static ?Registry $params = null;

    /** All settings: the component Options and the message settings together. */
    public static function params(): Registry
    {
        if (self::$params === null) {
            $component = ComponentHelper::getParams(self::OPTION)->toArray();
            $merged = new Registry();
            // Before 1.2.0 everything was in the component parameters: still read as fallback.
            foreach ($component as $k => $v) {
                $merged->set($k, $v);
            }
            foreach (Store::all() as $k => $v) {
                if (!in_array($k, self::COMPONENT_KEYS, true)) {
                    $merged->set($k, $v);
                }
            }
            self::$params = $merged;
        }
        return self::$params;
    }

    /** Values just saved (this request). */
    public static function remember(array $values): void
    {
        $p = self::params();
        foreach ($values as $k => $v) {
            $p->set($k, $v);
        }
    }

    /**
     * Posted "<key>_en" fields of $keys => values to save; the default translation (or empty) is
     * saved as '' so that it follows the defaults.
     */
    public static function englishValues(array $keys): array
    {
        $post = Factory::getApplication()->getInput()->post;
        $out = [];
        foreach ($keys as $key) {
            if (!isset(self::DEFAULTS_EN[$key]) || !$post->exists($key . '_en')) continue;
            $v = trim(str_replace(["\r\n", "\r"], "\n", (string) $post->get($key . '_en', '', 'raw')));
            $v = mb_substr($v, 0, 20000);
            $out[$key . '_en'] = $v === trim(self::DEFAULTS_EN[$key]) ? '' : $v;
        }
        return $out;
    }

    /** Sets the language from a contact (lang 'en' = English) and returns the previous one. */
    public static function useLang($contact): string
    {
        $prev = self::$lang;
        $l = is_object($contact) ? (string) ($contact->lang ?? 'el') : (string) $contact;
        self::$lang = $l === 'en' ? 'en' : 'el';
        return $prev;
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    public static function en(): bool
    {
        return self::$lang === 'en';
    }

    /** A fixed text in the language of the message. */
    public static function t(string $gr): string
    {
        return self::$lang === 'en' && isset(self::TR[$gr]) ? self::TR[$gr] : $gr;
    }

    public static function setting(string $key)
    {
        // English messages: the English version of the text ("<key>_en"), else its English default.
        if (self::$lang === 'en' && isset(self::DEFAULTS_EN[$key])) {
            $en = self::params()->get($key . '_en', null);
            return is_string($en) && trim($en) !== '' ? $en : self::DEFAULTS_EN[$key];
        }
        $value = self::params()->get($key, null);
        $defaults = self::defaults();
        if (($value === null || $value === '') && isset($defaults[$key])) {
            return $defaults[$key];
        }
        return $value;
    }

    /* ================================================================ dates & formatting */

    public static function tz(): \DateTimeZone
    {
        // The time zone of the settings, else the one of Joomla.
        $own = trim((string) self::params()->get('timezone', ''));
        if ($own !== '' && in_array($own, \DateTimeZone::listIdentifiers(), true)) {
            return new \DateTimeZone($own);
        }
        return self::joomlaTz();
    }

    /** Time zone of the Joomla site (Global configuration → Server). */
    public static function joomlaTz(): \DateTimeZone
    {
        try {
            return new \DateTimeZone((string) Factory::getApplication()->get('offset', 'UTC') ?: 'UTC');
        } catch (\Throwable $e) {
            return new \DateTimeZone('UTC');
        }
    }

    public static function today(): string
    {
        return (new \DateTimeImmutable('now', self::tz()))->format('Y-m-d');
    }

    /** UTC timestamp for the database (Joomla convention). */
    public static function now(int $plusSeconds = 0): string
    {
        return gmdate('Y-m-d H:i:s', time() + $plusSeconds);
    }

    public static function daysUntil(?string $ymd): ?int
    {
        $b = self::date($ymd);
        if (!$b) {
            return null;
        }
        $diff = (new \DateTimeImmutable(self::today(), self::tz()))->diff($b);
        return $diff->invert ? -$diff->days : $diff->days;
    }

    public static function date(?string $ymd): ?\DateTimeImmutable
    {
        if (!$ymd || strpos($ymd, '0000') === 0) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10), self::tz());
        return $d ?: null;
    }

    public static function addDays(string $ymd, int $days): string
    {
        $d = self::date($ymd);
        return $d ? $d->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d') : $ymd;
    }

    /** Accepts Y-m-d, d/m/Y, d-m-Y, d.m.Y; returns Y-m-d or ''. */
    public static function parseDate($value): string
    {
        $value = trim((string) $value);
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!d.m.Y'] as $fmt) {
            $d = \DateTimeImmutable::createFromFormat($fmt, $value);
            $err = \DateTimeImmutable::getLastErrors();
            if ($d && (!$err || (!$err['warning_count'] && !$err['error_count']))) {
                return $d->format('Y-m-d');
            }
        }
        return '';
    }

    public static function dateGr(?string $ymd): string
    {
        $d = self::date($ymd);
        return $d ? $d->format('d/m/Y') : '—';
    }

    /** UTC database datetime shown in the time zone of the settings. */
    public static function datetimeGr(?string $utc): string
    {
        if (!$utc || strpos($utc, '0000') === 0) {
            return '—';
        }
        try {
            return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone(self::tz())->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return '—';
        }
    }

    public static function contactLabel(object $c): string
    {
        $name = trim((string) ($c->name ?? ''));
        $company = trim((string) ($c->company ?? ''));
        if ($name !== '' && $company !== '') return $name . ' (' . $company . ')';
        return $name !== '' ? $name : ($company !== '' ? $company : (string) ($c->email ?? ''));
    }

    /* ================================================================ data access */

    private static function db()
    {
        return Factory::getContainer()->get('DatabaseDriver');
    }

    /** A new query object (createQuery() on current drivers, getQuery(true) on older ones). */
    public static function query($db = null)
    {
        $db = $db ?: self::db();
        return method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);
    }

    public static function contact(int $id): ?object
    {
        $db = self::db();
        return $db->setQuery(self::query($db)->select('*')->from($db->quoteName(self::T_CONTACTS))->where('id=' . $id))->loadObject() ?: null;
    }

    public static function contactByEmail(string $email): ?object
    {
        $db = self::db();
        return $db->setQuery(self::query($db)->select('*')->from($db->quoteName(self::T_CONTACTS))
            ->where($db->quoteName('email') . '=' . $db->quote($email)))->loadObject() ?: null;
    }

    /** Filters: search, status, group, lang. */
    public static function contacts(array $f = []): array
    {
        $db = self::db();
        $q = self::query($db)->select('c.*')->from($db->quoteName(self::T_CONTACTS, 'c'))->order('c.name ASC, c.company ASC, c.email ASC');
        $search = trim((string) ($f['search'] ?? ''));
        if ($search !== '') {
            $like = $db->quote('%' . $db->escape($search, true) . '%', false);
            $q->where('(c.name LIKE ' . $like . ' OR c.company LIKE ' . $like . ' OR c.email LIKE ' . $like . ')');
        }
        if (isset(self::CONTACT_STATUSES[$f['status'] ?? ''])) {
            $q->where('c.status=' . $db->quote($f['status']));
        }
        if (($f['group'] ?? '') !== '') {
            $q->where('c.group_names LIKE ' . $db->quote('%,' . $db->escape((string) $f['group'], true) . ',%', false));
        }
        if (in_array($f['lang'] ?? '', ['el', 'en'], true)) {
            $q->where('c.lang=' . $db->quote($f['lang']));
        }
        if (($f['unsubscribed'] ?? '') === '1') {
            $q->where('c.unsubscribed_at IS NOT NULL');
        }
        return $db->setQuery($q)->loadObjectList();
    }

    public static function contactCounts(): array
    {
        $db = self::db();
        $row = $db->setQuery(self::query($db)->select("COUNT(*) AS total, SUM(status='active') AS active, SUM(unsubscribed_at IS NOT NULL) AS unsubscribed, SUM(nameday<>'') AS namedays")
            ->from($db->quoteName(self::T_CONTACTS)))->loadObject();
        return ['total' => (int) ($row->total ?? 0), 'active' => (int) ($row->active ?? 0), 'unsubscribed' => (int) ($row->unsubscribed ?? 0), 'namedays' => (int) ($row->namedays ?? 0)];
    }

    /** Groups typed in a field ("Πελάτες, VIP; Συνεργάτες") => unique, trimmed names. */
    public static function parseGroups($raw): array
    {
        $raw = is_array($raw) ? implode(',', $raw) : (string) $raw;
        $out = [];
        foreach (preg_split('/[,;\n]+/u', $raw) as $g) {
            $g = trim(preg_replace('/\s+/u', ' ', $g));
            if ($g !== '' && mb_strlen($g) <= 60) {
                $out[mb_strtolower($g)] = $g;
            }
        }
        return array_values($out);
    }

    /** Stored form of the groups: ",Πελάτες,VIP," (so that a group can be matched with LIKE). */
    public static function groupsField(array $groups): string
    {
        return $groups ? mb_substr(',' . implode(',', $groups) . ',', 0, 1000) : '';
    }

    public static function contactGroups(object $c): array
    {
        return self::parseGroups((string) ($c->group_names ?? ''));
    }

    /** All groups in use, with the number of active contacts in each: name => count. */
    public static function allGroups(): array
    {
        $db = self::db();
        $out = [];
        foreach ($db->setQuery(self::query($db)->select('group_names, status')->from($db->quoteName(self::T_CONTACTS))->where("group_names<>''"))->loadObjectList() as $r) {
            foreach (self::parseGroups((string) $r->group_names) as $g) {
                $out[$g] = ($out[$g] ?? 0) + ($r->status === 'active' ? 1 : 0);
            }
        }
        uksort($out, static fn($a, $b) => strcasecmp($a, $b));
        return $out;
    }

    public static function campaign(int $id): ?object
    {
        $db = self::db();
        return $db->setQuery(self::query($db)->select('*')->from($db->quoteName(self::T_CAMPAIGNS))->where('id=' . $id))->loadObject() ?: null;
    }

    public static function campaigns(): array
    {
        $db = self::db();
        $m = $db->quoteName(self::T_MESSAGES);
        $q = self::query($db)
            ->select("k.*, (SELECT COUNT(*) FROM $m WHERE campaign_id=k.id AND status='sent') AS sent_count, (SELECT COUNT(*) FROM $m WHERE campaign_id=k.id AND status='failed') AS failed_count")
            ->from($db->quoteName(self::T_CAMPAIGNS, 'k'))->order('k.created DESC');
        return $db->setQuery($q, 0, 500)->loadObjectList();
    }

    /** Contact ids of a campaign audience: active and not unsubscribed. */
    public static function audience(array $aud): array
    {
        $db = self::db();
        $q = self::query($db)->select('c.id')->from($db->quoteName(self::T_CONTACTS, 'c'))
            ->where("c.status='active'")->where('c.unsubscribed_at IS NULL');
        $mode = $aud['mode'] ?? 'all';
        if ($mode === 'groups') {
            $groups = self::parseGroups((array) ($aud['groups'] ?? []));
            if (!$groups) return [];
            $or = [];
            foreach ($groups as $g) {
                $or[] = 'c.group_names LIKE ' . $db->quote('%,' . $db->escape($g, true) . ',%', false);
            }
            $q->where('(' . implode(' OR ', $or) . ')');
        } elseif ($mode === 'contacts') {
            $ids = array_values(array_filter(array_map('intval', (array) ($aud['contacts'] ?? []))));
            if (!$ids) return [];
            $q->where('c.id IN (' . implode(',', $ids) . ')');
        }
        if (in_array($aud['lang'] ?? '', ['el', 'en'], true)) {
            $q->where('c.lang=' . $db->quote($aud['lang']));
        }
        return array_map('intval', $db->setQuery($q)->loadColumn());
    }

    public static function message(int $id): ?object
    {
        $db = self::db();
        return $db->setQuery(self::query($db)->select('*')->from($db->quoteName(self::T_MESSAGES))->where('id=' . $id))->loadObject() ?: null;
    }

    /** Filters: kind, status, contact_id, campaign_id, search. Returns [rows, total]. */
    public static function messages(array $f, int $page = 1, int $perPage = 50): array
    {
        $db = self::db();
        $q = self::query($db)->from($db->quoteName(self::T_MESSAGES, 'm'))
            ->join('LEFT', $db->quoteName(self::T_CONTACTS, 'c') . ' ON c.id=m.contact_id');
        if (!empty($f['kind']) && isset(self::KINDS[$f['kind']])) $q->where('m.kind=' . $db->quote($f['kind']));
        if (!empty($f['status']) && isset(self::MESSAGE_STATUSES[$f['status']])) $q->where('m.status=' . $db->quote($f['status']));
        if (!empty($f['contact_id'])) $q->where('m.contact_id=' . (int) $f['contact_id']);
        if (!empty($f['campaign_id'])) $q->where('m.campaign_id=' . (int) $f['campaign_id']);
        if (!empty($f['search'])) {
            $like = $db->quote('%' . $db->escape((string) $f['search'], true) . '%', false);
            $q->where('(m.to_email LIKE ' . $like . ' OR m.subject LIKE ' . $like . ' OR c.name LIKE ' . $like . ')');
        }
        $count = clone $q;
        $total = (int) $db->setQuery($count->select('COUNT(*)'))->loadResult();
        $q->select('m.id, m.contact_id, m.campaign_id, m.kind, m.to_email, m.subject, m.status, m.attempts, m.last_error, m.created, m.scheduled, m.sent, c.name AS contact_name, c.company AS contact_company')
            ->order('m.id DESC');
        $rows = $db->setQuery($q, ($page - 1) * $perPage, $perPage)->loadObjectList();
        return [$rows, $total];
    }

    /** Contacts that unsubscribed in the last $days days. */
    public static function recentUnsubscribes(int $days = 30): int
    {
        $db = self::db();
        return (int) $db->setQuery(self::query($db)->select('COUNT(*)')->from($db->quoteName(self::T_CONTACTS))
            ->where('unsubscribed_at>=' . $db->quote(self::now(-$days * 86400))))->loadResult();
    }

    /** Messages of a mailing by status (sent, queued, failed…), for its page. */
    public static function campaignCounts(int $campaignId): array
    {
        $db = self::db();
        $out = array_fill_keys(array_keys(self::MESSAGE_STATUSES), 0);
        $q = self::query($db)->select('status, COUNT(*) AS n')->from($db->quoteName(self::T_MESSAGES))->where('campaign_id=' . $campaignId)->group('status');
        foreach ($db->setQuery($q)->loadObjectList() as $r) {
            $out[$r->status] = (int) $r->n;
        }
        return $out;
    }

    public static function messageCounts(): array
    {
        $db = self::db();
        $out = array_fill_keys(array_keys(self::MESSAGE_STATUSES), 0);
        $q = self::query($db)->select('status, COUNT(*) AS n')->from($db->quoteName(self::T_MESSAGES))->group('status');
        foreach ($db->setQuery($q)->loadObjectList() as $r) {
            $out[$r->status] = (int) $r->n;
        }
        return $out;
    }

    /**
     * Deletes a contact. Its messages stay in the history (the record of what was sent and where);
     * the ones still waiting are cancelled.
     */
    public static function deleteContact(int $id): void
    {
        $db = self::db();
        $db->setQuery(self::query($db)->update($db->quoteName(self::T_MESSAGES))->set("status='cancelled'")
            ->set('last_error=' . $db->quote('Η επαφή διαγράφηκε.'))->where('contact_id=' . $id)->where("status='queued'"))->execute();
        $db->setQuery(self::query($db)->delete($db->quoteName(self::T_CONTACTS))->where('id=' . $id))->execute();
    }

    /* ================================================================ unsubscribe */

    /**
     * Token of the unsubscribe link: of the contact, or ($extra) of one of its extra recipients,
     * whose link takes only that address off the list.
     */
    public static function unsubscribeToken(object $contact, string $extra = ''): string
    {
        $secret = (string) Factory::getApplication()->get('secret', '');
        $data = $extra !== '' ? 'greetings-unsub-x|' . (int) $contact->id . '|' . strtolower($extra) : 'greetings-unsub|' . (int) $contact->id . '|' . strtolower((string) $contact->email);
        return substr(hash_hmac('sha256', $data, $secret), 0, 40);
    }

    public static function verifyUnsubscribe(?object $contact, string $token, string $extra = ''): bool
    {
        return $contact && preg_match('/^[a-f0-9]{40}$/', $token) && hash_equals(self::unsubscribeToken($contact, $extra), $token);
    }

    /** Short key of an extra recipient in its unsubscribe link. */
    public static function extraKey(string $addr): string
    {
        return substr(md5(strtolower(trim($addr))), 0, 12);
    }

    /** Where the tests go: the addresses of the settings, else $fallback (the administrator). */
    public static function testRecipients(string $fallback): string
    {
        $list = self::emails((string) self::setting('test_email'));
        return $list ? implode(', ', $list) : $fallback;
    }

    /**
     * Tells the addresses of the settings that someone unsubscribed ($extra: an extra recipient of
     * the contact). Logged in the history as «Ειδοποίηση διαχειριστή».
     */
    public static function notifyUnsubscribe(object $contact, string $extra = ''): void
    {
        $to = self::emails((string) self::setting('unsub_notify'));
        if (!$to) return;
        $prev = self::useLang('el');
        try {
            $who = self::e(self::contactLabel($contact) . ' <' . $contact->email . '>');
            $what = $extra !== ''
                ? '<p>Ο επιπλέον παραλήπτης <b>' . self::e($extra) . '</b> της επαφής ' . $who . ' ζήτησε να μη λαμβάνει πλέον τις αποστολές. Αφαιρέθηκε από τους επιπλέον παραλήπτες· η επαφή συνεχίζει να λαμβάνει κανονικά.</p>'
                : '<p>Η επαφή <b>' . $who . '</b> διαγράφηκε από τις ενημερώσεις: δεν θα λαμβάνει πλέον ευχές και αποστολές.</p>';
            $link = rtrim(self::siteRoot(), '/') . '/administrator/index.php?option=' . self::OPTION . '&view=contact&id=' . (int) $contact->id;
            $body = self::wrap($what . '<p>Ημερομηνία: ' . self::e(self::datetimeGr(self::now())) . '</p><p><a href="' . self::e($link) . '">Άνοιγμα της επαφής</a></p>');
            $id = self::queue(['kind' => 'notice', 'contact_id' => (int) $contact->id, 'to_email' => implode(', ', $to),
                'subject' => 'Διαγραφή από τις ενημερώσεις: ' . ($extra !== '' ? $extra : (string) $contact->email), 'body' => $body, 'ref' => 'notice:' . bin2hex(random_bytes(6))]);
            if ($id > 0) self::sendNow($id);
        } catch (\Throwable $e) {
            // A failed notice must not stop the unsubscription.
        } finally {
            self::useLang($prev);
        }
    }

    /**
     * Public site URL. A cron run from the command line does not know the domain, so the
     * last URL seen in the administrator is remembered (site_root) and used there.
     */
    public static function siteRoot(): string
    {
        $app = Factory::getApplication();
        $cli = method_exists($app, 'isClient') && $app->isClient('cli');
        $saved = (string) self::params()->get('site_root', '');
        if ($cli && $saved !== '') {
            return rtrim($saved, '/') . '/';
        }
        try {
            return rtrim(Uri::root(), '/') . '/';
        } catch (\Throwable $e) {
            return $saved !== '' ? rtrim($saved, '/') . '/' : '/';
        }
    }

    public static function rememberSiteRoot(): void
    {
        try {
            $root = rtrim(Uri::root(), '/') . '/';
            if ((string) self::params()->get('site_root', '') !== $root) {
                Markup::saveParam('site_root', $root);
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Unsubscribe link of the tests and previews: the same page a recipient sees, in demo mode
     * (nobody is unsubscribed).
     */
    public static function demoUnsubscribeUrl(string $lang = 'el'): string
    {
        return rtrim(self::siteRoot(), '/') . '/index.php?option=' . self::OPTION . '&task=unsubscribe.run&tmpl=component&demo=1&lang_demo=' . ($lang === 'en' ? 'en' : 'el');
    }

    public static function unsubscribeUrl(object $contact): string
    {
        // An extra recipient (queueCampaign sets ->extra): a link that removes only its own address.
        $extra = (string) ($contact->extra ?? '');
        if ($extra !== '') {
            $real = self::contact((int) $contact->id) ?: $contact;
            return rtrim(self::siteRoot(), '/') . '/index.php?option=' . self::OPTION . '&task=unsubscribe.run&tmpl=component&c=' . (int) $contact->id
                . '&x=' . self::extraKey($extra) . '&t=' . self::unsubscribeToken($real, $extra);
        }
        return rtrim(self::siteRoot(), '/') . '/index.php?option=' . self::OPTION . '&task=unsubscribe.run&tmpl=component&c=' . (int) $contact->id . '&t=' . self::unsubscribeToken($contact);
    }

    /* ================================================================ rendering */

    private static function e($v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    public static function brandName(): string
    {
        return trim((string) self::params()->get('brand_name', '')) ?: (string) Factory::getApplication()->get('sitename', '');
    }

    public static function contactVars(object $contact): array
    {
        return [
            'client_name'    => trim((string) ($contact->name ?? '')) ?: (trim((string) ($contact->company ?? '')) ?: (string) ($contact->email ?? '')),
            'client_company' => (string) ($contact->company ?? ''),
            // The contact's own salutation, else the general one ("Αγαπητέ/ή πελάτη").
            'greeting'       => trim((string) ($contact->salutation ?? '')) ?: trim((string) self::setting('greeting')),
            'client_email'   => (string) ($contact->email ?? ''),
            'company'        => self::brandName(),
        ];
    }

    /**
     * Light markup to HTML with {variables}. Placeholders in $blocks are replaced afterwards by
     * HTML built here (already escaped); a block never ends up inside a paragraph.
     */
    public static function renderText(string $text, array $vars, array $blocks = []): string
    {
        $html = Markup::render($text, $vars);
        foreach ($blocks as $key => $block) {
            $ph = '{' . $key . '}';
            $html = preg_replace_callback('#<p([^>]*)>(.*?)</p>#s', static function ($m) use ($ph, $block) {
                if (strpos($m[2], $ph) === false) {
                    return $m[0];
                }
                $parts = explode($ph, $m[2]);
                $out = '';
                foreach ($parts as $i => $part) {
                    $part = preg_replace(['#^(\s*<br\s*/?>)+#i', '#(<br\s*/?>\s*)+$#i'], '', trim($part));
                    if (trim(strip_tags($part)) !== '') {
                        $out .= '<p' . $m[1] . '>' . $part . '</p>';
                    }
                    if ($i < count($parts) - 1) {
                        $out .= $block;
                    }
                }
                return $out;
            }, $html);
            $html = str_replace($ph, $block, $html);
        }
        // Empty paragraphs left by empty variables.
        return preg_replace('#<p[^>]*>\s*</p>#', '', $html);
    }

    public static function subject(string $template, array $vars): string
    {
        $s = Markup::vars($template, $vars);
        return trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags($s)));
    }

    /** Accent and text colours of the business (Settings). */
    public static function brandColors(): array
    {
        $accent = trim((string) self::params()->get('accent_color', '#367d22'));
        $secondary = trim((string) self::params()->get('secondary_color', '#ffffff'));
        return [
            'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? $accent : '#367d22',
            'secondary' => preg_match('/^#[0-9a-fA-F]{6}$/', $secondary) ? $secondary : '#ffffff',
        ];
    }

    private static function accent(): string
    {
        return self::brandColors()['accent'];
    }

    /** Logo for the e-mails (absolute URL, PNG/JPG/GIF; '' = none). Mail clients do not show SVG. */
    public static function emailLogoUrl(): string
    {
        $path = trim((string) self::params()->get('email_logo', ''));
        if ($path === '' || !preg_match('/\.(png|jpe?g|gif)(\?.*)?$/i', $path)) {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $file = JPATH_ROOT . '/' . ltrim(preg_replace('/\?.*$/', '', $path), '/');
        return is_file($file) ? self::siteRoot() . ltrim($path, '/') . (strpos($path, '?') === false ? '?v=' . filemtime($file) : '') : '';
    }

    /**
     * Fonts for the e-mails: Google Fonts with Greek. Web fonts show in Apple Mail, iOS, Outlook for
     * Mac and many Android apps; Gmail and Outlook for Windows use the fallback.
     */
    public const FONTS = [
        'geom'      => ['label' => 'Geom', 'family' => 'Geom', 'css' => 'Geom:wght@400;600;700'],
        'inter'     => ['label' => 'Inter', 'family' => 'Inter', 'css' => 'Inter:wght@400;600;700'],
        'roboto'    => ['label' => 'Roboto', 'family' => 'Roboto', 'css' => 'Roboto:wght@400;500;700'],
        'open_sans' => ['label' => 'Open Sans', 'family' => 'Open Sans', 'css' => 'Open+Sans:wght@400;600;700'],
        'noto_sans' => ['label' => 'Noto Sans', 'family' => 'Noto Sans', 'css' => 'Noto+Sans:wght@400;600;700'],
        'arial'     => ['label' => 'Arial (χωρίς web font)', 'family' => '', 'css' => ''],
    ];

    /** Fonts for Outlook for Windows (installed fonts only; it cannot load web fonts). */
    public const OUTLOOK_FONTS = [
        'aptos'   => ['label' => 'Aptos (Microsoft 365 / νέο Outlook)', 'stack' => 'Aptos,Calibri,Arial,Helvetica,sans-serif'],
        'calibri' => ['label' => 'Calibri (όλα τα Office)', 'stack' => 'Calibri,Arial,Helvetica,sans-serif'],
        'arial'   => ['label' => 'Arial', 'stack' => 'Arial,Helvetica,sans-serif'],
    ];

    public static function outlookFontStack(): string
    {
        return (self::OUTLOOK_FONTS[(string) self::setting('font_outlook')] ?? self::OUTLOOK_FONTS['aptos'])['stack'];
    }

    public static function font(): array
    {
        return self::FONTS[(string) self::setting('font')] ?? self::FONTS['geom'];
    }

    /** CSS font stack (no double quotes: it goes into style="…" attributes). */
    public static function fontStack(): string
    {
        $f = self::font();
        return ($f['family'] !== '' ? "'" . $f['family'] . "'," : '') . 'Arial,Helvetica,sans-serif';
    }

    /** Logo for the e-mails with its display size: ['url' => …, 'w' => …, 'h' => 44] or []. */
    public static function emailLogo(): array
    {
        $url = self::emailLogoUrl();
        if ($url === '') {
            return [];
        }
        $path = trim((string) self::params()->get('email_logo', ''));
        $h = 44;
        $w = 0;
        $file = JPATH_ROOT . '/' . ltrim(preg_replace('/\?.*$/', '', $path), '/');
        if (!preg_match('#^https?://#i', $path) && is_file($file) && ($size = @getimagesize($file)) && $size[1] > 0) {
            $w = (int) round($size[0] * $h / $size[1]);
        }
        if ($w > 220) {
            $h = (int) round($h * 220 / $w);
            $w = 220;
        }
        return ['url' => $url, 'w' => $w, 'h' => $h];
    }

    /**
     * Inline margins on the text blocks of the message. Outlook for Windows (Word engine) turns the
     * text of every table cell into a paragraph too, so a global p{margin} rule made table rows tall.
     */
    private static function inlineBlocks(string $html): string
    {
        $styles = [
            'p'  => 'margin:0 0 14px;',
            'h3' => 'margin:18px 0 8px;font-size:16px;',
            'h4' => 'margin:16px 0 6px;font-size:15px;',
            'ul' => 'margin:0 0 14px;padding-left:22px;',
            'ol' => 'margin:0 0 14px;padding-left:22px;',
            'li' => 'margin:0 0 4px;',
        ];
        return preg_replace_callback('#<(p|h3|h4|ul|ol|li)(\s[^>]*)?>#i', static function ($m) use ($styles) {
            $attrs = $m[2] ?? '';
            if (stripos($attrs, 'style=') !== false) {
                return $m[0];
            }
            return '<' . $m[1] . $attrs . ' style="' . $styles[strtolower($m[1])] . '">';
        }, $html);
    }

    /**
     * Outlook for Windows puts the text of every table cell in a paragraph with "auto" spacing,
     * which made the rows of the data tables tall: every cell's content is wrapped in an explicit
     * paragraph with zero spacing, and the vertical alignment is repeated as an attribute.
     */
    private static function outlookCells(string $html): string
    {
        return preg_replace_callback('#<table class="gr-n-data[^"]*".*?</table>#s', static function ($t) {
            return preg_replace_callback('#<(td|th)(\s[^>]*)?>(.*?)</\1>#s', static function ($m) {
                $attrs = $m[2] ?? '';
                $content = $m[3];
                $style = preg_match('/style="([^"]*)"/i', $attrs, $sm) ? $sm[1] : '';
                $keep = '';
                foreach (['font-size', 'font-weight', 'color', 'text-align', 'white-space', 'font-family'] as $prop) {
                    if (preg_match('/(?:^|;)\s*' . preg_quote($prop, '/') . '\s*:\s*([^;]+)/i', $style, $pm)) {
                        $keep .= $prop . ':' . trim($pm[1]) . ';';
                    }
                }
                $valign = preg_match('/vertical-align\s*:\s*(top|middle|bottom)/i', $style, $vm) ? strtolower($vm[1]) : 'top';
                if (stripos($attrs, 'valign=') === false) {
                    $attrs .= ' valign="' . $valign . '"';
                }
                if (trim($content) === '' || stripos($content, '<p') !== false) {
                    return '<' . $m[1] . $attrs . '>' . $content . '</' . $m[1] . '>';
                }
                return '<' . $m[1] . $attrs . '><p class="gr-n-cell" style="margin:0;mso-margin-top-alt:0;mso-margin-bottom-alt:0;line-height:18px;mso-line-height-rule:exactly;' . $keep . '">'
                    . $content . '</p></' . $m[1] . '>';
            }, $t[0]);
        }, $html);
    }

    /** Every table cell gets the font (Outlook does not inherit it). */
    private static function cellFonts(string $html): string
    {
        $font = 'font-family:' . self::fontStack() . ';';
        return preg_replace_callback('#<(td|th)(\s[^>]*)?>#i', static function ($m) use ($font) {
            $attrs = $m[2] ?? '';
            if (preg_match('/style="([^"]*)"/i', $attrs, $sm)) {
                if (stripos($sm[1], 'font-family') !== false) return $m[0];
                return '<' . $m[1] . str_replace($sm[0], 'style="' . $font . $sm[1] . '"', $attrs) . '>';
            }
            return '<' . $m[1] . $attrs . ' style="' . $font . '">';
        }, $html);
    }

    /** Branded e-mail layout: logo top right (or the business name), optional full-width card, footer. */
    public static function wrap(string $inner, string $unsubscribeUrl = '', string $card = ''): string
    {
        $params = self::params();
        $accent = self::accent();
        $name = self::brandName();
        $logo = self::emailLogo();
        $font = self::font();
        $stack = self::fontStack();
        $head = $logo
            ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td><td align="right" style="text-align:right;">'
                . '<img src="' . self::e($logo['url']) . '" alt="' . self::e($name) . '"' . ($logo['w'] ? ' width="' . $logo['w'] . '"' : '') . ' height="' . $logo['h'] . '"'
                . ' style="height:' . $logo['h'] . 'px;' . ($logo['w'] ? 'width:' . $logo['w'] . 'px;' : 'width:auto;') . 'max-width:220px;border:0;display:inline-block;font-size:16px;font-weight:bold;color:#111827;"></td></tr></table>'
            : '<span style="font-size:20px;font-weight:bold;color:#111827;">' . self::e($name) . '</span>';
        $footer = trim((string) self::setting('footer'));
        if ($footer === '') {
            $footer = implode("\n", array_filter([$name, (string) $params->get('brand_address', ''), (string) $params->get('brand_phone', ''), (string) $params->get('brand_email', ''), (string) $params->get('brand_website', '')]));
        }
        $footerHtml = nl2br(self::e($footer));
        if ($unsubscribeUrl !== '') {
            $footerHtml .= '<br><br><a href="' . self::e($unsubscribeUrl) . '" style="color:#6b7280;">' . self::t('Διαγραφή από τις ενημερώσεις') . '</a>';
        }
        $webFont = $font['css'] !== ''
            // Not for Outlook for Windows: it cannot load web fonts and would fall back to Times.
            ? '<!--[if !mso]><!--><link href="https://fonts.googleapis.com/css2?family=' . $font['css'] . '&amp;display=swap" rel="stylesheet">'
                . '<style>@import url(https://fonts.googleapis.com/css2?family=' . $font['css'] . '&display=swap);</style><!--<![endif]-->'
            : '';
        $html = '<!DOCTYPE html><html lang="' . (self::en() ? 'en' : 'el') . '" xmlns="http://www.w3.org/1999/xhtml" xmlns:o="urn:schemas-microsoft-com:office:office"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting">' . $webFont
            . '<style>body,td,th,p,li,a,span,strong{font-family:' . $stack . '}a{color:' . $accent . '}'
            . '@media only screen and (max-width:380px){.gr-n-outer{padding:12px 4px!important}.gr-n-body{padding:20px 14px!important}}</style>'
            . '<!--[if mso]><style>body,table,td,th,p,li,a,span,strong{font-family:' . self::outlookFontStack() . '!important}table{border-collapse:collapse;mso-table-lspace:0pt;mso-table-rspace:0pt}.MsoNormal{margin:0}'
            . '.gr-n-cell{margin:0!important;mso-margin-top-alt:0!important;mso-margin-bottom-alt:0!important}</style>'
            . '<noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->'
            . '</head><body style="margin:0;padding:0;background:#f3f4f6;font-family:' . $stack . ';">'
            . '<table class="gr-n-outer" role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;"><tr><td align="center">'
            . '<!--[if mso]><table role="presentation" width="640" cellpadding="0" cellspacing="0"><tr><td><![endif]-->'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;background:#ffffff;border-radius:10px;overflow:hidden;color:#1f2937;">'
            . self::headerRow($head, $accent)
            . ($card !== '' ? '<tr><td style="padding:0;line-height:0;font-size:0;"><img src="' . self::e($card) . '" width="640" alt="" style="display:block;width:100%;max-width:640px;height:auto;border:0;"></td></tr>' : '')
            . '<tr><td class="gr-n-body" style="padding:24px 22px;font-size:15px;line-height:22px;mso-line-height-rule:exactly;">' . self::outlookCells(self::inlineBlocks($inner)) . '</td></tr>'
            . '<tr><td style="padding:16px 22px;background:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;color:#6b7280;line-height:18px;mso-line-height-rule:exactly;">' . $footerHtml . '</td></tr>'
            . '</table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>';
        return self::cellFonts($html);
    }

    /** The top bar of the e-mails, as the settings say (logo/name, only the coloured line, or nothing). */
    private static function headerRow(string $head, string $accent): string
    {
        switch ((string) self::setting('email_header')) {
            case 'line':
                return '<tr><td style="height:4px;line-height:4px;font-size:0;background:' . $accent . ';">&nbsp;</td></tr>';
            case 'none':
                return '';
            default:
                return '<tr><td style="padding:18px 22px;border-bottom:4px solid ' . $accent . ';">' . $head . '</td></tr>';
        }
    }

    public static function toText(string $html): string
    {
        $html = preg_replace('#<(head|style)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<(br|/p|/tr|/li|/h[1-6])\s*/?>#i', "$0\n", $html);
        $html = preg_replace_callback('#<table class="gr-n-data[^"]*".*?</table>#is', static fn($m) => preg_replace(['#</?p\b[^>]*>\s*#i', '#</t[dh]>\s*(?=</tr>)#i', '#</t[dh]>#i'], ['', '', ' | '], $m[0]), $html);
        $html = preg_replace('#</t[dh]>#i', "\n", $html);
        $html = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/^[ \t]+|[ \t]+$/m', '', preg_replace('/[ \t]+/', ' ', $text));
        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /** [subject, html, unsubscribe url]; $contact->id 0 = preview with the administrator's details. */
    public static function buildCampaign(object $campaign, object $contact): array
    {
        $prev = self::useLang($contact);
        try {
            // Each contact gets the text of its language; a mailing written in one language only
            // goes to everybody in that language (with the salutation and footer in it too).
            $hasEn = self::campaignHas($campaign, 'en');
            $hasEl = self::campaignHas($campaign, 'el');
            $useEn = self::en() ? ($hasEn || !$hasEl) : (!$hasEl && $hasEn);
            if ($useEn) {
                self::useLang('en');
                $campaign = clone $campaign;
                $campaign->subject = $campaign->subject_en;
                $campaign->body = $campaign->body_en;
            } else {
                self::useLang('el');
            }
            return self::buildCampaignIn($campaign, $contact);
        } finally {
            self::useLang($prev);
        }
    }

    /** Whether the mailing has subject and text in $lang ('el' = the main fields, 'en' = the English ones). */
    public static function campaignHas(object $campaign, string $lang): bool
    {
        $sfx = $lang === 'en' ? '_en' : '';
        return trim((string) ($campaign->{'subject' . $sfx} ?? '')) !== '' && trim((string) ($campaign->{'body' . $sfx} ?? '')) !== '';
    }

    /** Title of a mailing in the lists: its subject in the default language, else the other one. */
    public static function campaignTitle(object $campaign): string
    {
        $el = trim((string) ($campaign->subject ?? ''));
        $en = trim((string) ($campaign->subject_en ?? ''));
        return (self::defaultLang() === 'en' ? ($en ?: $el) : ($el ?: $en)) ?: '(χωρίς θέμα)';
    }

    /** Language of new contacts and the main text of new mailings: 'el' or 'en'. */
    public static function defaultLang(): string
    {
        return self::setting('default_lang') === 'en' ? 'en' : 'el';
    }

    private static function buildCampaignIn(object $campaign, object $contact): array
    {
        $vars = self::contactVars($contact);
        $unsub = (int) $contact->id > 0 ? self::unsubscribeUrl($contact) : self::demoUnsubscribeUrl((string) ($contact->lang ?? 'el'));
        $photo = self::absUrl((string) ($campaign->card_image ?? ''));
        // {photo} places the photo inside the text; without it, it goes on top, full width.
        $inline = $photo !== '' && strpos((string) $campaign->body, '{photo}') !== false;
        $html = self::renderText((string) $campaign->body, $vars, ['banks' => '', 'photo' => $inline ? self::photoBlock($photo) : '']);
        return [self::subject((string) $campaign->subject, $vars), self::wrap($html, $unsub, $inline ? '' : $photo), (int) $contact->id > 0 ? $unsub : ''];
    }

    /** A photo inside the text of an e-mail: full content width, rounded corners. */
    public static function photoBlock(string $url): string
    {
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 18px;"><tr><td style="line-height:0;font-size:0;">'
            . '<img src="' . self::e($url) . '" width="596" alt="" style="display:block;width:100%;max-width:596px;height:auto;border:0;border-radius:12px;"></td></tr></table>';
    }

    /** Absolute URL of an image of the site ("images/x.jpg" -> "https://site/images/x.jpg"); '' stays ''. */
    public static function absUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '' || preg_match('#^https?://#i', $path)) {
            return $path;
        }
        // Joomla media field values look like "images/x.jpg#joomlaImage://…".
        return self::siteRoot() . ltrim(preg_replace('/#.*$/', '', $path), '/');
    }

    /**
     * Queues a campaign for all its recipients (once: it is claimed atomically from draft or
     * scheduled). Returns the number of queued messages, or -1 when it was already queued.
     */
    public static function queueCampaign(int $id): int
    {
        $campaign = self::campaign($id);
        if (!$campaign) return -1;
        $ids = self::audience(json_decode((string) $campaign->audience, true) ?: ['mode' => 'all']);
        $db = self::db();
        $db->setQuery(self::query($db)->update($db->quoteName(self::T_CAMPAIGNS))
            ->set(["status='queued'", 'queued=' . $db->quote(self::now()), 'recipients=' . self::audienceCount($ids)])
            ->where('id=' . $id)->where("status IN ('draft','scheduled')"))->execute();
        if ($db->getAffectedRows() < 1) return -1;
        $n = 0;
        foreach ($ids as $cid) {
            $contact = self::contact($cid);
            if (!$contact) continue;
            [$subject, $body, $unsub] = self::buildCampaign($campaign, $contact);
            $n += self::queue(['contact_id' => $cid, 'campaign_id' => $id, 'kind' => 'campaign', 'ref' => 'campaign:' . $id . ':' . $cid,
                'to_email' => $contact->email, 'subject' => $subject, 'body' => $body, 'unsub_url' => $unsub]) ? 1 : 0;
            // Επιπλέον παραλήπτες: a message of their own each, with the general salutation.
            foreach (self::greetingExtras($contact) as $addr) {
                $other = clone $contact;
                $other->name = '';
                $other->salutation = '';
                $other->email = $addr;
                $other->extra = $addr;
                [$subject, $body, $unsub] = self::buildCampaign($campaign, $other);
                $n += self::queue(['contact_id' => $cid, 'campaign_id' => $id, 'kind' => 'campaign', 'ref' => 'campaign:' . $id . ':' . $cid . ':x:' . substr(md5(strtolower($addr)), 0, 12),
                    'to_email' => $addr, 'subject' => $subject, 'body' => $body, 'unsub_url' => $unsub]) ? 1 : 0;
            }
        }
        return $n;
    }

    /** The valid addresses of a "a@x.gr, b@y.gr; c@z.gr" list, without duplicates. */
    public static function emails(string $list): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $list, -1, PREG_SPLIT_NO_EMPTY) as $a) {
            if (filter_var($a, FILTER_VALIDATE_EMAIL) && !in_array(strtolower($a), array_map('strtolower', $out), true)) $out[] = $a;
        }
        return $out;
    }

    /** The parts of a recipients list that are not valid addresses. */
    public static function badEmails(string $list): array
    {
        return array_values(array_filter(preg_split('/[\s,;]+/', $list, -1, PREG_SPLIT_NO_EMPTY), static fn($a) => !filter_var($a, FILTER_VALIDATE_EMAIL)));
    }

    /** The extra recipients of the mailings of a contact (not the contact's own address). */
    public static function greetingExtras(object $contact): array
    {
        return array_values(array_filter(self::emails((string) ($contact->greeting_emails ?? '')), static fn($a) => strcasecmp($a, (string) $contact->email) !== 0));
    }

    /** Recipients of a mailing: the contacts and their extra recipients. */
    public static function audienceCount(array $ids): int
    {
        if (!$ids) return 0;
        $db = self::db();
        $n = count($ids);
        try {
            foreach ($db->setQuery(self::query($db)->select('email, greeting_emails')->from($db->quoteName(self::T_CONTACTS))
                ->where('id IN (' . implode(',', array_map('intval', $ids)) . ')')->where("greeting_emails<>''"))->loadObjectList() as $c) {
                $n += count(self::greetingExtras($c));
            }
        } catch (\Throwable $e) {
        }
        return $n;
    }

    /** Scheduled campaigns whose time has come (any time of the day). */
    public static function queueScheduledCampaigns(): int
    {
        $db = self::db();
        $ids = $db->setQuery(self::query($db)->select('id')->from($db->quoteName(self::T_CAMPAIGNS))
            ->where("status='scheduled'")->where('send_at IS NOT NULL')->where('send_at<=' . $db->quote(self::now())))->loadColumn();
        $n = 0;
        foreach ($ids as $id) {
            $q = self::queueCampaign((int) $id);
            if ($q >= 0) $n += $q;
        }
        return $n;
    }

    /**
     * Ready-made greeting campaigns: key => [label, subject, body, send date (Y-m-d) of the next
     * occasion, English subject, English body].
     */
    public static function campaignPresets(): array
    {
        $today = self::today();
        $y = (int) substr($today, 0, 4);
        $next = static fn(string $md) => $y . '-' . $md >= $today ? $y . '-' . $md : ($y + 1) . '-' . $md;
        $xmas = $next('12-22');
        $newYearSend = $next('12-30');
        $newYear = (int) substr($newYearSend, 0, 4) + 1;
        $easterSend = self::addDays(self::easter($y), -3);
        if ($easterSend < $today) $easterSend = self::addDays(self::easter($y + 1), -3);
        $thanks = "\n\nΣας ευχαριστούμε για την εμπιστοσύνη και τη συνεργασία μας.";
        $sign = "\n\nΜε εκτίμηση,\n{company}";
        $thanksEn = "\n\nThank you for your trust and our cooperation.";
        $signEn = "\n\nKind regards,\n{company}";
        $xy = (int) substr($xmas, 0, 4) + 1;
        $en = [
            'christmas_newyear' => ['Merry Christmas & a Happy ' . $xy . '! 🎄', "{greeting},\n\nWe wish you a **Merry Christmas** and a happy and creative **" . $xy . "**, full of health, joy and success! 🎄✨" . $thanksEn . $signEn],
            'christmas' => ['Merry Christmas! 🎄', "{greeting},\n\nWe wish you a **Merry Christmas**, full of love, warmth and beautiful moments with your loved ones! 🎄🎁" . $thanksEn . $signEn],
            'newyear' => ['Happy ' . $newYear . '! 🥂', "{greeting},\n\nMay **" . $newYear . "** be a year full of health, optimism and success! 🥂🎆" . $thanksEn . $signEn],
            'easter' => ['Happy Easter! 🕯️', "{greeting},\n\nWe wish you a **Happy Easter**, with health, love and joy for you and your loved ones! 🕯️🌷" . $thanksEn . $signEn],
            'holidays' => ['Notice: {company} summer holidays ☀️', "{greeting},\n\nPlease note that due to the summer holidays our office will be closed from **[from date]** to **[to date]** inclusive.\n\nAll requests will be handled in order of priority as soon as we return.\n\nHave a wonderful summer! ☀️🌊" . $signEn],
            'card' => ['Warm wishes from our team', "{greeting},\n\nWe wish you health, joy and every success!" . $thanksEn . $signEn],
        ];
        $out = [
            'christmas_newyear' => ['🎄 Χριστούγεννα & Πρωτοχρονιά', 'Καλά Χριστούγεννα & ευτυχισμένο ' . $xy . '! 🎄',
                "{greeting},\n\nσας ευχόμαστε ολόψυχα **Καλά Χριστούγεννα** και ένα ευτυχισμένο και δημιουργικό **" . $xy . "**, με υγεία, χαρά και κάθε επιτυχία! 🎄✨" . $thanks . $sign, $xmas],
            'christmas' => ['🎅 Χριστούγεννα', 'Καλά Χριστούγεννα! 🎄',
                "{greeting},\n\nσας ευχόμαστε **Καλά Χριστούγεννα**, γεμάτα αγάπη, ζεστασιά και όμορφες στιγμές με τους ανθρώπους σας! 🎄🎁" . $thanks . $sign, $xmas],
            'newyear' => ['🥂 Πρωτοχρονιά', 'Ευτυχισμένο ' . $newYear . '! 🥂',
                "{greeting},\n\nσας ευχόμαστε το **" . $newYear . "** να είναι μια χρονιά γεμάτη υγεία, αισιοδοξία και επιτυχίες! 🥂🎆" . $thanks . $sign, $newYearSend],
            'easter' => ['🐣 Πάσχα', 'Καλό Πάσχα & Καλή Ανάσταση! 🕯️',
                "{greeting},\n\nσας ευχόμαστε **Καλό Πάσχα** και **Καλή Ανάσταση**, με υγεία, αγάπη και χαρά για εσάς και τους δικούς σας! 🕯️🌷" . $thanks . $sign, $easterSend],
            'holidays' => ['🏖️ Ενημέρωση για διακοπές', 'Ενημέρωση: θερινές διακοπές {company} ☀️',
                "{greeting},\n\nσας ενημερώνουμε ότι λόγω θερινών διακοπών το γραφείο μας θα παραμείνει κλειστό από **[από ημερομηνία]** έως και **[έως ημερομηνία]**.\n\nΤα αιτήματά σας θα εξυπηρετηθούν με σειρά προτεραιότητας μόλις επιστρέψουμε.\n\nΣας ευχόμαστε καλό καλοκαίρι! ☀️🌊" . $sign, $next('07-31')],
            'card' => ['💌 Ελεύθερη κάρτα', 'Θερμές ευχές από την ομάδα μας',
                "{greeting},\n\nσας ευχόμαστε υγεία, χαρά και κάθε επιτυχία!" . $thanks . $sign, ''],
        ];
        foreach ($out as $k => $p) {
            $out[$k][4] = $en[$k][0] ?? '';
            $out[$k][5] = $en[$k][1] ?? '';
        }
        return $out;
    }

    /** Text left from a preset that must be completed before sending ("[από ημερομηνία]"). */
    public static function unfilled(string $text): string
    {
        return preg_match('/\[(από|έως) ημερομηνία\]|\[(from|to) date\]/u', $text, $m) ? $m[0] : '';
    }

    /* ================================================================ name days */

    /** Orthodox Easter (Y-m-d) of a year: Julian computus + 13 days (1900-2099). */
    public static function easter(int $year): string
    {
        $a = $year % 4; $b = $year % 7; $c = $year % 19;
        $d = (19 * $c + 15) % 30; $e = (2 * $a + 4 * $b - $d + 34) % 7;
        $month = intdiv($d + $e + 114, 31); $day = (($d + $e + 114) % 31) + 1;
        return (new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day)))->modify('+13 days')->format('Y-m-d');
    }

    /** Name days that depend on Easter: key => [label, days from Easter, fixed MM-DD moved to Easter + days when it falls before it]. */
    public const MOVABLE_NAMEDAYS = [
        'lazaros'    => ['Λαζάρου (Λάζαρος, Λαζαρία) — Σάββατο του Λαζάρου', -8, ''],
        'vaios'      => ['Βαΐων (Βάιος, Βάγια) — Κυριακή των Βαΐων', -7, ''],
        'anastasios' => ['Ανάστασης (Αναστάσιος, Αναστασία) — Κυριακή του Πάσχα', 0, ''],
        'georgios'   => ['Αγίου Γεωργίου — 23 Απριλίου ή Δευτέρα του Πάσχα', 1, '04-23'],
        'markos'     => ['Αγίου Μάρκου — 25 Απριλίου ή Τρίτη του Πάσχα', 2, '04-25'],
        'zoi'        => ['Ζωοδόχου Πηγής (Ζωή, Πηγή) — Παρασκευή μετά το Πάσχα', 5, ''],
        'thomas'     => ['Αγίου Θωμά — Κυριακή μετά το Πάσχα', 7, ''],
        'triada'     => ['Αγίας Τριάδας (Τριαντάφυλλος) — Δευτέρα του Αγίου Πνεύματος', 50, ''],
    ];

    public const MONTHS_GEN = [1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου'];

    /** Normalised name day: "MM-DD", a key of MOVABLE_NAMEDAYS or ''. */
    public static function namedayValue(int $day, int $month, string $movable): string
    {
        if (isset(self::MOVABLE_NAMEDAYS[$movable])) return $movable;
        return $day > 0 && $month > 0 && checkdate($month, $day, 2024) ? sprintf('%02d-%02d', $month, $day) : '';
    }

    /** Name day from an import cell: "23/04", "23-4", "04-23", "23/04/1980" or a movable key/label. */
    public static function namedayFromText(string $text): string
    {
        $text = trim($text);
        if ($text === '') return '';
        if (isset(self::MOVABLE_NAMEDAYS[$text])) return $text;
        if (preg_match('/^(\d{2})-(\d{2})$/', $text, $m) && checkdate((int) $m[1], (int) $m[2], 2024)) return $text;
        if (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})(?:[\/.\-]\d{2,4})?$/', $text, $m)) return self::namedayValue((int) $m[1], (int) $m[2], '');
        $lower = mb_strtolower($text);
        foreach (self::MOVABLE_NAMEDAYS as $key => [$label]) {
            if (mb_strpos(mb_strtolower($label), $lower) === 0) return $key;
        }
        return '';
    }

    /** Date (Y-m-d) of a name day in a year, or ''. 29 February is celebrated on the 28th in common years. */
    public static function namedayDate(string $nd, int $year): string
    {
        if (isset(self::MOVABLE_NAMEDAYS[$nd])) {
            [, $offset, $fixed] = self::MOVABLE_NAMEDAYS[$nd];
            $easter = self::easter($year);
            if ($fixed !== '') {
                $date = $year . '-' . $fixed;
                return $date < $easter ? self::addDays($easter, $offset) : $date;
            }
            return self::addDays($easter, $offset);
        }
        if (!preg_match('/^(\d{2})-(\d{2})$/', $nd, $m)) return '';
        [$mo, $d] = [(int) $m[1], (int) $m[2]];
        if ($mo === 2 && $d === 29 && !checkdate(2, 29, $year)) $d = 28;
        return checkdate($mo, $d, $year) ? sprintf('%04d-%02d-%02d', $year, $mo, $d) : '';
    }

    /** "23 Απριλίου" or the label of a movable name day. */
    public static function namedayLabel(string $nd): string
    {
        if (isset(self::MOVABLE_NAMEDAYS[$nd])) return self::MOVABLE_NAMEDAYS[$nd][0];
        return preg_match('/^(\d{2})-(\d{2})$/', $nd, $m) ? (int) $m[2] . ' ' . self::MONTHS_GEN[(int) $m[1]] : '';
    }

    /** Active contacts with a name day in the next $days days (today included): [contact, date], by date. */
    public static function upcomingNamedays(int $days = 30): array
    {
        $db = self::db();
        $rows = $db->setQuery(self::query($db)->select('*')->from($db->quoteName(self::T_CONTACTS))
            ->where("status='active'")->where("nameday<>''"))->loadObjectList();
        $today = self::today();
        $until = self::addDays($today, $days);
        $year = (int) substr($today, 0, 4);
        $out = [];
        foreach ($rows as $c) {
            foreach ([$year, $year + 1] as $y) {
                $date = self::namedayDate((string) $c->nameday, $y);
                if ($date !== '' && $date >= $today && $date <= $until) {
                    $out[] = ['contact' => $c, 'date' => $date];
                    break;
                }
            }
        }
        usort($out, static fn($a, $b) => [$a['date'], self::contactLabel($a['contact'])] <=> [$b['date'], self::contactLabel($b['contact'])]);
        return $out;
    }

    /** [subject, html, unsubscribe url] of the name day wishes; $contact->id 0 = preview. */
    public static function buildNameday(object $contact): array
    {
        $prev = self::useLang($contact);
        try {
            $vars = self::contactVars($contact);
            $unsub = (int) $contact->id > 0 ? self::unsubscribeUrl($contact) : self::demoUnsubscribeUrl((string) ($contact->lang ?? 'el'));
            $html = self::renderText((string) self::setting('nameday_body'), $vars, ['banner' => self::namedayBanner(), 'banks' => '']);
            return [self::subject((string) self::setting('nameday_subject'), $vars), self::wrap($html, $unsub, self::absUrl((string) self::setting('nameday_image'))), (int) $contact->id > 0 ? $unsub : ''];
        } finally {
            self::useLang($prev);
        }
    }

    /** [background css, Outlook colour, text colour] of the {banner}. */
    public static function bannerColors(): array
    {
        $hex = static function (string $key): string {
            $v = strtolower(trim((string) self::setting($key)));
            return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : (string) self::defaults()[$key];
        };
        $bg1 = $hex('banner_bg1');
        $text = $hex('banner_text');
        if (!(int) self::setting('banner_gradient')) {
            return ['background-color:' . $bg1 . ';', $bg1, $text];
        }
        $stops = [$bg1, $hex('banner_bg2')];
        $bg3 = strtolower(trim((string) self::setting('banner_bg3')));
        if (preg_match('/^#[0-9a-f]{6}$/', $bg3)) $stops[] = $bg3;
        $css = count($stops) === 3 ? $stops[0] . ' 0%,' . $stops[1] . ' 55%,' . $stops[2] . ' 100%' : $stops[0] . ' 0%,' . $stops[1] . ' 100%';
        // Outlook for Windows: no gradients, the middle colour.
        return ['background-color:' . $stops[1] . ';background-image:linear-gradient(135deg,' . $css . ');', $stops[1], $text];
    }

    /** Colourful "Χρόνια Πολλά!" banner of the name day wishes ({banner}); Outlook shows the plain colour. */
    public static function namedayBanner(): string
    {
        $font = self::fontStack();
        [$bgCss, $bgMso, $fg] = self::bannerColors();
        $pill = static function (string $text, string $bg, string $fg) use ($font): string {
            return '<td style="padding:4px;"><span style="display:inline-block;padding:6px 13px;border-radius:999px;background:' . $bg . ';color:' . $fg . ';font-family:' . $font . ';font-size:13px;line-height:18px;font-weight:bold;white-space:nowrap;">' . $text . '</span></td>';
        };
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;border-collapse:separate;">'
            . '<tr><td align="center" bgcolor="' . $bgMso . '" style="' . $bgCss . 'border-radius:16px;padding:26px 18px 24px;text-align:center;">'
            . '<div style="font-size:30px;line-height:40px;letter-spacing:4px;">🎈🎉🎂🎁🎊</div>'
            . '<div style="font-family:' . $font . ';font-size:34px;line-height:42px;font-weight:bold;color:' . $fg . ';padding-top:6px;text-shadow:0 2px 6px rgba(0,0,0,.14);">' . self::t('Χρόνια Πολλά!') . '</div>'
            . '<div style="font-family:' . $font . ';font-size:16px;line-height:24px;color:' . $fg . ';padding-top:6px;">' . self::t('Χαρούμενη γιορτή, γεμάτη χαμόγελα! 🌟') . '</div>'
            . '</td></tr><tr><td align="center" style="padding-top:12px;"><table role="presentation" cellpadding="0" cellspacing="0" align="center"><tr>'
            . $pill(self::t('🌸 Υγεία'), '#ffe4ef', '#be185d') . $pill(self::t('💛 Χαρά'), '#fff4cc', '#a16207') . $pill(self::t('❤️ Αγάπη'), '#fee2e2', '#b91c1c') . $pill(self::t('⭐ Επιτυχία'), '#e0f2fe', '#1d4ed8')
            . '</tr></table></td></tr></table>';
    }

    /** The wishes of the contacts who celebrate today (once a year each; not to unsubscribed contacts). */
    public static function queueNamedays(): int
    {
        if (!(int) self::setting('nameday_enabled')) return 0;
        $today = self::today();
        $n = 0;
        foreach (self::upcomingNamedays(0) as $row) {
            $c = $row['contact'];
            if ($row['date'] !== $today || $c->unsubscribed_at) continue;
            [$subject, $body, $unsub] = self::buildNameday($c);
            $n += self::queue(['contact_id' => (int) $c->id, 'kind' => 'greeting', 'ref' => 'nameday:' . (int) $c->id . ':' . substr($today, 0, 4),
                'to_email' => $c->email, 'subject' => $subject, 'body' => $body, 'unsub_url' => $unsub]) ? 1 : 0;
        }
        return $n;
    }

    /* ================================================================ queue & sending */

    /** Queues a message; a duplicate non-empty ref is ignored. Returns the id or 0. */
    public static function queue(array $m): int
    {
        $db = self::db();
        $now = self::now();
        $cols = [
            'contact_id' => (int) ($m['contact_id'] ?? 0),
            'kind'       => $db->quote($m['kind']),
            'to_email'   => $db->quote($m['to_email']),
            'subject'    => $db->quote(mb_substr((string) $m['subject'], 0, 255)),
            'body'       => $db->quote($m['body']),
            'unsub_url'  => $db->quote((string) ($m['unsub_url'] ?? '')),
            'status'     => $db->quote('queued'),
            'created'    => $db->quote($now),
            'scheduled'  => $db->quote($m['scheduled'] ?? $now),
            'manual'     => self::$manual ? 1 : 0,
        ];
        // NULL keeps the unique ref index free for messages without a ref.
        $cols['ref'] = empty($m['ref']) ? 'NULL' : $db->quote($m['ref']);
        $cols['campaign_id'] = empty($m['campaign_id']) ? 'NULL' : (int) $m['campaign_id'];
        $sql = 'INSERT IGNORE INTO ' . $db->quoteName(self::T_MESSAGES) . ' (' . implode(',', array_map([$db, 'quoteName'], array_keys($cols))) . ') VALUES (' . implode(',', $cols) . ')';
        $db->setQuery($sql)->execute();
        return (int) $db->getAffectedRows() > 0 ? (int) $db->insertid() : 0;
    }

    /** Atomically claims and sends one queued message. */
    public static function sendNow(int $id): bool
    {
        $db = self::db();
        $db->setQuery(self::query($db)->update($db->quoteName(self::T_MESSAGES))
            ->set(["status='sending'", 'attempts=attempts+1', 'claimed=' . $db->quote(self::now())])
            ->where('id=' . $id)->where("status='queued'"))->execute();
        if ($db->getAffectedRows() < 1) {
            return false;
        }
        return self::deliver(self::message($id));
    }

    private static function deliver(object $m): bool
    {
        $db = self::db();
        $set = static function (array $fields) use ($db, $m) {
            $sets = [];
            foreach ($fields as $k => $v) {
                $sets[] = $db->quoteName($k) . '=' . ($v === null ? 'NULL' : (is_int($v) ? $v : $db->quote($v)));
            }
            $db->setQuery(self::query($db)->update($db->quoteName(self::T_MESSAGES))->set($sets)->where('id=' . (int) $m->id))->execute();
        };

        $contact = (int) $m->contact_id > 0 ? self::contact((int) $m->contact_id) : null;
        $skip = self::skipReason($m, $contact);
        if ($skip !== '') {
            $set(['status' => 'cancelled', 'last_error' => $skip]);
            return false;
        }

        $error = '';
        try {
            // Tests go to the administrator only; the name day wishes are copied to the archive, the
            // mailings are not (one copy per recipient is too much: they are in the history).
            $mailer = self::senderMailer(!in_array($m->kind, ['test', 'campaign', 'notice'], true));
            if (in_array($m->kind, ['campaign', 'greeting'], true) && (string) $m->unsub_url !== '') {
                // One-click unsubscribe (RFC 8058): Gmail / Outlook show their own button.
                $mailer->addCustomHeader('List-Unsubscribe', '<' . $m->unsub_url . '>');
                $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            }
            // Several recipients separated by "," or ";" («Αποστολή ξανά»).
            $to = self::emails((string) $m->to_email);
            if (!$to) {
                throw new \RuntimeException('Μη έγκυρο email παραλήπτη.');
            }
            foreach ($to as $addr) {
                $mailer->addRecipient($addr);
            }
            $mailer->setSubject(preg_replace('/[\r\n]+/', ' ', (string) $m->subject));
            $mailer->isHtml(true);
            $mailer->setBody((string) $m->body);
            $mailer->AltBody = self::toText((string) $m->body);
            $ok = $mailer->Send();
            if ($ok !== true) {
                $error = (string) ($mailer->ErrorInfo ?? '') ?: 'Η αποστολή απέτυχε.';
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage() ?: get_class($e);
        }

        if ($error === '') {
            $set(['status' => 'sent', 'sent' => self::now(), 'last_error' => null]);
            return true;
        }
        $retry = (int) $m->attempts < self::MAX_ATTEMPTS && $m->kind !== 'test';
        $set(['status' => $retry ? 'queued' : 'failed', 'last_error' => mb_substr($error, 0, 1000), 'scheduled' => self::now(900 * max(1, (int) $m->attempts))]);
        return false;
    }

    /** [name, email] the messages are sent from (for display). */
    public static function senderOf(): array
    {
        $app = Factory::getApplication();
        $email = trim((string) self::setting('from_email'));
        $name = trim(preg_replace('/[\r\n"<>]+/', '', (string) self::setting('from_name')));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [$name !== '' ? $name : self::brandName(), $email];
        }
        return [$name !== '' ? $name : (string) $app->get('fromname'), (string) $app->get('mailfrom')];
    }

    /** Mailer with the sender, name and reply-to of the settings (and the archive copy). */
    public static function senderMailer(bool $archive = true)
    {
        $mailer = self::mailer();
        if ($archive) {
            $a = trim((string) self::setting('archive_email'));
            if ($a !== '' && filter_var($a, FILTER_VALIDATE_EMAIL)) {
                try {
                    $mailer->addBcc($a);
                } catch (\Throwable $e) {
                }
            }
        }
        $fromEmail = trim((string) self::setting('from_email'));
        $fromName = trim(preg_replace('/[\r\n"<>]+/', '', (string) self::setting('from_name')));
        if ($fromEmail !== '' && filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $mailer->setSender([$fromEmail, $fromName !== '' ? $fromName : self::brandName()]);
        } elseif ($fromName !== '') {
            $mailer->setSender([(string) Factory::getApplication()->get('mailfrom'), $fromName]);
        }
        $replyTo = trim((string) self::setting('reply_to'));
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mailer->addReplyTo($replyTo);
        }
        return $mailer;
    }

    private static function mailer()
    {
        $container = Factory::getContainer();
        if (interface_exists(MailerFactoryInterface::class) && $container->has(MailerFactoryInterface::class)) {
            $mailer = $container->get(MailerFactoryInterface::class)->createMailer();
        } else {
            $mailer = clone Factory::getMailer();
        }
        return $mailer;
    }

    /** Last checks before sending: a queued message may no longer be appropriate. */
    private static function skipReason(object $m, ?object $contact): string
    {
        if ($m->kind === 'test' || $m->kind === 'notice') return '';
        // "Αποστολή ξανά": the address was chosen by hand, now.
        if (strpos((string) ($m->ref ?? ''), 'resend:') === 0) return '';
        if (!$contact) return 'Η επαφή δεν υπάρχει πλέον.';
        if ($contact->status !== 'active') return 'Η επαφή είναι ανενεργή.';
        if ($contact->unsubscribed_at) return 'Η επαφή έχει διαγραφεί από τις ενημερώσεις.';
        if ($m->kind === 'campaign' && preg_match('/^campaign:\d+:\d+:x:/', (string) $m->ref)) {
            // An extra greeting recipient: still in the contact's list.
            foreach (self::greetingExtras($contact) as $addr) {
                if (strcasecmp($addr, (string) $m->to_email) === 0) return '';
            }
            return 'Το email αφαιρέθηκε από τους επιπλέον παραλήπτες της επαφής.';
        }
        if (strcasecmp((string) $contact->email, (string) $m->to_email) !== 0) return 'Το email της επαφής άλλαξε μετά τη δημιουργία του μηνύματος.';
        return '';
    }

    /* ================================================================ sending rate */

    /** [messages, minutes] of the sending rate of the mailings; null = no limit. */
    public static function bulkRate(): ?array
    {
        $count = (int) self::setting('bulk_rate_count');
        $minutes = max(1, (int) self::setting('bulk_rate_minutes'));
        return $count > 0 ? [$count, $minutes] : null;
    }

    /**
     * How many mailing messages may go out now (null = no limit): within the window of the rate
     * (e.g. 30 per 60 minutes) and evenly spread, one every minutes/count and a few at most per
     * run, so 30/hour sends ~1 message every 2 minutes and not 30 at once.
     */
    public static function bulkAllowance(): ?int
    {
        $rate = self::bulkRate();
        if (!$rate) return null;
        [$count, $minutes] = $rate;
        $db = self::db();
        $base = static fn() => self::query($db)->from($db->quoteName(self::T_MESSAGES))->where("kind='campaign'")->where("status='sent'");
        $inWindow = (int) $db->setQuery($base()->select('COUNT(*)')->where('sent>=' . $db->quote(self::now(-$minutes * 60))))->loadResult();
        $left = $count - $inWindow;
        if ($left <= 0) return 0;
        $gap = $minutes * 60 / $count; // seconds between two messages
        $burst = max(1, (int) ceil($count * 10 / $minutes)); // at most ~10 minutes' worth per run
        $last = (string) $db->setQuery($base()->select('MAX(sent)'))->loadResult();
        $due = $last === '' ? $burst : (int) floor((time() - strtotime($last . ' UTC')) / $gap);
        return max(0, min($left, $burst, $due));
    }

    /**
     * Hours of the day in which the mailings go out: [from, to] in minutes after midnight (time zone
     * of the settings), or null = all day. "to" is excluded; from > to is a window over midnight.
     */
    public static function bulkHours(): ?array
    {
        $parse = static fn(string $k): ?int => preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) self::setting($k)), $m) ? (int) $m[1] * 60 + (int) $m[2] : null;
        [$from, $to] = [$parse('bulk_hours_from'), $parse('bulk_hours_to')];
        if ($from === null && $to === null) return null;
        $from ??= 0;
        $to ??= 1440;
        return $from === $to ? null : [$from, $to];
    }

    /** "08:00–21:00", or '' for all day. */
    public static function bulkHoursLabel(): string
    {
        $h = self::bulkHours();
        $f = static fn(int $m): string => sprintf('%02d:%02d', intdiv($m % 1440, 60), $m % 60);
        return $h ? $f($h[0]) . '–' . ($h[1] === 1440 ? '24:00' : $f($h[1])) : '';
    }

    /** Whether the mailings may go out at $at (now by default). */
    public static function bulkHoursOpen(?\DateTimeImmutable $at = null): bool
    {
        $h = self::bulkHours();
        if (!$h) return true;
        $at = ($at ?? new \DateTimeImmutable('now'))->setTimezone(self::tz());
        $t = (int) $at->format('G') * 60 + (int) $at->format('i');
        return $h[0] < $h[1] ? $t >= $h[0] && $t < $h[1] : $t >= $h[0] || $t < $h[1];
    }

    /** Estimated duration (text) of a mailing of $n messages from now, with the hours of sending; '' without a rate. */
    public static function bulkDuration(int $n): string
    {
        $rate = self::bulkRate();
        if (!$rate || $n <= 1) return '';
        $need = (int) ceil(($n - 1) * $rate[1] / $rate[0]); // minutes of sending
        $hours = self::bulkHours();
        if (!$hours) return self::minutesLabel($need);
        // Walk through the days: send within the hours, wait outside them.
        $start = (new \DateTimeImmutable('now'))->setTimezone(self::tz());
        $t = $start;
        for ($guard = 0; $need > 0 && $guard < 1000; $guard++) {
            $mins = (int) $t->format('G') * 60 + (int) $t->format('i');
            $dayStart = $t->setTime(0, 0);
            if (self::bulkHoursOpen($t)) {
                // Minutes until the window closes.
                $close = $hours[1] > $mins ? $hours[1] : $hours[1] + 1440;
                $take = min($need, $close - $mins);
                $need -= $take;
                $t = $t->modify('+' . $take . ' minutes');
            } else {
                $open = $hours[0] > $mins ? $hours[0] : $hours[0] + 1440;
                $t = $dayStart->modify('+' . $open . ' minutes');
            }
        }
        $total = (int) round(($t->getTimestamp() - $start->getTimestamp()) / 60);
        return self::minutesLabel($total) . ', ολοκλήρωση ' . self::DAYS_SHORT[(int) $t->format('w')] . ' ' . $t->format('d/m H:i');
    }

    private const DAYS_SHORT = ['Κυρ', 'Δευ', 'Τρί', 'Τετ', 'Πέμ', 'Παρ', 'Σάβ'];

    private static function minutesLabel(int $mins): string
    {
        if ($mins < 60) return '~' . max(1, $mins) . ' λεπτά';
        if ($mins >= 1440) {
            $d = intdiv($mins, 1440);
            $h = intdiv($mins % 1440, 60);
            return '~' . $d . ($d === 1 ? ' ημέρα' : ' ημέρες') . ($h ? ' και ' . $h . ($h === 1 ? ' ώρα' : ' ώρες') : '');
        }
        $h = intdiv($mins, 60);
        $m = $mins % 60;
        return '~' . $h . ($h === 1 ? ' ώρα' : ' ώρες') . ($m ? ' και ' . $m . ' λεπτά' : '');
    }

    /** "30 μηνύματα ανά 60 λεπτά, 08:00–21:00" or "χωρίς όριο". */
    public static function bulkRateLabel(): string
    {
        $rate = self::bulkRate();
        $hours = self::bulkHoursLabel();
        return ($rate ? $rate[0] . ' μηνύματα ανά ' . $rate[1] . ' λεπτά' : 'χωρίς όριο') . ($hours !== '' ? ', ώρες ' . $hours : '');
    }

    /** Sends the next batch of due messages. Returns [sent, failed]. */
    public static function processQueue(?int $limit = null): array
    {
        $db = self::db();
        // Messages left in "sending" by an interrupted run go back to the queue.
        $db->setQuery(self::query($db)->update($db->quoteName(self::T_MESSAGES))->set("status='queued'")
            ->where("status='sending'")->where('claimed<' . $db->quote(self::now(-1800))))->execute();
        $limit = $limit ?: max(1, min(200, (int) self::setting('batch_size')));
        $due = static fn() => self::query($db)->select('id')->from($db->quoteName(self::T_MESSAGES))
            ->where("status='queued'")->where('scheduled<=' . $db->quote(self::now()))->order('scheduled ASC, id ASC');
        // Outside the hours of sending the mailings wait (the rest goes out as usual).
        $bulk = self::bulkHoursOpen() ? self::bulkAllowance() : 0;
        if ($bulk === null) {
            $ids = $db->setQuery($due(), 0, $limit)->loadColumn();
        } else {
            // Name day wishes and tests first; the mailings only within their rate.
            $ids = $db->setQuery($due()->where("kind<>'campaign'"), 0, $limit)->loadColumn();
            $room = min($bulk, $limit - count($ids));
            if ($room > 0) {
                $ids = array_merge($ids, $db->setQuery($due()->where("kind='campaign'"), 0, $room)->loadColumn());
            }
        }
        $sent = $failed = 0;
        foreach ($ids as $id) {
            self::sendNow((int) $id) ? $sent++ : $failed++;
        }
        return [$sent, $failed];
    }

    /** Time of day (time zone of the settings) from which the name day wishes go out: [hour, minute] or null = any time. */
    public static function sendTime(): ?array
    {
        $saved = self::params()->get('send_time', null);
        if ($saved !== null && trim((string) $saved) === '') {
            return null; // explicitly cleared: send whenever the task runs
        }
        $raw = trim((string) self::setting('send_time'));
        return preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $raw, $m) ? [(int) $m[1], (int) $m[2]] : [9, 30];
    }

    public static function sendTimeLabel(): string
    {
        $t = self::sendTime();
        return $t ? sprintf('%02d:%02d', $t[0], $t[1]) : '';
    }

    /** True from the send time of today until midnight (always true when no time is set). */
    public static function sendTimeReached(): bool
    {
        $t = self::sendTime();
        if (!$t) {
            return true;
        }
        $now = new \DateTimeImmutable('now', self::tz());
        return (int) $now->format('G') * 60 + (int) $now->format('i') >= $t[0] * 60 + $t[1];
    }

    /** The scheduled task of this component and the way Joomla triggers it (for the dashboard). */
    public static function schedulerInfo(): array
    {
        $db = self::db();
        $out = ['task' => null, 'lazy' => true, 'webcron' => false, 'plugin' => false];
        try {
            $out['plugin'] = (bool) $db->setQuery(self::query($db)->select('enabled')->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . '=' . $db->quote('plugin'))->where($db->quoteName('folder') . '=' . $db->quote('task'))
                ->where($db->quoteName('element') . '=' . $db->quote('greetings')))->loadResult();
            $out['task'] = $db->setQuery(self::query($db)->select('id, title, state, execution_rules, last_execution, next_execution, times_executed')
                ->from($db->quoteName('#__scheduler_tasks'))->where($db->quoteName('type') . ' = ' . $db->quote(self::TASK_TYPE))->order('state DESC, id ASC'), 0, 1)->loadObject() ?: null;
            $p = ComponentHelper::getParams('com_scheduler');
            $out['lazy'] = (bool) (int) $p->get('lazy_scheduler.enabled', 1);
            $out['webcron'] = (bool) (int) $p->get('webcron.enabled', 0);
        } catch (\Throwable $e) {
        }
        return $out;
    }

    /**
     * One run (scheduled task or "Εκτέλεση τώρα"): scheduled campaigns whose time has come, the
     * name day wishes of today (from the send time on; once a year per contact, so later runs of
     * the same day add nothing), then the next batch of the queue. $force ignores the send time.
     */
    public static function run(bool $force = false): array
    {
        $due = $force || self::sendTimeReached();
        $queued = self::queueScheduledCampaigns() + ($due ? self::queueNamedays() : 0);
        [$sent, $failed] = self::processQueue();
        try {
            Markup::saveParam('last_run', self::now());
        } catch (\Throwable $e) {
        }
        return ['queued' => $queued, 'sent' => $sent, 'failed' => $failed];
    }

    public static function sendTest(string $to, string $subject, string $body): bool
    {
        $id = self::queue(['kind' => 'test', 'to_email' => $to, 'subject' => (preg_match('/[\x{0370}-\x{03FF}]/u', $subject) ? '[ΔΟΚΙΜΗ] ' : '[TEST] ') . $subject, 'body' => $body,
            'ref' => 'test:' . bin2hex(random_bytes(6))]);
        return $id > 0 && self::sendNow($id);
    }
}
