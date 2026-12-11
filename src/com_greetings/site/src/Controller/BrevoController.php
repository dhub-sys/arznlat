<?php
namespace Dazzlink\Component\Greetings\Site\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Webhook of Brevo: ?option=com_greetings&task=brevo.webhook&key=<HMAC of the site secret>.
 * Brevo POSTs one JSON event (or a list, for batched webhooks) per delivery, open, bounce,
 * complaint or unsubscribe. Only events of messages sent by this component change anything.
 */
class BrevoController extends BaseController
{
    public function webhook(): void
    {
        $app = Factory::getApplication();
        $key = (string) $this->input->getAlnum('key', '');
        $code = 200;
        $out = ['ok' => true];
        if (!hash_equals(Brevo::webhookKey(), $key)) {
            $code = 403;
            $out = ['ok' => false, 'error' => 'forbidden'];
        } elseif (strtoupper($this->input->getMethod()) !== 'POST') {
            // Brevo (and a person opening the URL) may check that it answers.
            $out['info'] = 'Ευχές & Αποστολές – Brevo webhook';
        } else {
            $data = json_decode((string) file_get_contents('php://input'), true);
            $events = is_array($data) ? (array_is_list($data) ? $data : [$data]) : [];
            $done = [];
            foreach (array_slice($events, 0, 500) as $ev) {
                if (is_array($ev)) {
                    try {
                        $done[] = Brevo::handle($ev);
                    } catch (\Throwable $e) {
                        $done[] = 'error';
                    }
                }
            }
            $out['handled'] = $done;
        }
        $app->setHeader('Status', (string) $code, true);
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store', true);
        $app->sendHeaders();
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        $app->close();
    }
}
