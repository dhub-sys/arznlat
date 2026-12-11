<?php
namespace Dazzlink\Component\Greetings\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;

/**
 * Brevo (ex Sendinblue): sending through the transactional e-mail API (v3), the account /
 * sender checks of the settings, and the webhook that brings back deliveries, opens, bounces,
 * spam complaints and unsubscribes.
 *
 * Transports (setting mail_transport):
 *  - joomla     : the mailer of Joomla's Global Configuration
 *  - brevo_api  : https://api.brevo.com/v3/smtp/email with the API key
 *  - smtp       : an SMTP server of its own (smtp-relay.brevo.com:587 by default)
 */
final class Brevo
{
    public const API = 'https://api.brevo.com/v3/';
    public const SMTP_HOST = 'smtp-relay.brevo.com';

    public const TRANSPORTS = [
        'joomla' => 'Joomla (Γενική Διαμόρφωση)',
        'brevo_api' => 'Brevo – API (συνιστάται)',
        'smtp' => 'SMTP (π.χ. Brevo SMTP relay)',
    ];

    /** Webhook events of Brevo => message state shown in the history. */
    public const EVENTS = [
        'request' => 'Παραλήφθηκε από το Brevo', 'sent' => 'Παραλήφθηκε από το Brevo', 'delivered' => 'Παραδόθηκε',
        'deferred' => 'Καθυστέρηση παράδοσης', 'soft_bounce' => 'Προσωρινή απόρριψη (soft bounce)', 'hard_bounce' => 'Οριστική απόρριψη (hard bounce)',
        'invalid_email' => 'Μη έγκυρο email', 'blocked' => 'Μπλοκαρίστηκε από το Brevo', 'error' => 'Σφάλμα Brevo',
        'opened' => 'Ανοίχτηκε', 'unique_opened' => 'Ανοίχτηκε', 'click' => 'Πάτησε σύνδεσμο',
        'spam' => 'Αναφορά ως spam', 'unsubscribed' => 'Διαγραφή από τη λίστα (Brevo)',
    ];

    /** Later states do not go back to earlier ones (an "opened" is never overwritten by a late "delivered"). */
    private const RANK = [
        'request' => 1, 'sent' => 1, 'deferred' => 2, 'soft_bounce' => 3, 'delivered' => 4, 'unique_opened' => 5, 'opened' => 5, 'click' => 6,
        'error' => 7, 'blocked' => 8, 'invalid_email' => 8, 'hard_bounce' => 8, 'unsubscribed' => 9, 'spam' => 9,
    ];

    /** Events that mean the address must not get e-mails any more. */
    public const STOP_EVENTS = ['hard_bounce', 'invalid_email', 'blocked', 'spam', 'unsubscribed'];

    public static function transport(): string
    {
        $t = (string) Greetings::setting('mail_transport');
        return isset(self::TRANSPORTS[$t]) ? $t : 'joomla';
    }

    public static function apiKey(): string
    {
        return trim((string) Greetings::params()->get('brevo_api_key', ''));
    }

    /** "xkeysib-…a1b2" for the settings (the key itself is never shown again). */
    public static function masked(string $secret): string
    {
        $secret = trim($secret);
        if ($secret === '') {
            return '';
        }
        return (strlen($secret) > 12 ? substr($secret, 0, 8) : '') . '…' . substr($secret, -4);
    }

    public static function tags(): array
    {
        $tags = [];
        foreach (preg_split('/[,;]+/', (string) Greetings::setting('brevo_tags')) as $t) {
            $t = trim($t);
            if ($t !== '' && !in_array($t, $tags, true)) {
                $tags[] = mb_substr($t, 0, 50);
            }
        }
        return $tags;
    }

    /* ================================================================ API */

    /** [HTTP code, decoded body (array) or null, raw body]. Throws only when there is no connection at all. */
    public static function request(string $method, string $path, ?array $payload = null, ?string $key = null): array
    {
        $key = $key ?? self::apiKey();
        if ($key === '') {
            throw new \RuntimeException('Δεν έχει οριστεί κλειδί API του Brevo (Ρυθμίσεις → Τρόπος αποστολής).');
        }
        $headers = ['api-key' => $key, 'Accept' => 'application/json', 'Content-Type' => 'application/json'];
        $http = HttpFactory::getHttp();
        $url = self::API . ltrim($path, '/');
        $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        switch (strtoupper($method)) {
            case 'GET':
                $r = $http->get($url, $headers, 30);
                break;
            case 'DELETE':
                $r = $http->delete($url, $headers, 30);
                break;
            case 'PUT':
                $r = $http->put($url, (string) $body, $headers, 30);
                break;
            default:
                $r = $http->post($url, (string) $body, $headers, 60);
        }
        $raw = (string) $r->body;
        $data = json_decode($raw, true);
        return [(int) $r->code, is_array($data) ? $data : null, $raw];
    }

    /** Readable error of an API answer. */
    public static function error(int $code, ?array $data, string $raw = ''): string
    {
        $msg = trim((string) ($data['message'] ?? ''));
        $hint = [
            401 => 'Το κλειδί API δεν είναι έγκυρο ή έχει απενεργοποιηθεί.',
            402 => 'Δεν υπάρχουν διαθέσιμα credits στον λογαριασμό Brevo.',
            403 => 'Ο λογαριασμός Brevo δεν επιτρέπει αυτή την ενέργεια (π.χ. μη ενεργοποιημένα transactional emails ή περιορισμός IP).',
            429 => 'Ξεπεράστηκε το όριο αιτημάτων του Brevo· θα ξαναδοκιμαστεί αργότερα.',
        ][$code] ?? '';
        $out = 'Brevo ' . $code . ($msg !== '' ? ': ' . $msg : ($raw !== '' && $code >= 500 ? ': ' . mb_substr(strip_tags($raw), 0, 200) : ''));
        return $hint !== '' ? $out . ' — ' . $hint : $out;
    }

    /**
     * Sends one message of the queue. Returns [ok, error, Brevo message id].
     *
     * @param array $mail to, subject, html, text, from [email, name], reply_to, bcc, headers, tags
     */
    public static function send(array $mail): array
    {
        $payload = [
            'sender' => array_filter(['email' => $mail['from'][0], 'name' => $mail['from'][1] ?? '']),
            'to' => [array_filter(['email' => $mail['to'], 'name' => $mail['to_name'] ?? ''])],
            'subject' => $mail['subject'],
            'htmlContent' => $mail['html'],
            'textContent' => $mail['text'],
        ];
        if (!empty($mail['reply_to'])) {
            $payload['replyTo'] = ['email' => $mail['reply_to']];
        }
        if (!empty($mail['bcc'])) {
            $payload['bcc'] = [['email' => $mail['bcc']]];
        }
        $headers = (array) ($mail['headers'] ?? []);
        if ((int) Greetings::setting('brevo_sandbox') === 1) {
            // Validated by Brevo but never delivered (for testing the settings).
            $headers['X-Sib-Sandbox'] = 'drop';
        }
        if ($headers) {
            $payload['headers'] = $headers;
        }
        if (!empty($mail['tags'])) {
            $payload['tags'] = array_values($mail['tags']);
        }

        try {
            [$code, $data, $raw] = self::request('POST', 'smtp/email', $payload);
        } catch (\Throwable $e) {
            return [false, 'Brevo: ' . ($e->getMessage() ?: get_class($e)), ''];
        }
        if ($code >= 200 && $code < 300) {
            $id = (string) ($data['messageId'] ?? (is_array($data['messageIds'] ?? null) ? reset($data['messageIds']) : ''));
            return [true, '', $id];
        }
        return [false, self::error($code, $data, $raw), ''];
    }

    /**
     * Account check for the settings: [ok, lines of text]. Also checks that the sender of the
     * settings is a verified sender of the account (Brevo rejects the others).
     */
    public static function check(?string $key = null): array
    {
        $lines = [];
        try {
            [$code, $acc, $raw] = self::request('GET', 'account', null, $key);
        } catch (\Throwable $e) {
            return [false, ['Αποτυχία σύνδεσης με το Brevo: ' . $e->getMessage()]];
        }
        if ($code !== 200 || !$acc) {
            return [false, [self::error($code, $acc, $raw)]];
        }
        $who = trim(($acc['companyName'] ?? '') ?: trim(($acc['firstName'] ?? '') . ' ' . ($acc['lastName'] ?? '')));
        $lines[] = 'Λογαριασμός Brevo: ' . ($who !== '' ? $who . ' – ' : '') . ($acc['email'] ?? '');
        foreach ((array) ($acc['plan'] ?? []) as $plan) {
            $credits = isset($plan['credits']) ? (string) $plan['credits'] : '';
            $lines[] = 'Πακέτο: ' . ($plan['type'] ?? '') . ($credits !== '' ? ' — διαθέσιμα credits: ' . $credits . (!empty($plan['creditsType']) ? ' (' . $plan['creditsType'] . ')' : '') : '');
        }
        $ok = true;
        [, $from] = Greetings::senderOf();
        try {
            [$sc, $senders] = self::request('GET', 'senders', null, $key);
            if ($sc === 200 && is_array($senders['senders'] ?? null)) {
                $active = [];
                foreach ($senders['senders'] as $s) {
                    if (!empty($s['active']) && !empty($s['email'])) {
                        $active[] = strtolower((string) $s['email']);
                    }
                }
                $domain = strtolower((string) substr(strrchr((string) $from, '@') ?: '', 1));
                $domainOk = false;
                try {
                    [$dc, $domains] = self::request('GET', 'senders/domains', null, $key);
                    foreach ((array) ($dc === 200 ? ($domains['domains'] ?? []) : []) as $d) {
                        if (strtolower((string) ($d['domain_name'] ?? '')) === $domain && !empty($d['authenticated'])) {
                            $domainOk = true;
                        }
                    }
                } catch (\Throwable $e) {
                }
                if (in_array(strtolower((string) $from), $active, true) || $domainOk) {
                    $lines[] = 'Ο αποστολέας ' . $from . ' είναι επιβεβαιωμένος στο Brevo' . ($domainOk ? ' (πιστοποιημένο domain).' : '.');
                } else {
                    $ok = false;
                    $lines[] = 'ΠΡΟΣΟΧΗ: ο αποστολέας ' . $from . ' δεν είναι επιβεβαιωμένος αποστολέας του Brevo' . ($active ? ' (επιβεβαιωμένοι: ' . implode(', ', $active) . ')' : '') . '. Προσθέστε τον στο Brevo → Senders, Domains & Dedicated IPs ή αλλάξτε το «Email αποστολέα».';
                }
            }
        } catch (\Throwable $e) {
        }
        Markup::saveParam('brevo_checked', json_encode(['at' => Greetings::now(), 'ok' => $ok, 'lines' => $lines], JSON_UNESCAPED_UNICODE));
        return [$ok, $lines];
    }

    /* ================================================================ webhook */

    public static function webhookKey(): string
    {
        $secret = (string) Factory::getApplication()->get('secret', '');
        return substr(hash_hmac('sha256', 'greetings-brevo-webhook', $secret), 0, 32);
    }

    public static function webhookUrl(): string
    {
        return rtrim(Greetings::siteRoot(), '/') . '/index.php?option=' . Greetings::OPTION . '&task=brevo.webhook&format=raw&key=' . self::webhookKey();
    }

    /** Creates (or re-creates) the transactional webhook of this site in the Brevo account. */
    public static function createWebhook(): array
    {
        $url = self::webhookUrl();
        // An older webhook of this site (another key or path) is replaced.
        try {
            [$code, $list] = self::request('GET', 'webhooks?type=transactional');
            foreach ((array) ($code === 200 ? ($list['webhooks'] ?? []) : []) as $w) {
                if (strpos((string) ($w['url'] ?? ''), 'option=' . Greetings::OPTION . '&task=brevo.webhook') !== false
                    && strpos((string) $w['url'], rtrim(Greetings::siteRoot(), '/')) === 0) {
                    self::request('DELETE', 'webhooks/' . (int) $w['id']);
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            [$code, $data, $raw] = self::request('POST', 'webhooks', [
                'type' => 'transactional',
                'url' => $url,
                'description' => 'Ευχές & Αποστολές – ' . Greetings::brandName(),
                'events' => ['delivered', 'hardBounce', 'softBounce', 'blocked', 'spam', 'invalid', 'deferred', 'opened', 'uniqueOpened', 'click', 'unsubscribed', 'error'],
            ]);
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
        if ($code >= 200 && $code < 300) {
            Markup::saveParam('brevo_webhook_id', (string) ($data['id'] ?? ''));
            return [true, 'Δημιουργήθηκε webhook στο Brevo: ' . $url];
        }
        return [false, self::error($code, $data, $raw)];
    }

    /**
     * Applies one webhook event. Only events of messages sent by this component (known Brevo
     * message id) change anything. Returns a short text for the log/answer.
     */
    public static function handle(array $ev): string
    {
        $event = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', (string) ($ev['event'] ?? '')));
        $event = ['hardbounce' => 'hard_bounce', 'softbounce' => 'soft_bounce', 'invalid' => 'invalid_email', 'uniqueopened' => 'unique_opened', 'complaint' => 'spam'][$event] ?? $event;
        $mid = trim((string) ($ev['message-id'] ?? $ev['message_id'] ?? $ev['messageId'] ?? ''));
        if ($mid === '' || !isset(self::EVENTS[$event])) {
            return 'ignored';
        }
        $db = Factory::getContainer()->get('DatabaseDriver');
        $m = $db->setQuery(Greetings::query($db)->select('*')->from($db->quoteName(Greetings::T_MESSAGES))
            ->where($db->quoteName('provider_id') . '=' . $db->quote($mid)), 0, 1)->loadObject();
        if (!$m) {
            return 'unknown message';
        }
        $reason = trim((string) ($ev['reason'] ?? ''));
        $sets = [];
        if ((self::RANK[$event] ?? 0) >= (self::RANK[(string) $m->provider_status] ?? 0)) {
            $sets[] = $db->quoteName('provider_status') . '=' . $db->quote($event);
        }
        if (in_array($event, ['hard_bounce', 'soft_bounce', 'invalid_email', 'blocked', 'error', 'deferred'], true)) {
            $sets[] = $db->quoteName('last_error') . '=' . $db->quote(mb_substr(self::EVENTS[$event] . ($reason !== '' ? ': ' . $reason : ''), 0, 1000));
        }
        if (in_array($event, ['hard_bounce', 'invalid_email', 'blocked', 'error'], true)) {
            $sets[] = $db->quoteName('status') . '=' . $db->quote('failed');
        }
        if ($sets) {
            $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))->set($sets)->where('id=' . (int) $m->id))->execute();
        }

        // The contact: no more e-mails to an address that bounces or complains.
        $contact = (int) $m->contact_id > 0 ? Greetings::contact((int) $m->contact_id) : null;
        if ($contact && strcasecmp((string) $contact->email, (string) $m->to_email) === 0 && in_array($event, self::STOP_EVENTS, true)) {
            $c = [];
            if (in_array($event, ['spam', 'unsubscribed'], true) && (int) Greetings::setting('brevo_sync_unsubscribes') === 1 && !$contact->unsubscribed_at) {
                $c[] = $db->quoteName('unsubscribed_at') . '=' . $db->quote(Greetings::now());
            }
            if (in_array($event, ['hard_bounce', 'invalid_email', 'blocked'], true) && (int) Greetings::setting('brevo_deactivate_bounces') === 1 && $contact->status === 'active') {
                $c[] = $db->quoteName('status') . '=' . $db->quote('inactive');
            }
            if ($c) {
                $note = '[' . Greetings::dateGr(Greetings::today()) . '] Brevo: ' . self::EVENTS[$event] . ($reason !== '' ? ' (' . $reason . ')' : '');
                $c[] = $db->quoteName('notes') . '=' . $db->quote(trim((string) $contact->notes . "\n" . $note));
                $c[] = $db->quoteName('modified') . '=' . $db->quote(Greetings::now());
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))->set($c)->where('id=' . (int) $contact->id))->execute();
                // Nothing more is sent to them from the queue.
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
                    ->set([$db->quoteName('status') . "='cancelled'", $db->quoteName('last_error') . '=' . $db->quote($note)])
                    ->where('contact_id=' . (int) $contact->id)->where("status='queued'")->where("kind IN ('campaign','greeting')"))->execute();
            }
        }
        return $event;
    }
}
