<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Markup;

/** Ρυθμίσεις ευχών & αποστολής: sender, rate, name day wishes, banner colours, salutation, business & appearance. */
class SettingsController extends AbstractTaskController
{
    public function save(): void
    {
        $this->guard('core.admin');
        $post = $this->input->post;
        $values = [
            'brand_name' => $this->str('brand_name'), 'brand_address' => $this->str('brand_address', 255), 'brand_phone' => $this->str('brand_phone', 80),
            'brand_email' => $this->email('brand_email'), 'brand_website' => $this->str('brand_website', 255),
            'accent_color' => $this->hex('accent_color'), 'secondary_color' => $this->hex('secondary_color'),
            'footer' => mb_substr(trim((string) $post->getString('footer', '')), 0, 2000),
            'font' => isset(Greetings::FONTS[$post->getCmd('font', '')]) ? $post->getCmd('font') : 'geom',
            'font_outlook' => isset(Greetings::OUTLOOK_FONTS[$post->getCmd('font_outlook', '')]) ? $post->getCmd('font_outlook') : 'aptos',
            'greeting' => rtrim($this->str('greeting'), ' ,'),
            'nameday_enabled' => $post->getInt('nameday_enabled', 0) ? 1 : 0,
            'nameday_subject' => $this->str('nameday_subject', 255),
            'nameday_body' => $this->text('nameday_body'),
            'banner_gradient' => $post->getInt('banner_gradient', 0) ? 1 : 0,
            'banner_bg1' => $this->hex('banner_bg1'), 'banner_bg2' => $this->hex('banner_bg2'),
            'banner_bg3' => $post->getInt('banner_use3', 0) ? $this->hex('banner_bg3') : '-',
            'banner_text' => $this->hex('banner_text'),
            'nameday_image' => $this->saveImage('nameday_upload') ?? mb_substr(trim((string) $post->getString('nameday_image', '')), 0, 500),
            // Sender, rate and time of sending (also in the component Options).
            'from_name' => $this->str('from_name'), 'from_email' => $this->email('from_email'), 'reply_to' => $this->email('reply_to'),
            'bulk_rate_count' => max(0, min(1000, $post->getInt('bulk_rate_count', 0))),
            'bulk_rate_minutes' => max(1, min(1440, $post->getInt('bulk_rate_minutes', 60))),
        ] + Greetings::englishValues(['greeting', 'nameday_subject', 'nameday_body']);
        // Tests and notices: lists of addresses (the invalid ones are left out).
        $values['test_email'] = implode(', ', Greetings::emails((string) $post->getString('test_email', '')));
        $values['unsub_notify'] = implode(', ', Greetings::emails((string) $post->getString('unsub_notify', '')));
        foreach (['test_email' => 'Δοκιμαστικά προς', 'unsub_notify' => 'Ειδοποίηση για διαγραφές'] as $k => $label) {
            if ($bad = Greetings::badEmails((string) $post->getString($k, ''))) {
                $this->msg($label . ': αγνοήθηκαν τα μη έγκυρα «' . implode(', ', $bad) . '».', 'warning');
            }
        }
        $values['email_header'] = in_array($post->getCmd('email_header', 'show'), ['show', 'line', 'none'], true) ? $post->getCmd('email_header', 'show') : 'show';
        $values['default_lang'] = $post->getCmd('default_lang', 'el') === 'en' ? 'en' : 'el';
        // Hours of the mailings: both empty = all day.
        foreach (['bulk_hours_from', 'bulk_hours_to'] as $k) {
            $h = trim((string) $post->getString($k, ''));
            $values[$k] = preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $h, $hm) ? sprintf('%02d:%02d', (int) $hm[1], (int) $hm[2]) : '';
        }
        $time = trim((string) $post->getString('send_time', ''));
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $tm)) {
            $values['send_time'] = sprintf('%02d:%02d', (int) $tm[1], (int) $tm[2]);
        }
        // E-mail logo: an uploaded PNG/JPG/GIF, else the path typed (or cleared).
        $logo = $this->saveImage('email_logo_upload', 'logo', 1);
        $values['email_logo'] = $logo ?? mb_substr(trim((string) $post->getString('email_logo', '')), 0, 500);
        Markup::saveParams($values);
        $this->msg('Οι ρυθμίσεις αποθηκεύτηκαν.');
        if ($post->getInt('lang_all', 0)) {
            // Asked: every existing contact in the default language too.
            $db = \Joomla\CMS\Factory::getContainer()->get('DatabaseDriver');
            $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))->set('lang=' . $db->quote($values['default_lang']))
                ->where('lang<>' . $db->quote($values['default_lang'])))->execute();
            $this->msg('Όλες οι επαφές ορίστηκαν σε ' . ($values['default_lang'] === 'en' ? 'English' : 'Ελληνικά') . ' (' . $db->getAffectedRows() . ' άλλαξαν).');
        }

        $after = $post->getCmd('after', '');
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
            $this->go('view=settings&preview=nameday#sp-nameday-template');
            return;
        }
        $this->go('view=settings');
    }
}
