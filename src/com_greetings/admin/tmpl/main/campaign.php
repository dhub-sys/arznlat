<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$k = $this->selected;
$locked = $k && $k->status !== 'draft';
$scheduled = $k && $k->status === 'scheduled';
$aud = $k ? (json_decode((string) $k->audience, true) ?: ['mode' => 'all']) : ['mode' => 'all'];
$mode = $aud['mode'] ?? 'all';
$selGroups = array_map('mb_strtolower', (array) ($aud['groups'] ?? []));
$selContacts = array_map('intval', (array) ($aud['contacts'] ?? []));
$dis = $locked ? ' disabled' : '';
$src = $k ?: $this->preset;
// Scheduled time in the local time of the site.
$sendDate = (string) ($this->preset->send_date ?? '');
$sendTime = (string) ($this->preset->send_time ?? '');
if ($k && $k->send_at) {
    $local = (new \DateTimeImmutable($k->send_at, new \DateTimeZone('UTC')))->setTimezone(Greetings::tz());
    [$sendDate, $sendTime] = [$local->format('Y-m-d'), $local->format('H:i')];
}
$card = (string) ($k->card_image ?? '');
$rate = Greetings::bulkRate();
$do = static fn(string $task, string $confirm = '') => ($confirm !== '' ? 'if(confirm(' . Ui::e(json_encode($confirm, JSON_UNESCAPED_UNICODE)) . '))' : '') . "spSubmit('campaign." . $task . "')";
?>
<?php echo $this->loadTemplate('top'); ?>
<div class="sp-standalone-actions sp-offer-actions">
<?php if (!$locked): ?>
 <button type="button" class="btn btn-primary" onclick="<?php echo $do('save'); ?>">Αποθήκευση</button>
 <button type="button" class="btn btn-outline-secondary" onclick="<?php echo $do('preview'); ?>">Αποθήκευση &amp; προεπισκόπηση</button>
 <button type="button" class="btn btn-outline-secondary" onclick="<?php echo $do('test'); ?>">Αποθήκευση &amp; δοκιμαστικό email</button>
 <button type="button" class="btn btn-outline-primary" onclick="var d=document.querySelector('input[name=send_date]').value;if(!d){alert('Ορίστε ημερομηνία και ώρα αποστολής στο πεδίο «Προγραμματισμός».');document.querySelector('input[name=send_date]').focus();return;}<?php echo $do('schedule', 'Προγραμματισμός της αποστολής; Μέχρι τότε μπορείτε να τον ακυρώσετε.'); ?>">Προγραμματισμός αποστολής</button>
 <button type="button" class="btn btn-outline-primary" onclick="<?php echo $do('send', 'Έναρξη αποστολής σε όλους τους παραλήπτες τώρα; Δεν αναιρείται.'); ?>">Αποθήκευση &amp; αποστολή τώρα</button>
<?php elseif ($scheduled): ?>
 <?php echo Ui::button('campaign.unschedule', ['id' => $k->id], 'Ακύρωση προγραμματισμού', 'Η αποστολή θα γίνει ξανά πρόχειρη και δεν θα σταλεί. Συνέχεια;', 'btn btn-outline-danger'); ?>
<?php endif; ?>
 <?php if ($locked): ?><a class="btn btn-outline-secondary" href="#sp-campaign-preview">Προεπισκόπηση</a><?php endif; ?>
 <?php if ($k): ?><?php echo Ui::button('campaign.copy', ['id' => $k->id], 'Αντίγραφο', '', 'btn btn-outline-secondary'); ?><?php endif; ?>
 <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=campaigns'); ?>">Κλείσιμο</a>
</div>
<form action="<?php echo $e(Ui::url('', false)); ?>" method="post" id="adminForm" name="adminForm" enctype="multipart/form-data">
 <div class="sp-card">
  <h2><?php echo $k ? 'Αποστολή' : 'Νέα αποστολή'; ?><?php if ($scheduled): ?> <span class="sp-offer-status is-paused">Προγραμματισμένη για <?php echo $e(Greetings::datetimeGr($k->send_at)); ?></span><?php elseif ($locked): ?> <span class="sp-offer-status is-sent">Σε ουρά από <?php echo $e(Greetings::datetimeGr($k->queued)); ?></span><?php elseif ($k): ?> <span class="sp-offer-status">Πρόχειρη</span><?php endif; ?></h2>
  <?php if (!$k): ?>
  <div class="sp-n-presets"><span>Έτοιμα πρότυπα ευχών:</span>
   <?php foreach (Greetings::campaignPresets() as $key => [$label, , , $date]): ?>
   <a class="sp-doc-btn<?php echo ($this->preset->key ?? '') === $key ? ' is-primary' : ''; ?>" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>"><?php echo $e($label); ?><?php if ($date !== ''): ?> <small>· <?php echo $e(Greetings::dateGr($date)); ?></small><?php endif; ?></a>
   <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="sp-grid">
   <?php
   // The text of the default language is the main one; the other language is optional, below.
   $mainEn = Greetings::defaultLang() === 'en';
   $vars = '<p class="sp-n-help">Μεταβλητές: <code>{photo}</code> (η φωτογραφία, σε δική της γραμμή) <code>{greeting}</code> (προσφώνηση) <code>{client_name}</code> <code>{client_company}</code> <code>{client_email}</code> <code>{company}</code>. Ο σύνδεσμος διαγραφής από τις ενημερώσεις μπαίνει αυτόματα στο τέλος.</p>';
   $fields = static function (string $sfx, string $subjectLabel, string $textLabel, int $rows, bool $required) use ($src, $e, $dis, $locked): string {
       return '<label class="sp-wide">' . $subjectLabel . ($required ? ' *' : '') . '<input name="subject' . $sfx . '"' . ($required ? ' required' : '') . ' value="' . $e($src->{'subject' . $sfx} ?? '') . '"' . $dis . '></label>'
           . '<div class="sp-wide sp-field"><span class="sp-field-label">' . $textLabel . '</span><textarea name="body' . $sfx . '" rows="' . $rows . '"' . ($locked ? ' disabled' : ' data-sp-editor') . '>' . $e($src->{'body' . $sfx} ?? '') . '</textarea>';
   };
   $other = $mainEn ? '' : '_en';
   $hasOther = trim((string) ($src->{'subject' . $other} ?? '')) !== '' || trim((string) ($src->{'body' . $other} ?? '')) !== '';
   ?>
   <?php if ($mainEn): ?>
   <?php echo $fields('_en', '🇬🇧 Subject', '🇬🇧 Text', 14, true) . $vars . '</div>'; ?>
   <details class="sp-wide sp-n-en"<?php echo $hasOther ? ' open' : ''; ?>><summary>🇬🇷 Ελληνικά — για επαφές με ελληνική επικοινωνία (προαιρετικά)</summary>
    <p class="sp-n-help">Αν συμπληρωθούν θέμα και κείμενο, οι επαφές χωρίς «Επικοινωνία στα αγγλικά» λαμβάνουν αυτό· αλλιώς λαμβάνουν το αγγλικό (με αγγλική προσφώνηση και υποσέλιδο). Ίδιες μεταβλητές.</p>
    <div class="sp-grid"><?php echo $fields('', 'Θέμα', 'Κείμενο', 12, false) . '</div>'; ?></div>
   </details>
   <?php else: ?>
   <?php echo $fields('', 'Θέμα', 'Κείμενο', 14, true) . $vars . '</div>'; ?>
   <details class="sp-wide sp-n-en"<?php echo $hasOther ? ' open' : ''; ?>><summary>🇬🇧 English — για επαφές με «Επικοινωνία στα αγγλικά» (προαιρετικά)</summary>
    <p class="sp-n-help">Αν συμπληρωθούν θέμα και κείμενο, οι επαφές με «Επικοινωνία στα αγγλικά» λαμβάνουν αυτό το κείμενο· αλλιώς λαμβάνουν το ελληνικό. Ίδιες μεταβλητές.</p>
    <div class="sp-grid"><?php echo $fields('_en', 'Subject', 'Text', 12, false) . '</div>'; ?></div>
   </details>
   <?php endif; ?>
   <div class="sp-wide sp-field sp-n-card">
    <span class="sp-field-label">Φωτογραφία / κάρτα (προαιρετικά)</span>
    <div class="sp-n-card-row">
     <?php if ($card !== ''): ?><img src="<?php echo $e(Greetings::absUrl($card)); ?>" alt=""><?php endif; ?>
     <div>
      <input name="card_image" value="<?php echo $e($card); ?>" placeholder="images/greetings/cards/xmas.jpg ή URL"<?php echo $dis; ?>>
      <?php if (!$locked): ?><label class="sp-n-upload">ή ανεβάστε εικόνα <input type="file" name="card_upload" accept="image/png,image/jpeg,image/gif"></label><?php endif; ?>
      <small class="sp-n-help">Εμφανίζεται σε όλο το πλάτος του email, κάτω από το λογότυπο και πάνω από το κείμενο. Αν γράψετε <code>{photo}</code> σε δική του γραμμή στο κείμενο, μπαίνει εκεί (π.χ. μετά την προσφώνηση). Προτεινόμενο πλάτος 1280 px (JPG/PNG/GIF έως 3 MB). Για αφαίρεση αδειάστε το πεδίο.</small>
     </div>
    </div>
   </div>
   <div class="sp-wide sp-field">
    <span class="sp-field-label">Προγραμματισμός (προαιρετικά)</span>
    <div class="sp-n-when"><input type="date" name="send_date" value="<?php echo $e($sendDate); ?>"<?php echo $dis; ?>><input type="time" name="send_time" value="<?php echo $e($sendTime ?: '09:30'); ?>"<?php echo $dis; ?>></div>
    <?php if (!$locked && $sendDate !== ''): ?><div class="sp-n-warning">Η ημερομηνία μόνη της δεν προγραμματίζει την αποστολή: πατήστε πάνω δεξιά <b>«Προγραμματισμός αποστολής»</b>. Με «Αποθήκευση» η αποστολή μένει <b>πρόχειρη</b> και δεν στέλνεται.</div><?php endif; ?>
    <small class="sp-n-help">Με «Προγραμματισμός αποστολής» τα μηνύματα μπαίνουν στην ουρά αυτόματα την ημερομηνία και ώρα αυτή (<?php echo $e(Greetings::tz()->getName()); ?>). Μέχρι τότε η αποστολή μπορεί να ακυρωθεί.</small>
   </div>
   <fieldset class="sp-wide sp-n-audience"<?php echo $dis; ?>>
    <span class="sp-field-label">Παραλήπτες</span>
    <label><input type="radio" name="aud_mode" value="all" <?php echo $mode === 'all' ? 'checked' : ''; ?>> Όλες οι ενεργές επαφές</label>
    <label><input type="radio" name="aud_mode" value="groups" <?php echo $mode === 'groups' ? 'checked' : ''; ?>> Επαφές των ομάδων:</label>
    <div class="sp-n-sub"><?php foreach ($this->groups as $g => $n): ?><label><input type="checkbox" name="aud_groups[]" value="<?php echo $e($g); ?>" <?php echo in_array(mb_strtolower($g), $selGroups, true) ? 'checked' : ''; ?>> <?php echo $e($g); ?> <small class="text-muted">(<?php echo (int) $n; ?>)</small></label><?php endforeach; ?><?php if (!$this->groups): ?><small class="text-muted">Δεν υπάρχουν ομάδες. Ορίστε ομάδες στις επαφές (π.χ. «Πελάτες», «Συνεργάτες»).</small><?php endif; ?></div>
    <label><input type="radio" name="aud_mode" value="contacts" <?php echo $mode === 'contacts' ? 'checked' : ''; ?>> Επιλεγμένες επαφές:</label>
    <div class="sp-n-sub"><select name="aud_contacts[]" multiple><?php foreach ($this->contacts as $c): ?><option value="<?php echo (int) $c->id; ?>" <?php echo in_array((int) $c->id, $selContacts, true) ? 'selected' : ''; ?>><?php echo $e(Greetings::contactLabel($c) . ' — ' . $c->email); ?></option><?php endforeach; ?></select></div>
    <label>Γλώσσα επαφών <?php echo Ui::select('aud_lang', ['el' => 'μόνο Ελληνικά', 'en' => 'μόνο English'], $aud['lang'] ?? '', 'όλες', $locked ? 'disabled' : ''); ?></label>
    <?php if ($k): ?><p><strong><?php echo $locked && !$scheduled ? 'Παραλήπτες' : 'Παραλήπτες με τις αποθηκευμένες επιλογές'; ?>: <?php echo (int) $this->total; ?></strong> <small class="text-muted">(μαζί με τους επιπλέον παραλήπτες των επαφών· όσοι έχουν διαγραφεί από τις ενημερώσεις εξαιρούνται)</small></p><?php endif; ?>
   </fieldset>
  </div>
  <?php if (!$locked): ?><p class="sp-n-help">Τα μηνύματα μπαίνουν σε ουρά και αποστέλλονται σταδιακά (<?php echo $rate ? $e(Greetings::bulkRateLabel()) : (int) Greetings::setting('batch_size') . ' ανά εκτέλεση της εργασίας' . (Greetings::bulkHoursLabel() !== '' ? ', ώρες ' . $e(Greetings::bulkHoursLabel()) : ''); ?>), ώστε να μη χαρακτηριστούν spam και να μην ξεπεραστούν τα όρια του server.<?php if ($rate && $k && $this->total > 1): ?> Διάρκεια για <?php echo (int) $this->total; ?> παραλήπτες: <b><?php echo $e(Greetings::bulkDuration((int) $this->total)); ?></b>.<?php endif; ?><?php if ($this->canAdmin): ?> <a href="<?php echo Ui::url('view=settings'); ?>#sp-bulk-rate">Ρυθμός αποστολής</a><?php endif; ?></p>
  <?php else: ?><p><a href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Δείτε τα μηνύματα αυτής της αποστολής</a><?php if (!$scheduled && $this->total > 1 && $rate): ?> · απομένουν περίπου <?php echo $e(Greetings::bulkDuration(max(0, (int) $k->recipients - (int) $k->sent_count - (int) $k->failed_count))); ?><?php endif; ?></p><?php endif; ?>
  <?php if ($k && in_array($k->status, ['draft', 'scheduled'], true)): ?><p class="sp-foot"><button type="button" class="btn btn-sm btn-outline-danger" onclick="<?php echo $do('delete', 'Διαγραφή της αποστολής;'); ?>">Διαγραφή αποστολής</button></p><?php endif; ?>
 </div>
 <input type="hidden" name="id" value="<?php echo (int) ($k->id ?? 0); ?>"><input type="hidden" name="task" value="campaign.save">
 <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php if ($k && $k->status === 'queued'): $cc = $this->campaignCounts; $all = array_sum($cc); $f = $this->filters;
 $base = 'view=campaign&id=' . (int) $k->id . ($f['search'] !== '' ? '&mq=' . rawurlencode($f['search']) : '');
 $pages = (int) ceil($this->messagesTotal / 50); ?>
<div class="sp-card" id="sp-campaign-log">
 <div class="sp-title-row"><h2>Σε ποιους στάλθηκε</h2>
  <a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::taskUrl('message.export', 'campaign_id=' . (int) $k->id); ?>">⭳ Λήψη σε Excel</a></div>
 <p class="sp-n-help">Η καταγραφή της αποστολής: κάθε παραλήπτης (μαζί με τους επιπλέον παραλήπτες των επαφών), πότε του στάλθηκε το μήνυμα και αν απέτυχε. Εστάλησαν <b><?php echo (int) $cc['sent']; ?></b> από <b><?php echo $all; ?></b><?php if ($cc['queued'] + $cc['sending'] > 0): ?> · περιμένουν <?php echo (int) ($cc['queued'] + $cc['sending']); ?><?php echo Greetings::bulkRate() && $cc['queued'] > 1 ? ' (' . $e(Greetings::bulkDuration((int) $cc['queued'])) . ')' : ''; ?><?php endif; ?>. Η καταγραφή διατηρείται και αν διαγραφεί αργότερα μια επαφή.</p>
 <div class="sp-n-filters">
  <a class="btn btn-sm <?php echo $f['status'] === '' ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo Ui::url($base); ?>#sp-campaign-log">Όλα (<?php echo $all; ?>)</a>
  <?php foreach (Greetings::MESSAGE_STATUSES as $st => $label): if (!$cc[$st]) continue; ?>
  <a class="btn btn-sm <?php echo $f['status'] === $st ? 'btn-primary' : 'btn-outline-secondary'; ?>" href="<?php echo Ui::url($base . '&ms=' . $st); ?>#sp-campaign-log"><?php echo $e($label); ?> (<?php echo (int) $cc[$st]; ?>)</a>
  <?php endforeach; ?>
 </div>
 <form class="sp-n-filters" method="get" action="index.php">
  <input type="hidden" name="option" value="<?php echo Greetings::OPTION; ?>"><input type="hidden" name="view" value="campaign"><input type="hidden" name="id" value="<?php echo (int) $k->id; ?>">
  <?php if ($f['status'] !== ''): ?><input type="hidden" name="ms" value="<?php echo $e($f['status']); ?>"><?php endif; ?>
  <input type="search" name="mq" value="<?php echo $e($f['search']); ?>" placeholder="Αναζήτηση email ή ονόματος">
  <button class="btn btn-outline-secondary">Αναζήτηση</button>
 </form>
 <?php echo $this->loadTemplate('logtable'); ?>
 <?php if ($pages > 1): ?><div class="sp-n-pages"><?php for ($i = 1; $i <= $pages; $i++): ?><?php echo $i === $this->page ? '<span>' . $i . '</span>' : '<a href="' . Ui::url($base . ($f['status'] !== '' ? '&ms=' . $f['status'] : '') . '&mp=' . $i) . '#sp-campaign-log">' . $i . '</a>'; ?><?php endfor; ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($this->preview): ?>
<div class="sp-card" id="sp-campaign-preview"><h2>Προεπισκόπηση</h2>
<?php
$pvBase = Ui::url('view=campaign&id=' . (int) $k->id . '&pc=PCID', false);
$pvOpts = ['0' => 'Εσείς (όπως το δοκιμαστικό)'];
foreach ($this->recipients as $pcl) {
    $extra = Greetings::greetingExtras($pcl);
    $pvOpts[(string) (int) $pcl->id] = Greetings::contactLabel($pcl) . ' — ' . $pcl->email . (($pcl->lang ?? '') === 'en' ? ' 🇬🇧' : '') . ($extra ? ' (+' . count($extra) . ' επιπλέον)' : '');
}
?>
<div class="sp-n-filters"><label>Προεπισκόπηση ως <?php echo Ui::select('pc', $pvOpts, (string) $this->preview['pc'], null, 'onchange="location.href=' . $e(json_encode($pvBase)) . '.replace(\'PCID\',this.value)+\'#sp-campaign-preview\'"'); ?></label></div>
<dl class="sp-n-meta"><dt>Προς</dt><dd><?php echo $e($this->preview['to']); ?></dd><dt>Θέμα</dt><dd><?php echo $e($this->preview['subject']); ?></dd></dl>
<p class="sp-n-help">Όπως θα το λάβει ο παραλήπτης<?php echo $this->preview['lang'] === 'en' ? ' (επικοινωνία στα αγγλικά)' : ''; ?>, με την προσφώνηση και τα στοιχεία του. Οι επιπλέον παραλήπτες λαμβάνουν το ίδιο μήνυμα με τη γενική προσφώνηση.</p>
<?php echo Ui::preview($this->preview['body']); ?></div>
<?php endif; ?>
<?php echo $this->loadTemplate('bottom'); ?>
