<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Markup;
use Dazzlink\Component\Greetings\Administrator\Helper\Xlsx;
use Joomla\CMS\Session\Session;

/** Contacts: save, delete, unsubscribe, Excel/CSV import & export, import from the Dashboard. */
class ContactController extends AbstractTaskController
{
    public function save(): void
    {
        $this->guard();
        $id = $this->input->post->getInt('id', 0);
        $email = $this->email('email');
        $back = 'view=contact' . ($id ? '&id=' . $id : '');
        if ($email === '') {
            $this->msg('Συμπληρώστε έγκυρο email.', 'error');
            $this->go($back);
            return;
        }
        $email = mb_strtolower($email);
        $other = Greetings::contactByEmail($email);
        if ($other && (int) $other->id !== $id) {
            $this->msg('Υπάρχει ήδη επαφή με αυτό το email.', 'error');
            $this->go($back);
            return;
        }
        $status = $this->input->post->getCmd('status', 'active');
        $id = $this->store(Greetings::T_CONTACTS, [
            'name' => $this->str('name'), 'company' => $this->str('company'), 'email' => $email,
            'salutation' => rtrim($this->str('salutation'), ' ,'),
            'nameday' => Greetings::namedayValue($this->input->post->getInt('nd_day', 0), $this->input->post->getInt('nd_month', 0), $this->input->post->getCmd('nd_movable', '')),
            'group_names' => Greetings::groupsField(Greetings::parseGroups($this->input->post->getString('group_names', ''))),
            'greeting_emails' => mb_substr(implode(', ', array_values(array_filter(Greetings::emails((string) $this->input->post->getString('greeting_emails', '')),
                static fn($a) => strcasecmp($a, $email) !== 0))), 0, 1000),
            'notes' => mb_substr(trim((string) $this->input->post->getString('notes', '')), 0, 5000),
            'status' => isset(Greetings::CONTACT_STATUSES[$status]) ? $status : 'active',
            'lang' => $this->input->post->getInt('lang_en', 0) ? 'en' : 'el',
        ], $id);
        $this->msg('Η επαφή αποθηκεύτηκε.');
        $this->go($this->input->post->getCmd('after', '') === 'new' ? 'view=contact' : 'view=contact&id=' . $id);
    }

    public function delete(): void
    {
        $this->guard();
        $ids = array_values(array_filter(array_map('intval', (array) $this->input->post->get('cid', [], 'array'))));
        if (!$ids && ($id = $this->input->post->getInt('id', 0))) {
            $ids = [$id];
        }
        foreach ($ids as $id) {
            Greetings::deleteContact($id);
        }
        $this->msg(count($ids) === 1 ? 'Η επαφή διαγράφηκε μαζί με το ιστορικό της.' : count($ids) . ' επαφές διαγράφηκαν μαζί με το ιστορικό τους.');
        $this->go('view=contacts');
    }

    /** Unsubscribe (value=1) or subscribe again (value=0) by hand. */
    public function unsubscribe(): void
    {
        $this->guard();
        $id = $this->input->post->getInt('id', 0);
        $db = $this->db();
        $value = $this->input->post->getInt('value', 0) ? $db->quote(Greetings::now()) : 'NULL';
        $db->setQuery(Greetings::query($db)->update($db->quoteName(Greetings::T_CONTACTS))->set('unsubscribed_at=' . $value)->where('id=' . $id))->execute();
        $this->msg('Η προτίμηση ενημερώσεων άλλαξε.');
        $this->go('view=contact&id=' . $id);
    }

    /** Columns of the Excel/CSV file: key => accepted headers (normalised, without accents). */
    private const SHEET_COLUMNS = [
        'email'      => ['email', 'e-mail', 'ηλεκτρονικο ταχυδρομειο'],
        'name'       => ['name', 'ονοματεπωνυμο', 'ονομα'],
        'company'    => ['company', 'εταιρεια', 'επωνυμια'],
        'salutation' => ['salutation', 'greeting', 'προσφωνηση'],
        'nameday'    => ['nameday', 'name day', 'ονομαστικη εορτη', 'εορτη', 'γιορτη'],
        'groups'     => ['groups', 'group', 'ομαδες', 'ομαδα'],
        'lang'       => ['lang', 'language', 'γλωσσα'],
        'extra'      => ['extra', 'extra recipients', 'επιπλεον παραληπτες', 'επιπλεον παραληπτες αποστολων'],
        'status'     => ['status', 'κατασταση'],
    ];
    /** Headers of the template and of the export, in this order. */
    private const SHEET_HEADERS = ['Email *', 'Ονοματεπώνυμο', 'Εταιρεία', 'Προσφώνηση', 'Ονομαστική εορτή', 'Ομάδες', 'Γλώσσα', 'Κατάσταση', 'Επιπλέον παραλήπτες'];

    private static function normaliseHeader(string $h): string
    {
        $h = mb_strtolower(trim(str_replace(['*', "\xC2\xA0"], ['', ' '], $h)));
        $h = strtr($h, ['ά' => 'α', 'έ' => 'ε', 'ή' => 'η', 'ί' => 'ι', 'ϊ' => 'ι', 'ΐ' => 'ι', 'ό' => 'ο', 'ύ' => 'υ', 'ϋ' => 'υ', 'ΰ' => 'υ', 'ώ' => 'ω']);
        return trim(preg_replace('/\s+/u', ' ', $h));
    }

    /**
     * Import from Excel (.xlsx, sheet "Επαφές" or the first one) or CSV: one row per contact.
     * Existing contacts (same e-mail) are updated with the non-empty cells, never duplicated.
     */
    public function import(): void
    {
        $this->guard('core.create');
        $file = $this->input->files->get('sheet', null, 'raw');
        if (!is_array($file) || (int) ($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $this->msg('Δεν ανέβηκε αρχείο.', 'error');
            $this->go('view=contacts');
            return;
        }
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true) || (int) $file['size'] > 5 * 1024 * 1024) {
            $this->msg('Επιτρέπεται αρχείο Excel (.xlsx) ή .csv έως 5 MB.', 'error');
            $this->go('view=contacts');
            return;
        }
        try {
            $rows = $ext === 'xlsx' ? Xlsx::read((string) $file['tmp_name'], 'Επαφές') : $this->readCsv((string) $file['tmp_name']);
        } catch (\Throwable $e) {
            $this->msg($e->getMessage(), 'error');
            $this->go('view=contacts');
            return;
        }
        $r = $this->importRows($rows);
        $this->msg(sprintf('Εισαγωγή: %d νέες επαφές, %d ενημερώθηκαν.', $r['new'], $r['updated']));
        if ($r['errors']) {
            $this->msg('Γραμμές που δεν περάστηκαν:<br>' . implode('<br>', array_map(static fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8'), array_slice($r['errors'], 0, 40)))
                . (count($r['errors']) > 40 ? '<br>… και ' . (count($r['errors']) - 40) . ' ακόμα.' : ''), 'warning');
        }
        $this->go('view=contacts');
    }

    private function readCsv(string $path): array
    {
        $fh = fopen($path, 'r');
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($fh));
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $rows = [1 => str_getcsv(rtrim($first, "\r\n"), $delim, '"', '\\')];
        $n = 1;
        while (($cells = fgetcsv($fh, 0, $delim, '"', '\\')) !== false) {
            $rows[++$n] = array_map(static fn($c) => trim((string) $c), $cells);
        }
        fclose($fh);
        return $rows;
    }

    /** $rows: line number => cells; the first row is the header. */
    private function importRows(array $rows): array
    {
        $r = ['new' => 0, 'updated' => 0, 'errors' => []];
        if (!$rows) {
            $r['errors'][] = 'Το αρχείο είναι κενό.';
            return $r;
        }
        $headerLine = array_key_first($rows);
        $header = $rows[$headerLine];
        unset($rows[$headerLine]);
        $map = [];
        foreach ($header as $i => $h) {
            $h = self::normaliseHeader((string) $h);
            foreach (self::SHEET_COLUMNS as $key => $names) {
                if (in_array($h, $names, true) && !isset($map[$key])) $map[$key] = $i;
            }
        }
        if (!isset($map['email'])) {
            $r['errors'][] = 'Γραμμή ' . $headerLine . ': δεν βρέθηκε η στήλη «Email». Χρησιμοποιήστε το πρότυπο Excel.';
            return $r;
        }
        $seen = [];
        foreach ($rows as $line => $cells) {
            $get = static fn($key) => isset($map[$key]) ? trim((string) ($cells[$map[$key]] ?? '')) : '';
            if (!array_filter(array_map(static fn($c) => trim((string) $c) !== '', $cells))) continue;
            $email = $get('email');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $r['errors'][] = "Γραμμή $line: μη έγκυρο email «" . $email . '».'; continue; }
            $email = mb_strtolower($email);
            $fields = ['email' => $email];
            foreach (['name', 'company'] as $k) {
                if ($get($k) !== '') $fields[$k] = mb_substr($get($k), 0, 190);
            }
            if ($get('salutation') !== '') $fields['salutation'] = mb_substr(rtrim($get('salutation'), ' ,'), 0, 190);
            if ($get('nameday') !== '') {
                $raw = $get('nameday');
                // Excel turns "23/04" into a date serial number.
                if (preg_match('/^\d+(\.\d+)?$/', $raw) && ($d = Xlsx::toDate($raw)) !== '') $raw = substr($d, 8, 2) . '/' . substr($d, 5, 2);
                $nd = Greetings::namedayFromText($raw);
                if ($nd === '') { $r['errors'][] = "Γραμμή $line: μη έγκυρη ονομαστική εορτή «" . $get('nameday') . '» (π.χ. 23/04)· η επαφή περάστηκε χωρίς εορτή.'; }
                else $fields['nameday'] = $nd;
            }
            if ($get('groups') !== '') $fields['group_names'] = Greetings::groupsField(Greetings::parseGroups($get('groups')));
            if ($get('extra') !== '') $fields['greeting_emails'] = mb_substr(implode(', ', array_values(array_filter(Greetings::emails($get('extra')), static fn($a) => strcasecmp($a, $email) !== 0))), 0, 1000);
            if ($get('lang') !== '') $fields['lang'] = in_array(mb_strtolower($get('lang')), ['en', 'english', 'αγγλικά', 'αγγλικα'], true) ? 'en' : 'el';
            if ($get('status') !== '') $fields['status'] = in_array(mb_strtolower($get('status')), ['inactive', 'ανενεργή', 'ανενεργη', 'ανενεργός', 'ανενεργος', '0', 'όχι', 'οχι'], true) ? 'inactive' : 'active';
            $contact = Greetings::contactByEmail($email);
            if ($contact) {
                $cid = $this->store(Greetings::T_CONTACTS, $fields, (int) $contact->id);
                if (!isset($seen[$cid])) $r['updated']++;
            } else {
                $cid = $this->store(Greetings::T_CONTACTS, $fields + ['status' => 'active', 'lang' => Greetings::defaultLang()], 0);
                $r['new']++;
            }
            $seen[$cid] = true;
        }
        return $r;
    }

    /** Excel template to fill in. */
    public function template(): void
    {
        $this->checkGetToken();
        $this->sendWorkbook('protypo-epafes.xlsx', [self::SHEET_HEADERS,
            ['info@example.gr', 'Γιώργος Παπαδόπουλος', 'Example ΑΕ', 'Αγαπητέ κύριε Παπαδόπουλε', '23/04', 'Πελάτες, VIP', 'Ελληνικά', 'Ενεργή', 'maria@example.gr']]);
    }

    /** All contacts in the template format (to edit and import again). */
    public function export(): void
    {
        $this->checkGetToken();
        $rows = [self::SHEET_HEADERS];
        foreach (Greetings::contacts() as $c) {
            $nd = (string) $c->nameday;
            $ndText = preg_match('/^(\d{2})-(\d{2})$/', $nd, $m) ? $m[2] . '/' . $m[1] : $nd;
            $rows[] = [$c->email, $c->name, $c->company, (string) $c->salutation, $ndText, implode(', ', Greetings::contactGroups($c)),
                $c->lang === 'en' ? 'English' : 'Ελληνικά', $c->status === 'active' ? 'Ενεργή' : 'Ανενεργή', (string) ($c->greeting_emails ?? '')];
        }
        $this->sendWorkbook('epafes-' . Greetings::today() . '.xlsx', $rows);
    }

    private function checkGetToken(): void
    {
        if (!Session::checkToken('get')) {
            throw new \RuntimeException($this->app->getLanguage()->_('JINVALID_TOKEN'), 403);
        }
    }

    private function sendWorkbook(string $filename, array $rows): void
    {
        if (!Xlsx::available()) {
            $this->msg('Ο server δεν υποστηρίζει αρχεία Excel (λείπει η επέκταση PHP zip).', 'error');
            $this->go('view=contacts');
            return;
        }
        $movable = [['Κινητές εορτές (γράψτε τον κωδικό στη στήλη «Ονομαστική εορτή»)', 'Κωδικός']];
        foreach (Greetings::MOVABLE_NAMEDAYS as $key => [$label]) {
            $movable[] = [$label, $key];
        }
        $help = [['Οδηγίες συμπλήρωσης'],
            ['Μία γραμμή ανά επαφή. Email: υποχρεωτικό· με αυτό αναγνωρίζεται η επαφή (αν υπάρχει ήδη, ενημερώνεται με όσα κελιά δεν είναι κενά).'],
            ['Προσφώνηση (προαιρετικό): π.χ. «Αγαπητέ κύριε Δημητρίου», χωρίς κόμμα. Κενό = η γενική προσφώνηση των ρυθμίσεων.'],
            ['Ονομαστική εορτή: ημέρα/μήνας, π.χ. 23/04, ή ο κωδικός κινητής εορτής του φύλλου «Κινητές εορτές» (π.χ. anastasios).'],
            ['Ομάδες: χωρισμένες με κόμμα, π.χ. «Πελάτες, VIP». Χρησιμεύουν για να επιλέγετε παραλήπτες στις αποστολές.'],
            ['Γλώσσα: Ελληνικά ή English (επαφές που λαμβάνουν τα αγγλικά κείμενα). Κατάσταση: Ενεργή ή Ανενεργή.'],
            ['Επιπλέον παραλήπτες (προαιρετικό): email συνεργατών της ίδιας εταιρείας, χωρισμένα με κόμμα. Λαμβάνουν μόνο τις μαζικές αποστολές.'],
        ];
        $data = Xlsx::build([
            ['name' => 'Επαφές', 'rows' => $rows, 'widths' => [32, 26, 24, 30, 18, 26, 12, 12, 36]],
            ['name' => 'Κινητές εορτές', 'rows' => $movable, 'widths' => [70, 16]],
            ['name' => 'Οδηγίες', 'rows' => $help, 'widths' => [120]],
        ]);
        $app = $this->app;
        $app->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"', true);
        $app->setHeader('Content-Length', (string) strlen($data), true);
        $app->setHeader('Cache-Control', 'no-store', true);
        $app->sendHeaders();
        echo $data;
        $app->close();
    }

    /**
     * One-off migration from the Dashboard (com_supportplans): its clients become contacts (with
     * salutation, name day, language, status and unsubscription), the names of their active
     * catalogue services become groups, and the greeting settings are copied when asked.
     */
    public function importDashboard(): void
    {
        $this->guard('core.admin');
        $db = $this->db();
        $prefix = $db->getPrefix();
        $tables = array_map('strtolower', $db->getTableList());
        if (!in_array(strtolower($prefix . 'supportplans_clients'), $tables, true)) {
            $this->msg('Δεν βρέθηκε εγκατάσταση του Dashboard (πίνακας supportplans_clients).', 'error');
            $this->go('view=contacts');
            return;
        }
        $cols = $db->getTableColumns('#__supportplans_clients', false);
        $clients = $db->setQuery(Greetings::query($db)->select('*')->from($db->quoteName('#__supportplans_clients')))->loadObjectList();
        $groupsOf = [];
        if (in_array(strtolower($prefix . 'supportplans_client_services'), $tables, true) && in_array(strtolower($prefix . 'supportplans_catalog'), $tables, true)) {
            $q = Greetings::query($db)->select('s.client_id, k.name')->from($db->quoteName('#__supportplans_client_services', 's'))
                ->join('INNER', $db->quoteName('#__supportplans_catalog', 'k') . ' ON k.id=s.catalog_id')->where("s.status='active'");
            foreach ($db->setQuery($q)->loadObjectList() as $row) {
                $groupsOf[(int) $row->client_id][] = (string) $row->name;
            }
        }
        $new = $updated = 0;
        foreach ($clients as $c) {
            $email = mb_strtolower(trim((string) $c->email));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
            $existing = Greetings::contactByEmail($email);
            $groups = Greetings::parseGroups(array_merge($existing ? Greetings::contactGroups($existing) : [], ['Πελάτες'], $groupsOf[(int) $c->id] ?? []));
            $fields = [
                'name' => mb_substr((string) $c->name, 0, 190), 'company' => mb_substr((string) $c->company, 0, 190), 'email' => $email,
                'salutation' => isset($cols['salutation']) ? mb_substr((string) $c->salutation, 0, 190) : '',
                'nameday' => isset($cols['nameday']) ? (string) $c->nameday : '',
                'lang' => isset($cols['lang']) && (string) $c->lang === 'en' ? 'en' : 'el',
                'greeting_emails' => isset($cols['greeting_emails']) ? mb_substr((string) $c->greeting_emails, 0, 1000) : '',
                'status' => (string) $c->status === 'active' ? 'active' : 'inactive',
                'unsubscribed_at' => $c->unsubscribed_at ?: null,
                'group_names' => Greetings::groupsField($groups),
            ];
            if ($existing) {
                // Keep what was edited here: only fill in what is still empty.
                foreach (['name', 'company', 'salutation', 'nameday'] as $k) {
                    if (trim((string) $existing->$k) !== '') unset($fields[$k]);
                }
                if ($existing->unsubscribed_at) unset($fields['unsubscribed_at']);
                $this->store(Greetings::T_CONTACTS, $fields, (int) $existing->id);
                $updated++;
            } else {
                $obj = (object) ($fields + ['notes' => '', 'created' => Greetings::now(), 'modified' => Greetings::now()]);
                $db->insertObject(Greetings::T_CONTACTS, $obj, 'id');
                $new++;
            }
        }
        $this->msg(sprintf('Από το Dashboard: %d νέες επαφές, %d ενημερώθηκαν.', $new, $updated));

        if ($this->input->post->getInt('with_settings', 0)) {
            $this->copyDashboardSettings();
        }
        $this->go('view=contacts');
    }

    /** Sender, name day message, banner colours and branding of the Dashboard. */
    private function copyDashboardSettings(): void
    {
        $db = $this->db();
        $raw = $db->setQuery(Greetings::query($db)->select('params')->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . '=' . $db->quote('component'))->where($db->quoteName('element') . '=' . $db->quote('com_supportplans')))->loadResult();
        $p = json_decode((string) $raw, true);
        if (!is_array($p)) {
            $this->msg('Δεν βρέθηκαν ρυθμίσεις του Dashboard.', 'warning');
            return;
        }
        $map = [
            'doc_greeting_from_name' => 'from_name', 'doc_greeting_from_email' => 'from_email', 'doc_greeting_reply_to' => 'reply_to',
            'notify_archive_email' => 'archive_email', 'notify_greeting' => 'greeting', 'notify_greeting_en' => 'greeting_en',
            'notify_nameday_enabled' => 'nameday_enabled', 'notify_nameday_subject' => 'nameday_subject', 'notify_nameday_body' => 'nameday_body',
            'notify_nameday_subject_en' => 'nameday_subject_en', 'notify_nameday_body_en' => 'nameday_body_en', 'notify_nameday_image' => 'nameday_image',
            'notify_banner_gradient' => 'banner_gradient', 'notify_banner_bg1' => 'banner_bg1', 'notify_banner_bg2' => 'banner_bg2',
            'notify_banner_bg3' => 'banner_bg3', 'notify_banner_text' => 'banner_text',
            'notify_timezone' => 'timezone', 'notify_send_time' => 'send_time', 'notify_batch_size' => 'batch_size',
            'notify_bulk_rate_count' => 'bulk_rate_count', 'notify_bulk_rate_minutes' => 'bulk_rate_minutes',
            'notify_font' => 'font', 'notify_font_outlook' => 'font_outlook', 'notify_footer' => 'footer', 'notify_email_logo' => 'email_logo',
            'brand_name' => 'brand_name', 'brand_address' => 'brand_address', 'brand_phone' => 'brand_phone', 'brand_email' => 'brand_email',
            'brand_website' => 'brand_website', 'accent_color' => 'accent_color', 'secondary_color' => 'secondary_color',
        ];
        $values = [];
        foreach ($map as $from => $to) {
            if (array_key_exists($from, $p) && $p[$from] !== null) $values[$to] = $p[$from];
        }
        // The Dashboard sender when the greetings had no sender of their own.
        foreach (['from_name' => 'notify_from_name', 'from_email' => 'notify_from_email', 'reply_to' => 'notify_reply_to'] as $to => $from) {
            if (trim((string) ($values[$to] ?? '')) === '' && trim((string) ($p[$from] ?? '')) !== '') $values[$to] = $p[$from];
        }
        Markup::saveParams($values);
        $this->msg('Αντιγράφηκαν ' . count($values) . ' ρυθμίσεις από το Dashboard (αποστολέας, ευχές, χρώματα, επωνυμία).');
    }
}
