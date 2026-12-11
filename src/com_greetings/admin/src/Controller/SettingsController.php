<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Markup;

/** Ρυθμίσεις: business, sender, sending, bank accounts, name day wishes and banner colours. */
class SettingsController extends AbstractTaskController
{
    public function save(): void
    {
        $this->guard('core.admin');
        $post = $this->input->post;
        $banks = [];
        $names = (array) $post->get('bank_name', [], 'array');
        $ibans = (array) $post->get('bank_iban', [], 'array');
        $bens = (array) $post->get('bank_beneficiary', [], 'array');
        foreach ($names as $i => $n) {
            $row = ['name' => mb_substr(trim((string) $n), 0, 120), 'iban' => mb_substr(strtoupper(preg_replace('/\s+/', '', (string) ($ibans[$i] ?? ''))), 0, 40), 'beneficiary' => mb_substr(trim((string) ($bens[$i] ?? '')), 0, 190)];
            if (implode('', $row) !== '') $banks[] = $row;
        }
        $tz = trim((string) $post->getString('timezone', ''));
        $values = [
            'brand_name' => $this->str('brand_name'), 'brand_address' => $this->str('brand_address', 255), 'brand_phone' => $this->str('brand_phone', 80),
            'brand_email' => $this->email('brand_email'), 'brand_website' => $this->str('brand_website', 255),
            'accent_color' => $this->hex('accent_color'), 'secondary_color' => $this->hex('secondary_color'),
            'footer' => mb_substr(trim((string) $post->getString('footer', '')), 0, 2000),
            'font' => isset(Greetings::FONTS[$post->getCmd('font', '')]) ? $post->getCmd('font') : 'geom',
            'font_outlook' => isset(Greetings::OUTLOOK_FONTS[$post->getCmd('font_outlook', '')]) ? $post->getCmd('font_outlook') : 'aptos',
            'from_name' => $this->str('from_name'), 'from_email' => $this->email('from_email'), 'reply_to' => $this->email('reply_to'),
            'archive_email' => $this->email('archive_email'),
            // Sending method (Joomla, Brevo API or SMTP).
            'mail_transport' => isset(Brevo::TRANSPORTS[$post->getCmd('mail_transport', '')]) ? $post->getCmd('mail_transport') : 'joomla',
            'brevo_tags' => mb_substr(trim(preg_replace('/[^\p{L}\p{N} _.,;-]+/u', '', (string) $post->getString('brevo_tags', ''))), 0, 255),
            'brevo_sandbox' => $post->getInt('brevo_sandbox', 0) ? 1 : 0,
            'brevo_sync_unsubscribes' => $post->getInt('brevo_sync_unsubscribes', 0) ? 1 : 0,
            'brevo_deactivate_bounces' => $post->getInt('brevo_deactivate_bounces', 0) ? 1 : 0,
            'smtp_host' => preg_replace('/[^a-z0-9.\-]+/i', '', $this->str('smtp_host', 190)),
            'smtp_port' => max(1, min(65535, $post->getInt('smtp_port', 587))),
            'smtp_secure' => in_array($post->getCmd('smtp_secure', ''), ['tls', 'ssl', 'none'], true) ? $post->getCmd('smtp_secure') : 'tls',
            'smtp_user' => $this->str('smtp_user', 190),
            'greeting' => rtrim($this->str('greeting'), ' ,'),
            'timezone' => in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : '',
            'send_time' => preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) $post->getString('send_time', '')), $tm) ? sprintf('%02d:%02d', (int) $tm[1], (int) $tm[2]) : '',
            'batch_size' => max(1, min(200, $post->getInt('batch_size', 20))),
            'bank_accounts' => $banks ? json_encode($banks, JSON_UNESCAPED_UNICODE) : '',
            'nameday_enabled' => $post->getInt('nameday_enabled', 0) ? 1 : 0,
            'nameday_subject' => $this->str('nameday_subject', 255),
            'nameday_body' => $this->text('nameday_body'),
            'banner_gradient' => $post->getInt('banner_gradient', 0) ? 1 : 0,
            'banner_bg1' => $this->hex('banner_bg1'), 'banner_bg2' => $this->hex('banner_bg2'),
            'banner_bg3' => $post->getInt('banner_use3', 0) ? $this->hex('banner_bg3') : '-',
            'banner_text' => $this->hex('banner_text'),
            'nameday_image' => $this->saveImage('nameday_upload') ?? mb_substr(trim((string) $post->getString('nameday_image', '')), 0, 500),
        ] + Greetings::englishValues(['greeting', 'nameday_subject', 'nameday_body']);
        // E-mail logo: an uploaded PNG/JPG/GIF, else the path typed (or cleared).
        // Secrets: an empty field keeps the saved value (it is never shown again); the checkbox clears it.
        foreach (['brevo_api_key', 'smtp_pass'] as $secret) {
            $typed = trim((string) $post->get($secret, '', 'raw'));
            if ($post->getInt($secret . '_clear', 0)) {
                $values[$secret] = '';
            } elseif ($typed !== '') {
                $values[$secret] = mb_substr(preg_replace('/[\r\n]+/', '', $typed), 0, 500);
            }
        }
        $logo = $this->saveImage('email_logo_upload', 'logo', 1);
        $values['email_logo'] = $logo ?? mb_substr(trim((string) $post->getString('email_logo', '')), 0, 500);
        Markup::saveParams($values);
        $this->msg('Οι ρυθμίσεις αποθηκεύτηκαν.');

        $after = $post->getCmd('after', '');
        if (in_array($after, ['transport_check', 'transport_test', 'brevo_webhook'], true)) {
            $this->transportAction($after);
            $this->go('view=settings#gr-transport');
            return;
        }
        if ($after === 'nameday_test') {
            $me = $this->me();
            [$subject, $body] = Greetings::buildNameday($me);
            $ok = $me->email !== '' && Greetings::sendTest($me->email, $subject, $body);
            if ($ok) {
                // The English version too (contacts with "Επικοινωνία στα αγγλικά").
                [$subject, $body] = Greetings::buildNameday((object) (['lang' => 'en'] + (array) $me));
                Greetings::sendTest($me->email, $subject, $body);
            }
            $this->msg($ok ? 'Δοκιμαστικό ευχών εστάλη στο ' . $me->email . ' (ελληνικά και αγγλικά).' : 'Η δοκιμαστική αποστολή απέτυχε — δείτε το Ιστορικό.', $ok ? 'message' : 'error');
        }
        if ($after === 'nameday_preview' || $after === 'nameday_test') {
            $this->go('view=settings&preview=nameday#gr-nameday');
            return;
        }
        $this->go('view=settings');
    }

    /** Buttons of «Τρόπος αποστολής»: connection check, test e-mail, Brevo webhook. */
    private function transportAction(string $after): void
    {
        $transport = Brevo::transport();
        if ($after === 'brevo_webhook') {
            [$ok, $text] = Brevo::createWebhook();
            $this->msg($text, $ok ? 'message' : 'error');
            return;
        }
        if ($after === 'transport_check') {
            if ($transport === 'brevo_api') {
                [$ok, $lines] = Brevo::check();
                $this->msg(implode('<br>', array_map([\Dazzlink\Component\Greetings\Administrator\Helper\Ui::class, 'e'], $lines)), $ok ? 'message' : 'warning');
            } elseif ($transport === 'smtp') {
                $err = Greetings::smtpCheck();
                $this->msg($err === '' ? 'Η σύνδεση με τον SMTP server ' . Greetings::setting('smtp_host') . ' πέτυχε.' : 'Η σύνδεση SMTP απέτυχε: ' . $err, $err === '' ? 'message' : 'error');
            } else {
                $this->msg('Χρησιμοποιούνται οι ρυθμίσεις email της Γενικής Διαμόρφωσης του Joomla· στείλτε ένα δοκιμαστικό για έλεγχο.', 'info');
            }
            return;
        }
        $me = $this->me();
        if ($me->email === '') {
            $this->msg('Ο λογαριασμός σας δεν έχει email.', 'error');
            return;
        }
        $label = Brevo::TRANSPORTS[$transport];
        $body = Greetings::wrap('<p>Δοκιμαστικό μήνυμα από τις «Ευχές &amp; Αποστολές».</p><p>Τρόπος αποστολής: <b>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</b>'
            . ((int) Greetings::setting('brevo_sandbox') === 1 && $transport !== 'joomla' ? '<br>Δοκιμαστική λειτουργία Brevo: το μήνυμα ελέγχεται αλλά δεν παραδίδεται.' : '') . '</p>');
        $ok = Greetings::sendTest($me->email, 'Δοκιμή αποστολής – ' . $label, $body);
        $this->msg($ok ? 'Το δοκιμαστικό εστάλη στο ' . $me->email . ' μέσω «' . $label . '».' : 'Η δοκιμαστική αποστολή απέτυχε — δείτε το σφάλμα στο Ιστορικό.', $ok ? 'message' : 'error');
    }
}
