<?php
namespace Dazzlink\Component\Greetings\Administrator\Field;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Joomla\CMS\Form\FormField;

/** Options: the webhook URL of this site for Brevo (read only, nothing is saved). */
class GreetingswebhookField extends FormField
{
    protected $type = 'Greetingswebhook';

    protected function getInput()
    {
        try {
            $url = Brevo::webhookUrl();
        } catch (\Throwable $e) {
            return '';
        }
        return '<input type="text" class="form-control font-monospace" readonly value="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" id="' . $this->id . '" onclick="this.select()">'
            . '<div class="form-text">Δημιουργείται αυτόματα με το κουμπί «Δημιουργία webhook στο Brevo» στον Πίνακα ελέγχου του component (χρειάζεται κλειδί API, και με SMTP), '
            . 'ή χειροκίνητα: Brevo → Settings → Webhooks → Transactional. Φέρνει πίσω παραδόσεις, ανοίγματα, bounces, spam και διαγραφές. Το site πρέπει να είναι προσβάσιμο από το internet.</div>';
    }
}
