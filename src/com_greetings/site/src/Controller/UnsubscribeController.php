<?php
namespace Dazzlink\Component\Greetings\Site\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Public unsubscribe link of the e-mails: ?option=com_greetings&task=unsubscribe.run&c=<contact>&t=<HMAC>.
 *
 * GET shows a confirmation button; only a POST unsubscribes (the button, or the one-click
 * RFC 8058 request of Gmail/Outlook), so link scanners that open every URL of an e-mail
 * cannot unsubscribe anyone. The token is an HMAC with the site secret: it cannot be guessed
 * and it only works for its own contact.
 */
class UnsubscribeController extends BaseController
{
    public function run(): void
    {
        $app = Factory::getApplication();
        // The link of the tests: the pages a recipient sees, without unsubscribing anybody.
        if ($this->input->getInt('demo', 0)) {
            $app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
            $en = $this->input->getCmd('lang_demo', 'el') === 'en';
            $site = htmlspecialchars(Greetings::brandName(), ENT_QUOTES, 'UTF-8');
            $note = $en ? '<p style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 12px;color:#9a3412;font-size:14px">Test e-mail: this is the page your recipients see. Nobody is unsubscribed.</p>'
                : '<p style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:10px 12px;color:#9a3412;font-size:14px">Δοκιμαστικό email: αυτή τη σελίδα βλέπουν οι παραλήπτες σας. Δεν διαγράφεται κανείς.</p>';
            $action = htmlspecialchars(Uri::getInstance()->toString(), ENT_QUOTES, 'UTF-8');
            if (strtoupper($this->input->getMethod()) === 'POST') {
                $en ? $this->page('You have been unsubscribed', $note . '<p>you@example.com will no longer receive greetings and updates from ' . $site . '.</p>', 200, 'en')
                    : $this->page('Η διαγραφή ολοκληρώθηκε', $note . '<p>Το email του παραλήπτη δεν θα λαμβάνει πλέον ευχές και ενημερωτικά μηνύματα από ' . $site . '.</p>');
                return;
            }
            $en ? $this->page('Unsubscribe', $note . '<p>Stop sending greetings and updates from ' . $site . ' to <strong>you@example.com</strong>?</p><form method="post" action="' . $action . '"><button type="submit">Yes, unsubscribe</button></form>', 200, 'en')
                : $this->page('Διαγραφή από ενημερώσεις', $note . '<p>Να σταματήσει η αποστολή ευχών και ενημερωτικών μηνυμάτων από ' . $site . ' στο <strong>email του παραλήπτη</strong>;</p><form method="post" action="' . $action . '"><button type="submit">Ναι, διαγραφή</button></form>');
            return;
        }
        $contact = Greetings::contact($this->input->getInt('c', 0));
        $token = (string) $this->input->getAlnum('t', '');
        $app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $app->setHeader('Cache-Control', 'no-store', true);
        if (!$contact) {
            $this->page('Μη έγκυρος σύνδεσμος', '<p>Ο σύνδεσμος δεν είναι έγκυρος.</p>', 403);
            return;
        }

        // An extra recipient of the contact: its link takes only its own address off the list.
        $extra = '';
        $key = (string) $this->input->getAlnum('x', '');
        if ($key !== '') {
            foreach (Greetings::greetingExtras($contact) as $addr) {
                if (hash_equals(Greetings::extraKey($addr), strtolower($key)) && Greetings::verifyUnsubscribe($contact, $token, $addr)) {
                    $extra = $addr;
                }
            }
            if ($extra === '') {
                // Already taken off the list (or a wrong link).
                $this->page('Unsubscribed / Η διαγραφή έχει γίνει', '<p>This address does not receive our mailings. · Η διεύθυνση αυτή δεν λαμβάνει τις αποστολές μας.</p>', 200, 'en');
                return;
            }
        } elseif (!Greetings::verifyUnsubscribe($contact, $token)) {
            // Links of extra recipients sent before 2.4.0 (signed with their own address).
            foreach (Greetings::greetingExtras($contact) as $addr) {
                if (Greetings::verifyUnsubscribe((object) ['id' => $contact->id, 'email' => $addr], $token)) {
                    $extra = $addr;
                }
            }
            if ($extra === '') {
                $this->page('Μη έγκυρος σύνδεσμος', '<p>Ο σύνδεσμος δεν είναι έγκυρος.</p>', 403);
                return;
            }
        }

        $en = (string) ($contact->lang ?? 'el') === 'en';
        $site = htmlspecialchars(Greetings::brandName(), ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($extra !== '' ? $extra : (string) $contact->email, ENT_QUOTES, 'UTF-8');
        $db = Factory::getContainer()->get('DatabaseDriver');

        if (strtoupper($this->input->getMethod()) === 'POST') {
            if ($extra !== '') {
                // Off the list of extra recipients; the contact keeps receiving.
                $left = array_values(array_filter(Greetings::emails((string) $contact->greeting_emails), static fn($a) => strcasecmp($a, $extra) !== 0));
                $note = trim((string) $contact->notes);
                $note .= ($note !== '' ? "\n" : '') . 'Το ' . $extra . ' διαγράφηκε από τους επιπλέον παραλήπτες στις ' . Greetings::datetimeGr(Greetings::now()) . ' (σύνδεσμος διαγραφής).';
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))
                    ->set(['greeting_emails=' . $db->quote(implode(', ', $left)), 'notes=' . $db->quote($note), 'modified=' . $db->quote(Greetings::now())])
                    ->where('id=' . (int) $contact->id))->execute();
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
                    ->set(["status='cancelled'", 'last_error=' . $db->quote('Ο παραλήπτης διαγράφηκε από τις αποστολές.')])
                    ->where('contact_id=' . (int) $contact->id)->where("status='queued'")->where("kind='campaign'")->where('to_email=' . $db->quote($extra)))->execute();
                Greetings::notifyUnsubscribe($contact, $extra);
            } elseif (!$contact->unsubscribed_at) {
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))
                    ->set('unsubscribed_at=' . $db->quote(Greetings::now()))->where('id=' . (int) $contact->id))->execute();
                // Messages still waiting in the queue are not sent any more.
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
                    ->set(["status='cancelled'", 'last_error=' . $db->quote('Η επαφή διαγράφηκε από τις ενημερώσεις.')])
                    ->where('contact_id=' . (int) $contact->id)->where("status='queued'")->where("kind IN ('campaign','greeting')"))->execute();
                Greetings::notifyUnsubscribe($contact);
            }
            $en
                ? $this->page('You have been unsubscribed', '<p>' . $email . ' will no longer receive greetings and updates from ' . $site . '.</p>', 200, 'en')
                : $this->page('Η διαγραφή ολοκληρώθηκε', '<p>Το ' . $email . ' δεν θα λαμβάνει πλέον ευχές και ενημερωτικά μηνύματα από ' . $site . '.</p>');
            return;
        }
        if ($extra === '' && $contact->unsubscribed_at) {
            $en
                ? $this->page('Already unsubscribed', '<p>You do not receive greetings and updates from ' . $site . '.</p>', 200, 'en')
                : $this->page('Έχετε ήδη διαγραφεί', '<p>Δεν λαμβάνετε ευχές και ενημερωτικά μηνύματα από ' . $site . '.</p>');
            return;
        }
        $action = htmlspecialchars(Uri::getInstance()->toString(), ENT_QUOTES, 'UTF-8');
        $en
            ? $this->page('Unsubscribe', '<p>Stop sending greetings and updates from ' . $site . ' to <strong>' . $email . '</strong>?</p>'
                . '<form method="post" action="' . $action . '"><button type="submit">Yes, unsubscribe</button></form>', 200, 'en')
            : $this->page('Διαγραφή από ενημερώσεις', '<p>Να σταματήσει η αποστολή ευχών και ενημερωτικών μηνυμάτων από ' . $site . ' στο <strong>' . $email . '</strong>;</p>'
                . '<form method="post" action="' . $action . '"><button type="submit">Ναι, διαγραφή</button></form>');
    }

    /** Minimal standalone page (no site template). */
    private function page(string $title, string $body, int $status = 200, string $lang = 'el'): void
    {
        $app = Factory::getApplication();
        $app->setHeader('Status', (string) $status, true);
        $app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $app->sendHeaders();
        echo '<!DOCTYPE html><html lang="' . $lang . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>body{margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937}main{max-width:520px;margin:12vh auto;background:#fff;border-radius:12px;padding:32px;box-shadow:0 8px 30px rgba(0,0,0,.06)}h1{font-size:22px;margin:0 0 14px}button{background:#1d4ed8;color:#fff;border:0;border-radius:8px;padding:11px 20px;font-size:15px;cursor:pointer}</style></head>'
            . '<body><main><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>' . $body . '</main></body></html>';
        $app->close();
    }
}
