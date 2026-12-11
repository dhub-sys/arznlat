<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/**
 * Buttons of the «Σύνδεση email» card of the dashboard. The connection itself is set in the
 * component Options (Brevo API key, SMTP, sender).
 */
class ConnectionController extends AbstractTaskController
{
    public function check(): void
    {
        $this->guard('core.admin');
        $transport = Brevo::transport();
        if ($transport === 'brevo_api') {
            [$ok, $lines] = Brevo::check();
            $this->msg(implode('<br>', array_map([Ui::class, 'e'], $lines)), $ok ? 'message' : 'warning');
        } elseif ($transport === 'smtp') {
            $err = Greetings::smtpCheck();
            $this->msg($err === '' ? 'Η σύνδεση με τον SMTP server ' . Ui::e(Greetings::setting('smtp_host')) . ' πέτυχε.' : 'Η σύνδεση SMTP απέτυχε: ' . Ui::e($err), $err === '' ? 'message' : 'error');
        } else {
            $this->msg('Χρησιμοποιούνται οι ρυθμίσεις email της Γενικής Διαμόρφωσης του Joomla. Για σύνδεση με Brevo: Επιλογές → Σύνδεση email (Brevo).', 'info');
        }
        $this->go('view=dashboard#gr-connection');
    }

    public function test(): void
    {
        $this->guard('core.admin');
        $me = $this->me();
        if ($me->email === '') {
            $this->msg('Ο λογαριασμός σας δεν έχει email.', 'error');
            $this->go('view=dashboard#gr-connection');
            return;
        }
        $transport = Brevo::transport();
        $label = Brevo::TRANSPORTS[$transport];
        $body = Greetings::wrap('<p>Δοκιμαστικό μήνυμα από τις «Ευχές &amp; Αποστολές».</p><p>Τρόπος αποστολής: <b>' . Ui::e($label) . '</b>'
            . ((int) Greetings::setting('brevo_sandbox') === 1 && $transport !== 'joomla' ? '<br>Δοκιμαστική λειτουργία Brevo: το μήνυμα ελέγχεται αλλά δεν παραδίδεται.' : '') . '</p>');
        $ok = Greetings::sendTest($me->email, 'Δοκιμή αποστολής – ' . $label, $body);
        $this->msg($ok ? 'Το δοκιμαστικό εστάλη στο ' . Ui::e($me->email) . ' μέσω «' . Ui::e($label) . '».' : 'Η δοκιμαστική αποστολή απέτυχε — δείτε το σφάλμα στο Ιστορικό.', $ok ? 'message' : 'error');
        $this->go('view=dashboard#gr-connection');
    }

    public function webhook(): void
    {
        $this->guard('core.admin');
        [$ok, $text] = Brevo::createWebhook();
        $this->msg(Ui::e($text), $ok ? 'message' : 'error');
        $this->go('view=dashboard#gr-connection');
    }
}
