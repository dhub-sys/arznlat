<?php
namespace Dazzlink\Component\Greetings\Administrator\Field;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Router\Route;

/** Options: current sending method, result of the last connection check and where to run the checks. */
class GreetingsconnectionField extends FormField
{
    protected $type = 'Greetingsconnection';

    protected function getInput()
    {
        try {
            $label = Brevo::TRANSPORTS[Brevo::transport()];
            $checked = json_decode((string) Greetings::params()->get('brevo_checked', ''), true);
        } catch (\Throwable $e) {
            return '';
        }
        $e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $html = '<div class="form-control-plaintext"><b>' . $e($label) . '</b>';
        if (is_array($checked) && !empty($checked['lines'])) {
            $html .= '<div class="alert alert-' . (!empty($checked['ok']) ? 'success' : 'warning') . ' small mt-2 mb-2">Τελευταίος έλεγχος ('
                . $e(Greetings::datetimeGr((string) $checked['at'])) . '):<br>' . implode('<br>', array_map($e, (array) $checked['lines'])) . '</div>';
        }
        $html .= '<div class="form-text">Αλλάξτε τις ρυθμίσεις παρακάτω και πατήστε «Αποθήκευση». Μετά, στον <a href="'
            . $e(Route::_('index.php?option=' . Greetings::OPTION . '&view=dashboard#gr-connection')) . '">Πίνακα ελέγχου</a> του component: «Έλεγχος σύνδεσης», «Δοκιμαστικό» και «Δημιουργία webhook στο Brevo».</div></div>';
        return $html;
    }
}
