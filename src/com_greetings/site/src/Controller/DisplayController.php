<?php
namespace Dazzlink\Component\Greetings\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

/** The component has no public pages: only the unsubscribe link (task=unsubscribe.run). */
class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        throw new \RuntimeException('Not found', 404);
    }
}
