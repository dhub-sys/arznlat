<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView;
use Joomla\CMS\MVC\Controller\BaseController;

/**
 * Every screen of the component is a layout of the one "main" view:
 * ?view=dashboard|contacts|contact|campaigns|campaign|namedays|messages|message|settings.
 */
class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = [])
    {
        $screen = $this->input->getCmd('view', 'dashboard');
        if (!in_array($screen, HtmlView::SCREENS, true)) {
            $screen = 'dashboard';
        }
        $this->input->set('view', 'main');
        $this->input->set('layout', $screen);
        return parent::display(false, []);
    }
}
