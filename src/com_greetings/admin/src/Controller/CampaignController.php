<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;

/** Campaigns (mass greetings): save, test, schedule, send now, unschedule, delete. */
class CampaignController extends AbstractTaskController
{
    public function save(): void
    {
        $this->saveAs('save');
    }

    public function test(): void
    {
        $this->saveAs('test');
    }

    public function preview(): void
    {
        $this->saveAs('preview');
    }

    public function schedule(): void
    {
        $this->saveAs('schedule');
    }

    public function send(): void
    {
        $this->saveAs('send');
    }

    private function saveAs(string $do): void
    {
        $this->guard();
        $id = $this->input->post->getInt('id', 0);
        $existing = $id ? Greetings::campaign($id) : null;
        if ($existing && $existing->status !== 'draft') {
            $this->msg($existing->status === 'scheduled' ? 'Η αποστολή είναι προγραμματισμένη· ακυρώστε πρώτα τον προγραμματισμό για να την αλλάξετε.' : 'Η αποστολή έχει ήδη ξεκινήσει.', 'error');
            $this->go('view=campaign&id=' . $id);
            return;
        }
        $mode = $this->input->post->getCmd('aud_mode', 'all');
        $aud = ['mode' => in_array($mode, ['all', 'groups', 'contacts'], true) ? $mode : 'all'];
        if ($aud['mode'] === 'groups') $aud['groups'] = Greetings::parseGroups((array) $this->input->post->get('aud_groups', [], 'array'));
        if ($aud['mode'] === 'contacts') $aud['contacts'] = array_values(array_filter(array_map('intval', (array) $this->input->post->get('aud_contacts', [], 'array'))));
        $lang = $this->input->post->getCmd('aud_lang', '');
        if (in_array($lang, ['el', 'en'], true)) $aud['lang'] = $lang;
        // Date and time of a scheduled sending (time zone of the settings, stored in UTC).
        $sendAt = null;
        $date = trim((string) $this->input->post->getString('send_date', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $time = preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) $this->input->post->getString('send_time', '')), $tm) ? sprintf('%02d:%02d', (int) $tm[1], (int) $tm[2]) : '09:30';
            try {
                $sendAt = (new \DateTimeImmutable($date . ' ' . $time . ':00', Greetings::tz()))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            } catch (\Throwable $e) {
                $sendAt = null;
            }
        }
        $card = $this->saveImage('card_upload');
        if ($card === null) {
            $card = mb_substr(trim((string) $this->input->post->getString('card_image', '')), 0, 500);
        }
        $id = $this->store(Greetings::T_CAMPAIGNS, [
            'subject' => $this->str('subject', 255), 'body' => $this->text('body'), 'audience' => json_encode($aud, JSON_UNESCAPED_UNICODE),
            'subject_en' => $this->str('subject_en', 255), 'body_en' => $this->text('body_en'),
            'card_image' => $card, 'send_at' => $sendAt,
        ] + ($id ? [] : ['status' => 'draft']), $id);
        $campaign = Greetings::campaign($id);
        if ($do === 'test') {
            $me = $this->me();
            if ($me->email === '') {
                $this->msg('Ο λογαριασμός σας δεν έχει email.', 'error');
                $this->go('view=campaign&id=' . $id);
                return;
            }
            // One test for each language the mailing is written in (the default language first).
            $langs = array_values(array_filter(Greetings::defaultLang() === 'en' ? ['en', 'el'] : ['el', 'en'], static fn($l) => Greetings::campaignHas($campaign, $l)));
            $ok = true;
            foreach ($langs ?: [Greetings::defaultLang()] as $l) {
                [$subject, $body] = Greetings::buildCampaign($campaign, (object) (['lang' => $l] + (array) $me));
                $ok = Greetings::sendTest($me->email, $subject, $body) && $ok;
            }
            $this->msg($ok ? 'Δοκιμαστικό εστάλη στο ' . $me->email . '.' : 'Η δοκιμαστική αποστολή απέτυχε — δείτε το Ιστορικό.', $ok ? 'message' : 'error');
        } elseif ($do === 'send' || $do === 'schedule') {
            if (!Greetings::campaignHas($campaign, 'el') && !Greetings::campaignHas($campaign, 'en')) {
                $this->msg('Συμπληρώστε θέμα και κείμενο.', 'error');
                $this->go('view=campaign&id=' . $id);
                return;
            }
            if (($left = Greetings::unfilled($campaign->subject . ' ' . $campaign->body . ' ' . $campaign->subject_en . ' ' . $campaign->body_en)) !== '') {
                $this->msg('Συμπληρώστε στο κείμενο το «' . $left . '» πριν από την αποστολή.', 'error');
                $this->go('view=campaign&id=' . $id);
                return;
            }
            if (!Greetings::audience($aud)) {
                $this->msg('Δεν υπάρχουν παραλήπτες με αυτές τις επιλογές.', 'error');
                $this->go('view=campaign&id=' . $id);
                return;
            }
            if ($do === 'schedule') {
                if (!$sendAt || $sendAt <= Greetings::now()) {
                    $this->msg('Ορίστε ημερομηνία και ώρα αποστολής στο μέλλον.', 'error');
                    $this->go('view=campaign&id=' . $id);
                    return;
                }
                $db = $this->db();
                $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CAMPAIGNS))->set("status='scheduled'")->where('id=' . $id)->where("status='draft'"))->execute();
                $this->msg('Η αποστολή προγραμματίστηκε για ' . Greetings::datetimeGr($sendAt) . '.');
            } else {
                $n = Greetings::queueCampaign($id);
                if ($n >= 0) {
                    // The first batch goes out now; the rest with the scheduled task.
                    [$sent] = Greetings::processQueue();
                    $this->msg(Greetings::bulkHoursOpen()
                        ? $n . ' μηνύματα μπήκαν σε ουρά· ' . $sent . ' εστάλησαν ήδη, τα υπόλοιπα αποστέλλονται σταδιακά από τη χρονοπρογραμματισμένη εργασία.'
                        : $n . ' μηνύματα μπήκαν σε ουρά. Τώρα είναι εκτός ωραρίου αποστολής (' . Greetings::bulkHoursLabel() . '): η αποστολή θα ξεκινήσει αυτόματα στην ώρα έναρξης.');
                }
            }
        } elseif ($do === 'preview') {
            $this->msg('Η αποστολή αποθηκεύτηκε. Δείτε παρακάτω πώς θα τη λάβει κάθε παραλήπτης.');
            $this->go('view=campaign&id=' . $id . '#sp-campaign-preview');
            return;
        } else {
            if ($sendAt) {
                $this->msg('Η αποστολή αποθηκεύτηκε ως πρόχειρη και δεν θα σταλεί στις ' . Greetings::datetimeGr($sendAt) . ' αν δεν την προγραμματίσετε: πατήστε «Προγραμματισμός αποστολής».', 'warning');
            } else {
                $this->msg('Η αποστολή αποθηκεύτηκε ως πρόχειρη.');
            }
        }
        $this->go('view=campaign&id=' . $id);
    }

    /** A scheduled campaign back to draft (it can be edited again). */
    public function unschedule(): void
    {
        $this->guard();
        $id = $this->input->post->getInt('id', 0);
        $db = $this->db();
        $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CAMPAIGNS))->set("status='draft'")->where('id=' . $id)->where("status='scheduled'"))->execute();
        $ok = $db->getAffectedRows() > 0;
        $this->msg($ok ? 'Ο προγραμματισμός ακυρώθηκε· η αποστολή είναι ξανά πρόχειρη.' : 'Η αποστολή έχει ήδη ξεκινήσει.', $ok ? 'message' : 'error');
        $this->go('view=campaign&id=' . $id);
    }

    /** A copy of any campaign as a new draft. */
    public function copy(): void
    {
        $this->guard();
        $k = Greetings::campaign($this->input->post->getInt('id', 0));
        if (!$k) {
            $this->go('view=campaigns');
            return;
        }
        $id = $this->store(Greetings::T_CAMPAIGNS, ['subject' => (string) $k->subject, 'body' => (string) $k->body, 'subject_en' => (string) $k->subject_en,
            'body_en' => (string) $k->body_en, 'card_image' => (string) $k->card_image, 'audience' => (string) $k->audience, 'status' => 'draft', 'send_at' => null], 0);
        $this->msg('Δημιουργήθηκε αντίγραφο ως πρόχειρη αποστολή.');
        $this->go('view=campaign&id=' . $id);
    }

    public function delete(): void
    {
        $this->guard('core.delete');
        $db = $this->db();
        $db->setQuery(Greetings::query($db)->delete($db->quoteName(Greetings::T_CAMPAIGNS))
            ->where('id=' . $this->input->post->getInt('id', 0))->where("status IN ('draft','scheduled')"))->execute();
        $this->msg($db->getAffectedRows() > 0 ? 'Η αποστολή διαγράφηκε.' : 'Μόνο πρόχειρες ή προγραμματισμένες αποστολές διαγράφονται.', $db->getAffectedRows() > 0 ? 'message' : 'error');
        $this->go('view=campaigns');
    }
}
