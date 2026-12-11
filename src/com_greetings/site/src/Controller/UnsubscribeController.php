<?php
namespace Dazzlink\Component\Greetings\Site\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Joomla\CMS\Factory;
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
        $contact = Greetings::contact($this->input->getInt('c', 0));
        $token = (string) $this->input->getAlnum('t', '');
        $app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $app->setHeader('Cache-Control', 'no-store', true);

        if (!Greetings::verifyUnsubscribe($contact, $token)) {
            $this->page('Μη έγκυρος σύνδεσμος', '<p>Ο σύνδεσμος δεν είναι έγκυρος.</p>', 403);
            return;
        }
        $en = (string) ($contact->lang ?? 'el') === 'en';
        $site = htmlspecialchars(Greetings::brandName(), ENT_QUOTES, 'UTF-8');
        if (strtoupper($this->input->getMethod()) === 'POST') {
            if (!$contact->unsubscribed_at) {
                $db = Factory::getContainer()->get('DatabaseDriver');
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))
                    ->set('unsubscribed_at=' . $db->quote(Greetings::now()))->where('id=' . (int) $contact->id))->execute();
                // Messages still waiting in the queue are not sent any more.
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
                    ->set(["status='cancelled'", 'last_error=' . $db->quote('Η επαφή διαγράφηκε από τις ενημερώσεις.')])
                    ->where('contact_id=' . (int) $contact->id)->where("status='queued'")->where("kind IN ('campaign','greeting')"))->execute();
            }
            $en
                ? $this->page('You have been unsubscribed', '<p>You will no longer receive greetings and updates from ' . $site . '.</p>', 200, 'en')
                : $this->page('Η διαγραφή ολοκληρώθηκε', '<p>Δεν θα λαμβάνετε πλέον ευχές και ενημερωτικά μηνύματα από ' . $site . '.</p>');
            return;
        }
        if ($contact->unsubscribed_at) {
            $en
                ? $this->page('Already unsubscribed', '<p>You do not receive greetings and updates from ' . $site . '.</p>', 200, 'en')
                : $this->page('Έχετε ήδη διαγραφεί', '<p>Δεν λαμβάνετε ευχές και ενημερωτικά μηνύματα από ' . $site . '.</p>');
            return;
        }
        $action = htmlspecialchars(Greetings::unsubscribeUrl($contact), ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars((string) $contact->email, ENT_QUOTES, 'UTF-8');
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
