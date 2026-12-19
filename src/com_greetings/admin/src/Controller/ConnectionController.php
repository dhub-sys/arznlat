<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** «Δοκιμαστικό email» of the dashboard: checks the sender and Joomla's mail server. */
class ConnectionController extends AbstractTaskController
{
    public function test(): void
    {
        $this->guard('core.admin');
        // From the settings page (its form has the "after" field) back there, else to the overview.
        $back = $this->input->post->get('after', null) !== null ? 'view=settings#sp-greeting-sender' : 'view=dashboard#sp-mail';
        $me = $this->me();
        if ($me->email === '') {
            $this->msg('Ο λογαριασμός σας δεν έχει email.', 'error');
            $this->go($back);
            return;
        }
        [$fromName, $fromEmail] = Greetings::senderOf();
        $body = Greetings::wrap('<p>Δοκιμαστικό μήνυμα από τις «Ευχές &amp; Αποστολές».</p><p>Αν το βλέπετε στα εισερχόμενα (όχι στα spam), η αποστολή email λειτουργεί σωστά.</p>'
            . '<p>Αποστολέας: <b>' . Ui::e($fromName . ' <' . $fromEmail . '>') . '</b></p>');
        $ok = Greetings::sendTest($me->email, 'Δοκιμή αποστολής – Ευχές & Αποστολές', $body);
        if ($ok) {
            \Dazzlink\Component\Greetings\Administrator\Helper\Markup::saveParam('test_sent_at', Greetings::now());
        }
        $this->msg($ok ? 'Το δοκιμαστικό εστάλη στο ' . Ui::e($me->email) . '. Ελέγξτε ότι ήρθε στα εισερχόμενα και όχι στα spam.' : 'Η δοκιμαστική αποστολή απέτυχε — δείτε το σφάλμα στο Ιστορικό και τις ρυθμίσεις email του Joomla (Καθολική ρύθμιση → Διακομιστής).', $ok ? 'message' : 'error');
        $this->go($back);
    }
}
