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
$sendDate = (string) ($this->preset->send_date ?? '');
$sendTime = (string) ($this->preset->send_time ?? '');
if ($k && $k->send_at) {
    $local = (new \DateTimeImmutable($k->send_at, new \DateTimeZone('UTC')))->setTimezone(Greetings::tz());
    [$sendDate, $sendTime] = [$local->format('Y-m-d'), $local->format('H:i')];
}
$card = (string) ($k->card_image ?? '');
$hasEn = trim((string) ($src->subject_en ?? '')) !== '' || trim((string) ($src->body_en ?? '')) !== '';
$rate = Greetings::bulkRate();
$duration = $k && $this->total > 1 ? Greetings::bulkDuration((int) $this->total) : '';
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<?php if ($k): ?>
<div class="alert alert-<?php echo $scheduled ? 'warning' : ($locked ? 'info' : 'secondary'); ?>">
 <?php if ($scheduled): ?><b>Προγραμματισμένη</b> για <?php echo $e(Greetings::datetimeGr($k->send_at)); ?>. Για αλλαγές, πατήστε πρώτα «Ακύρωση προγραμματισμού» στο τέλος της σελίδας.
 <?php elseif ($locked): ?><b>Η αποστολή ξεκίνησε</b> <?php echo $e(Greetings::datetimeGr($k->queued)); ?> — δεν αλλάζει πια. <a href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Δείτε πόσα εστάλησαν</a>.
 <?php else: ?><b>Πρόχειρη</b> — δεν έχει σταλεί σε κανέναν ακόμα.<?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$k): ?>
<div class="card"><div class="card-header"><h2>Ξεκινήστε από έτοιμο πρότυπο (προαιρετικά)</h2></div><div class="card-body">
 <div class="gr-gallery">
 <?php foreach (Greetings::campaignPresets() as $key => [$label, , , $date]): ?>
  <a class="gr-preset<?php echo ($this->preset->key ?? '') === $key ? ' is-active' : ''; ?>" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>"><strong><?php echo $e($label); ?></strong><small><?php echo $date !== '' ? $e(Greetings::dateGr($date)) : 'χωρίς ημερομηνία'; ?></small></a>
 <?php endforeach; ?>
 </div>
 <p class="form-text mb-0 mt-2">Το πρότυπο συμπληρώνει θέμα, κείμενο και ημερομηνία· μπορείτε να τα αλλάξετε όλα.</p>
</div></div>
<?php endif; ?>

<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm" enctype="multipart/form-data">

<div class="card"><div class="card-header"><h2 class="gr-step-head"><span class="gr-step-num">1</span> Μήνυμα</h2></div>
<div class="card-body">
 <div class="mb-3"><label class="form-label" for="gr-subject">Θέμα *</label><input class="form-control" id="gr-subject" name="subject" value="<?php echo $e($src->subject ?? ''); ?>" required<?php echo $dis; ?>></div>
 <div class="mb-3"><label class="form-label" for="gr-body">Κείμενο</label><textarea class="form-control gr-body-text" id="gr-body" name="body" rows="14"<?php echo $dis; ?>><?php echo $e($src->body ?? ''); ?></textarea>
  <?php echo Ui::variablesHelp(['{photo}' => 'η φωτογραφία, σε δική της γραμμή']); ?>
  <div class="form-text">Ο σύνδεσμος διαγραφής από τις ενημερώσεις μπαίνει αυτόματα στο τέλος κάθε μηνύματος.</div></div>

 <div class="mb-3"><span class="form-label d-block">Φωτογραφία / κάρτα (προαιρετικά)</span>
  <div class="gr-card-row">
   <?php if ($card !== ''): ?><img src="<?php echo $e(Greetings::absUrl($card)); ?>" alt=""><?php endif; ?>
   <div>
    <?php if (!$locked): ?><input class="form-control mb-2" type="file" name="card_upload" accept="image/png,image/jpeg,image/gif" aria-label="Ανέβασμα εικόνας"><?php endif; ?>
    <input class="form-control" name="card_image" value="<?php echo $e($card); ?>" placeholder="ή διαδρομή / URL, π.χ. images/greetings/cards/xmas.jpg"<?php echo $dis; ?>>
    <div class="form-text">Μπαίνει σε όλο το πλάτος, πάνω από το κείμενο (ή όπου γράψετε <code>{photo}</code>). Πλάτος 1280 px, JPG/PNG/GIF έως 3 MB. Για αφαίρεση αδειάστε το πεδίο.</div>
   </div>
  </div>
 </div>

 <details class="gr-en"<?php echo $hasEn ? ' open' : ''; ?>><summary>🇬🇧 Αγγλικό κείμενο, για επαφές με «Επικοινωνία στα αγγλικά» (προαιρετικά)</summary>
  <p class="form-text">Αν συμπληρωθούν θέμα και κείμενο, οι επαφές με «Επικοινωνία στα αγγλικά» λαμβάνουν αυτό· αλλιώς το ελληνικό. Ίδιες μεταβλητές.</p>
  <div class="mb-3"><label class="form-label" for="gr-subject-en">Subject</label><input class="form-control" id="gr-subject-en" name="subject_en" value="<?php echo $e($src->subject_en ?? ''); ?>"<?php echo $dis; ?>></div>
  <div class="mb-1"><label class="form-label" for="gr-body-en">Text</label><textarea class="form-control" id="gr-body-en" name="body_en" rows="12"<?php echo $dis; ?>><?php echo $e($src->body_en ?? ''); ?></textarea></div>
 </details>
</div></div>

<div class="card"><div class="card-header"><h2 class="gr-step-head"><span class="gr-step-num">2</span> Παραλήπτες</h2></div>
<div class="card-body">
 <fieldset class="gr-audience"<?php echo $dis; ?>>
  <legend class="visually-hidden">Παραλήπτες</legend>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="all" id="gr-aud-all" <?php echo $mode === 'all' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-all">Όλες οι ενεργές επαφές</label></div>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="groups" id="gr-aud-groups" <?php echo $mode === 'groups' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-groups">Μόνο οι επαφές των ομάδων:</label></div>
  <div class="gr-sub gr-groups">
   <?php foreach ($this->groups as $g => $n): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="aud_groups[]" value="<?php echo $e($g); ?>" id="gr-g-<?php echo md5($g); ?>" <?php echo in_array(mb_strtolower($g), $selGroups, true) ? 'checked' : ''; ?>><label class="form-check-label" for="gr-g-<?php echo md5($g); ?>"><?php echo $e($g); ?> <small class="text-muted">(<?php echo (int) $n; ?>)</small></label></div><?php endforeach; ?>
   <?php if (!$this->groups): ?><small class="text-muted">Δεν υπάρχουν ομάδες. Ορίστε ομάδες στις επαφές (π.χ. «Πελάτες», «Συνεργάτες»).</small><?php endif; ?>
  </div>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="contacts" id="gr-aud-contacts" <?php echo $mode === 'contacts' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-contacts">Μόνο επιλεγμένες επαφές:</label></div>
  <div class="gr-sub"><select class="form-select" name="aud_contacts[]" multiple aria-label="Επαφές"><?php foreach ($this->contacts as $c): ?><option value="<?php echo (int) $c->id; ?>" <?php echo in_array((int) $c->id, $selContacts, true) ? 'selected' : ''; ?>><?php echo $e(Greetings::contactLabel($c) . ' — ' . $c->email); ?></option><?php endforeach; ?></select>
   <div class="form-text">Ctrl / ⌘ + κλικ για πολλαπλή επιλογή.</div></div>
  <div class="mt-2 gr-when"><label for="gr-aud-lang">Γλώσσα επαφών:</label><?php echo Ui::select('aud_lang', ['el' => 'μόνο Ελληνικά', 'en' => 'μόνο English'], $aud['lang'] ?? '', 'όλες', 'class="form-select" id="gr-aud-lang"' . $dis); ?></div>
 </fieldset>
 <?php if ($k): ?>
 <div class="gr-summary mt-3">
  <span>Παραλήπτες<?php echo $locked && !$scheduled ? '' : ' (με τις αποθηκευμένες επιλογές)'; ?>: <b><?php echo (int) $this->total; ?></b></span>
  <?php if ($duration !== ''): ?><span>Διάρκεια αποστολής: <b><?php echo $e($duration); ?></b> (<?php echo $e(Greetings::bulkRateLabel()); ?>)</span><?php endif; ?>
 </div>
 <p class="form-text mb-0">Ο αριθμός περιλαμβάνει τους «Επιπλέον παραλήπτες» των επαφών. Επαφές που ζήτησαν να μη λαμβάνουν ενημερώσεις παραλείπονται.</p>
 <?php else: ?><p class="form-text mb-0">Ο αριθμός παραληπτών και η διάρκεια αποστολής φαίνονται μετά την αποθήκευση.</p><?php endif; ?>
</div></div>

<div class="card"><div class="card-header"><h2 class="gr-step-head"><span class="gr-step-num">3</span> Πότε</h2></div>
<div class="card-body">
 <p class="mb-2">Στείλτε <b>τώρα</b> με το κουμπί «Αποστολή τώρα», ή ορίστε ημερομηνία και ώρα και πατήστε «Προγραμματισμός».</p>
 <div class="gr-when"><label for="gr-send-date">Ημερομηνία &amp; ώρα:</label><input class="form-control" type="date" name="send_date" id="gr-send-date" value="<?php echo $e($sendDate); ?>"<?php echo $dis; ?>><input class="form-control" type="time" name="send_time" aria-label="Ώρα" value="<?php echo $e($sendTime ?: '09:30'); ?>"<?php echo $dis; ?>></div>
 <div class="form-text">Ζώνη ώρας: <?php echo $e(Greetings::tz()->getName()); ?>. Μέχρι την ώρα αυτή ο προγραμματισμός ακυρώνεται με ένα κλικ.</div>
 <p class="form-text mb-0 mt-2">Τα μηνύματα φεύγουν σταδιακά από την ουρά: <b><?php echo $e($rate ? Greetings::bulkRateLabel() : 'έως ' . (int) Greetings::setting('batch_size') . ' ανά 5 λεπτά'); ?></b>, ώστε να μη χαρακτηριστούν spam.
  <?php if ($this->canAdmin): ?><a href="<?php echo $e(Ui::optionsUrl()); ?>">Αλλαγή ρυθμού</a><?php endif; ?></p>
</div></div>

<?php if (!$locked): ?>
<div class="gr-sendbar gr-actions">
 <button class="btn btn-outline-secondary" type="submit" name="task" value="campaign.save">Αποθήκευση πρόχειρου</button>
 <button class="btn btn-outline-secondary" type="submit" name="task" value="campaign.preview">Αποθήκευση &amp; προεπισκόπηση</button>
 <button class="btn btn-outline-secondary" type="submit" name="task" value="campaign.test">Δοκιμή στο email μου</button>
 <span class="ms-auto"></span>
 <button class="btn btn-outline-primary" type="submit" name="task" value="campaign.schedule" onclick="if(!document.getElementById('gr-send-date').value){alert('Ορίστε ημερομηνία και ώρα στο βήμα 3 «Πότε».');document.getElementById('gr-send-date').focus();return false;}return confirm('Προγραμματισμός της αποστολής; Μέχρι τότε μπορείτε να τον ακυρώσετε.');">Προγραμματισμός</button>
 <button class="btn btn-primary" type="submit" name="task" value="campaign.send" onclick="return confirm('Να ξεκινήσει τώρα η αποστολή σε όλους τους παραλήπτες; Δεν αναιρείται.');">Αποστολή τώρα</button>
</div>
<?php endif; ?>
<input type="hidden" name="id" value="<?php echo (int) ($k->id ?? 0); ?>">
<?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if ($this->preview): ?>
<div class="card" id="gr-preview"><div class="card-header"><h2>Προεπισκόπηση</h2></div><div class="card-body">
 <?php
 $pvBase = Ui::url('view=campaign&id=' . (int) $k->id . '&pc=PCID', false);
 $pvOpts = ['0' => 'Εσείς (όπως το δοκιμαστικό)'];
 foreach ($this->recipients as $pcl) {
     $extra = Greetings::greetingExtras($pcl);
     $pvOpts[(string) (int) $pcl->id] = Greetings::contactLabel($pcl) . ' — ' . $pcl->email . (($pcl->lang ?? '') === 'en' ? ' 🇬🇧' : '') . ($extra ? ' (+' . count($extra) . ' επιπλέον)' : '');
 }
 ?>
 <div class="gr-when mb-2"><label for="gr-pc">Όπως θα το λάβει:</label><?php echo Ui::select('pc', $pvOpts, (string) $this->preview['pc'], null, 'class="form-select" id="gr-pc" onchange="location.href=' . $e(json_encode($pvBase)) . '.replace(\'PCID\',this.value)+\'#gr-preview\'"'); ?></div>
 <dl class="gr-meta"><dt>Προς</dt><dd><?php echo $e($this->preview['to']); ?></dd><dt>Θέμα</dt><dd><?php echo $e($this->preview['subject']); ?></dd></dl>
 <p class="form-text">Με την προσφώνηση, τα στοιχεία και τη γλώσσα του παραλήπτη<?php echo $this->preview['lang'] === 'en' ? ' (επικοινωνία στα αγγλικά)' : ''; ?>. Οι επιπλέον παραλήπτες λαμβάνουν το ίδιο μήνυμα με τη γενική προσφώνηση.</p>
 <?php echo Ui::preview($this->preview['body']); ?>
</div></div>
<?php endif; ?>

<?php if ($k): ?>
<div class="card"><div class="card-body gr-actions">
 <?php if ($scheduled): ?><?php echo Ui::button('campaign.unschedule', ['id' => $k->id], 'Ακύρωση προγραμματισμού', 'Η αποστολή θα γίνει ξανά πρόχειρη και δεν θα σταλεί. Συνέχεια;', 'btn btn-outline-danger'); ?><?php endif; ?>
 <?php if ($locked && !$scheduled): ?><a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Μηνύματα της αποστολής</a><?php endif; ?>
 <?php echo Ui::button('campaign.copy', ['id' => $k->id], 'Αντίγραφο ως νέα αποστολή', '', 'btn btn-outline-primary'); ?>
 <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=campaigns'); ?>">Πίσω στη λίστα</a>
 <?php if (in_array($k->status, ['draft', 'scheduled'], true)): ?><span class="ms-auto"><?php echo Ui::button('campaign.delete', ['id' => $k->id], 'Διαγραφή', 'Διαγραφή της αποστολής;', 'btn btn-outline-danger'); ?></span><?php endif; ?>
</div></div>
<?php endif; ?>
</div>
