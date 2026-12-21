<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;

/** The e-mail queue and log: retry, resend to another address, cancel, run now. */
class MessageController extends AbstractTaskController
{
    public function retry(): void
    {
        $this->guard();
        $id = $this->input->post->getInt('id', 0);
        $db = $this->db();
        $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
            ->set(["status='queued'", 'attempts=0', 'last_error=NULL', 'scheduled=' . $db->quote(Greetings::now())])
            ->where('id=' . $id)->where("status IN ('failed','cancelled')"))->execute();
        $ok = Greetings::sendNow($id);
        $m = Greetings::message($id);
        $this->msg($ok ? 'Το μήνυμα εστάλη.' : 'Δεν εστάλη: ' . ($m ? (string) $m->last_error : ''), $ok ? 'message' : 'error');
        $this->go('view=message&id=' . $id);
    }

    /** A copy of a message to another address (e.g. after a wrong e-mail was corrected), sent now. */
    public function resend(): void
    {
        $this->guard();
        $m = Greetings::message($this->input->post->getInt('id', 0));
        // One or more addresses, separated by comma.
        $raw = (string) $this->input->post->getString('to', '');
        $bad = Greetings::badEmails($raw);
        $to = $bad ? '' : implode(', ', Greetings::emails($raw));
        if (!$m || $m->kind === 'test' || $to === '') {
            $this->msg($to === '' ? ($bad ? 'Μη έγκυρο email: ' . implode(', ', $bad) : 'Συμπληρώστε έγκυρο email.') : 'Το μήνυμα δεν βρέθηκε.', 'error');
            $this->go($m ? 'view=message&id=' . (int) $m->id : 'view=messages');
            return;
        }
        $id = Greetings::queue(['contact_id' => (int) $m->contact_id, 'campaign_id' => (int) $m->campaign_id, 'kind' => $m->kind, 'to_email' => $to,
            'subject' => (string) $m->subject, 'body' => (string) $m->body, 'unsub_url' => (string) $m->unsub_url, 'ref' => 'resend:' . (int) $m->id . ':' . bin2hex(random_bytes(4))]);
        $ok = $id && Greetings::sendNow($id);
        $n = $id ? Greetings::message($id) : null;
        $this->msg($ok ? 'Το μήνυμα εστάλη ξανά στο ' . $to . '.' : 'Δεν εστάλη: ' . ($n ? (string) $n->last_error : ''), $ok ? 'message' : 'error');
        $this->go('view=message&id=' . ($id ?: (int) $m->id));
    }

    public function cancel(): void
    {
        $this->guard();
        $db = $this->db();
        $ids = array_values(array_filter(array_map('intval', (array) $this->input->post->get('cid', [], 'array'))));
        if (!$ids && ($id = $this->input->post->getInt('id', 0))) $ids = [$id];
        if ($ids) {
            $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_MESSAGES))
                ->set(["status='cancelled'", 'last_error=' . $db->quote('Ακυρώθηκε από διαχειριστή.')])
                ->where('id IN (' . implode(',', $ids) . ')')->where("status='queued'"))->execute();
        }
        $this->msg($db->getAffectedRows() . ' μηνύματα ακυρώθηκαν.');
        $this->go('view=messages');
    }

    /** "Εκτέλεση τώρα": the same as one run of the scheduled task, ignoring the send time. */
    /**
     * The record of the sending in Excel: every message of the filter (e.g. of a mailing) with the
     * address it went to, the contact, status, date of sending and error.
     */
    public function export(): void
    {
        if (!\Joomla\CMS\Session\Session::checkToken('get')) {
            throw new \RuntimeException($this->app->getLanguage()->_('JINVALID_TOKEN'), 403);
        }
        $this->allow('core.manage');
        $in = $this->input;
        $f = ['kind' => $in->getCmd('kind', ''), 'status' => $in->getCmd('status', ''), 'campaign_id' => $in->getInt('campaign_id', 0),
            'contact_id' => $in->getInt('contact_id', 0), 'search' => trim($in->getString('q', ''))];
        if (!\Dazzlink\Component\Greetings\Administrator\Helper\Xlsx::available()) {
            $this->msg('Ο server δεν υποστηρίζει αρχεία Excel (λείπει η επέκταση PHP zip).', 'error');
            $this->go('view=messages');
            return;
        }
        [$rows] = Greetings::messages($f, 1, 100000);
        $out = [['Email παραλήπτη', 'Επαφή', 'Εταιρεία', 'Τύπος', 'Θέμα', 'Κατάσταση', 'Αποστολή', 'Δημιουργία', 'Προσπάθειες', 'Σφάλμα']];
        foreach (array_reverse($rows) as $m) {
            $out[] = [(string) $m->to_email, (string) $m->contact_name, (string) $m->contact_company, Greetings::KINDS[$m->kind] ?? $m->kind, (string) $m->subject,
                Greetings::MESSAGE_STATUSES[$m->status] ?? $m->status, $m->sent ? Greetings::datetimeGr($m->sent) : '', Greetings::datetimeGr($m->created),
                (int) $m->attempts, $m->status === 'sent' ? '' : (string) $m->last_error];
        }
        $campaign = $f['campaign_id'] ? Greetings::campaign($f['campaign_id']) : null;
        $data = \Dazzlink\Component\Greetings\Administrator\Helper\Xlsx::build([
            ['name' => 'Αποστολές', 'rows' => $out, 'widths' => [34, 28, 24, 18, 40, 14, 18, 18, 12, 50]],
        ]);
        $name = ($campaign ? 'apostoli-' . (int) $campaign->id : 'istoriko') . '-' . Greetings::today() . '.xlsx';
        $app = $this->app;
        $app->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"', true);
        $app->setHeader('Content-Length', (string) strlen($data), true);
        $app->setHeader('Cache-Control', 'no-store', true);
        $app->sendHeaders();
        echo $data;
        $app->close();
    }

    public function run(): void
    {
        $this->guard();
        $r = Greetings::run(true);
        $this->msg(sprintf('Νέα μηνύματα: %d · Εστάλησαν: %d · Απέτυχαν: %d', $r['queued'], $r['sent'], $r['failed']), $r['failed'] ? 'warning' : 'message');
        $back = (string) $this->input->post->getString('back', '');
        $this->go(preg_match('/^[a-z0-9_=&]+$/i', $back) ? $back : 'view=dashboard');
    }
}
