<?php
namespace Dazzlink\Component\Greetings\Administrator\View\Main;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/** All screens of Ευχές & Αποστολές (the layout is the screen). */
class HtmlView extends BaseHtmlView
{
    public const SCREENS = ['dashboard', 'contacts', 'contact', 'campaigns', 'campaign', 'namedays', 'messages', 'message', 'settings'];

    public const TITLES = [
        'dashboard' => 'Επισκόπηση', 'contacts' => 'Επαφές', 'contact' => 'Επαφή', 'campaigns' => 'Μαζικές αποστολές', 'campaign' => 'Μαζική αποστολή',
        'namedays' => 'Ονομαστικές εορτές', 'messages' => 'Ιστορικό μηνυμάτων', 'message' => 'Μήνυμα', 'settings' => 'Ρυθμίσεις ευχών & αποστολής',
    ];

    public array $rows = [];
    public array $filters = [];
    public array $counts = [];
    public array $contactCounts = [];
    public ?object $selected = null;
    public ?object $preset = null;
    public array $preview = [];
    public array $previewEn = [];
    /** Recipients of the campaign shown in «Προεπισκόπηση ως». */
    public array $recipients = [];
    public array $namedays = [];
    public array $contacts = [];
    public array $groups = [];
    public array $messages = [];
    public array $scheduler = [];
    public int $total = 0;
    /** Messages of the mailing that match the filter of its page, and all of them by status. */
    public int $messagesTotal = 0;
    public array $campaignCounts = [];
    public int $page = 1;
    public bool $canAdmin = false;
    public bool $dashboardAvailable = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $in = $app->getInput();
        $screen = $this->getLayout();
        if (!in_array($screen, self::SCREENS, true)) {
            $screen = 'dashboard';
            $this->setLayout($screen);
        }
        $id = $in->getInt('id', 0);
        $this->canAdmin = $app->getIdentity()->authorise('core.admin', Greetings::OPTION);
        $this->counts = Greetings::messageCounts();
        Greetings::rememberSiteRoot();

        switch ($screen) {
            case 'dashboard':
                $this->contactCounts = Greetings::contactCounts();
                $this->namedays = Greetings::upcomingNamedays(30);
                $this->rows = array_slice(Greetings::campaigns(), 0, 6);
                $this->scheduler = Greetings::schedulerInfo();
                break;

            case 'contacts':
                $this->filters = ['search' => trim($in->getString('q', '')), 'status' => $in->getCmd('status', ''), 'group' => trim($in->getString('group', '')),
                    'lang' => $in->getCmd('lang', ''), 'unsubscribed' => $in->getCmd('unsubscribed', '')];
                $this->rows = Greetings::contacts($this->filters);
                $this->groups = Greetings::allGroups();
                $this->dashboardAvailable = $this->canAdmin && $this->hasDashboard();
                break;

            case 'contact':
                $this->selected = $id ? Greetings::contact($id) : null;
                $this->groups = Greetings::allGroups();
                if ($this->selected) {
                    [$this->messages] = Greetings::messages(['contact_id' => $id], 1, 20);
                }
                break;

            case 'campaigns':
                $this->rows = Greetings::campaigns();
                break;

            case 'campaign':
                $this->contacts = Greetings::contacts(['status' => 'active']);
                $this->groups = Greetings::allGroups();
                $this->selected = $id ? Greetings::campaign($id) : null;
                $presets = Greetings::campaignPresets();
                $preset = $in->getCmd('preset', '');
                if (!$this->selected && isset($presets[$preset])) {
                    [, $subject, $body, $date, $subjectEn, $bodyEn] = $presets[$preset];
                    $this->preset = (object) ['key' => $preset, 'subject' => $subject, 'body' => $body, 'subject_en' => $subjectEn, 'body_en' => $bodyEn, 'send_date' => $date, 'send_time' => $date !== '' ? '09:30' : ''];
                }
                if ($this->selected) {
                    $me = $this->me();
                    // Preview as a recipient (?pc=contact id; 0 = me), by default the first one, so the
                    // salutation, name and language show real data.
                    $aud = json_decode((string) $this->selected->audience, true) ?: ['mode' => 'all'];
                    $audIds = Greetings::audience($aud);
                    $this->recipients = [];
                    foreach (array_slice($audIds, 0, 300) as $cid) {
                        if ($c = Greetings::contact($cid)) $this->recipients[] = $c;
                    }
                    $pc = $in->get('pc', null) === null ? ($audIds[0] ?? 0) : $in->getInt('pc', 0);
                    $as = $pc ? Greetings::contact($pc) : null;
                    [$subject, $body] = Greetings::buildCampaign($this->selected, $as ?: $me);
                    $this->preview = ['to' => $as ? Greetings::contactLabel($as) . ' <' . $as->email . '>' : $me->email, 'subject' => $subject, 'body' => $body,
                        'pc' => $as ? (int) $as->id : 0, 'lang' => $as ? (($as->lang ?? '') === 'en' ? 'en' : 'el') : Greetings::defaultLang()];
                    $this->total = $this->selected->status === 'queued' ? (int) $this->selected->recipients : Greetings::audienceCount($audIds);
                    if ($this->selected->status === 'queued') {
                        // The record of the sending: to whom each message went, page by page.
                        $this->filters = ['campaign_id' => (int) $this->selected->id, 'status' => $in->getCmd('ms', ''), 'search' => trim($in->getString('mq', ''))];
                        $this->page = max(1, $in->getInt('mp', 1));
                        [$this->messages, $this->messagesTotal] = Greetings::messages($this->filters, $this->page, 50);
                        $this->campaignCounts = Greetings::campaignCounts((int) $this->selected->id);
                    }
                }
                break;

            case 'namedays':
                $this->namedays = Greetings::upcomingNamedays(366);
                break;

            case 'messages':
                $this->filters = ['kind' => $in->getCmd('kind', ''), 'status' => $in->getCmd('status', ''), 'campaign_id' => $in->getInt('campaign_id', 0),
                    'contact_id' => $in->getInt('contact_id', 0), 'search' => trim($in->getString('q', ''))];
                $this->page = max(1, $in->getInt('p', 1));
                [$this->rows, $this->total] = Greetings::messages($this->filters, $this->page, 50);
                break;

            case 'message':
                $this->selected = $id ? Greetings::message($id) : null;
                break;

            case 'settings':
                if (!$this->canAdmin) {
                    $app->enqueueMessage($app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 'error');
                    $app->redirect(Ui::url('view=dashboard', false));
                    return;
                }
                $this->scheduler = Greetings::schedulerInfo();
                // The name day wishes are always previewed, as the next contact who celebrates.
                // A contact of the next name days (or the one asked for), else the administrator.
                $contact = $in->getInt('contact', 0) ? Greetings::contact($in->getInt('contact', 0)) : null;
                if (!$contact) {
                    $next = Greetings::upcomingNamedays(366);
                    $contact = $next ? $next[0]['contact'] : $this->me();
                }
                $preview = (object) (['id' => 0] + (array) $contact);
                [$subject, $body] = Greetings::buildNameday($preview);
                $this->preview = ['to' => Greetings::contactLabel($contact) . ' <' . $contact->email . '>', 'subject' => $subject, 'body' => $body];
                if (($contact->lang ?? 'el') !== 'en') {
                    [$subject, $body] = Greetings::buildNameday((object) (['lang' => 'en'] + (array) $preview));
                    $this->previewEn = ['subject' => $subject, 'body' => $body];
                }
                break;
        }

        if ($id && !$this->selected && in_array($screen, ['contact', 'campaign', 'message'], true)) {
            $app->enqueueMessage('Η εγγραφή δεν βρέθηκε.', 'warning');
            $app->redirect(Ui::url('view=' . ($screen === 'message' ? 'messages' : $screen . 's'), false));
            return;
        }

        $this->addToolbar($screen);
        // The look of the Dashboard (its stylesheets, scoped to .sp-saas-root) and its text editor.
        $wa = $app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_greetings.dashboard', 'com_greetings/dashboard.css', ['version' => 'auto'])
            ->registerAndUseStyle('com_greetings.admin', 'com_greetings/admin.css', ['version' => 'auto'], [], ['com_greetings.dashboard']);
        if (in_array($screen, ['campaign', 'settings'], true)) {
            $wa->registerAndUseScript('com_greetings.editor', 'com_greetings/editor.js', ['version' => 'auto'], ['defer' => true]);
        }
        parent::display($tpl);
    }

    private function me(): object
    {
        $u = Factory::getApplication()->getIdentity();
        return (object) ['id' => 0, 'name' => (string) $u->name, 'company' => '', 'email' => Greetings::testRecipients((string) $u->email), 'salutation' => '', 'status' => 'active', 'lang' => Greetings::defaultLang(), 'unsubscribed_at' => null];
    }

    private function hasDashboard(): bool
    {
        try {
            $db = Factory::getContainer()->get('DatabaseDriver');
            return in_array(strtolower($db->getPrefix() . 'supportplans_clients'), array_map('strtolower', $db->getTableList()), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function addToolbar(string $screen): void
    {
        // The actions of each screen are in the workspace, as in the Dashboard.
        ToolbarHelper::title('Ευχές & Αποστολές: ' . self::TITLES[$screen], 'envelope');
        if ($this->canAdmin) {
            ToolbarHelper::preferences(Greetings::OPTION);
        }
    }
}
