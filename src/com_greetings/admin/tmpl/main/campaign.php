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
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<?php if (!$k): ?>
<div class="card"><div class="card-body">
 <span class="form-label d-block">Έτοιμα πρότυπα ευχών</span>
 <div class="gr-gallery">
 <?php foreach (Greetings::campaignPresets() as $key => [$label, , , $date]): ?>
  <a class="gr-preset<?php echo ($this->preset->key ?? '') === $key ? ' is-active' : ''; ?>" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>"><strong><?php echo $e($label); ?></strong><small><?php echo $date !== '' ? $e(Greetings::dateGr($date)) : 'χωρίς ημερομηνία'; ?></small></a>
 <?php endforeach; ?>
 </div>
</div></div>
<?php endif; ?>

<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm" enctype="multipart/form-data">
<div class="card"><div class="card-header"><h2><?php echo $k ? 'Αποστολή' : 'Νέα αποστολή'; ?>
 <?php if ($scheduled): ?><span class="badge bg-warning text-dark">Προγραμματισμένη για <?php echo $e(Greetings::datetimeGr($k->send_at)); ?></span>
 <?php elseif ($locked): ?><span class="badge bg-info">Σε αποστολή από <?php echo $e(Greetings::datetimeGr($k->queued)); ?></span><?php endif; ?></h2></div>
<div class="card-body">
 <div class="mb-3"><label class="form-label" for="gr-subject">Θέμα *</label><input class="form-control" id="gr-subject" name="subject" value="<?php echo $e($src->subject ?? ''); ?>"<?php echo $dis; ?>></div>
 <div class="mb-3"><label class="form-label" for="gr-body">Κείμενο</label><textarea class="form-control gr-body-text" id="gr-body" name="body" rows="14"<?php echo $dis; ?>><?php echo $e($src->body ?? ''); ?></textarea>
  <?php echo Ui::variablesHelp(['{photo}' => 'η φωτογραφία, σε δική της γραμμή']); ?>
  <div class="form-text">Ο σύνδεσμος διαγραφής από τις ενημερώσεις μπαίνει αυτόματα στο τέλος κάθε μηνύματος.</div></div>

 <details class="gr-en mb-3"<?php echo $hasEn ? ' open' : ''; ?>><summary>🇬🇧 English — για επαφές με «Επικοινωνία στα αγγλικά» (προαιρετικά)</summary>
  <p class="form-text">Αν συμπληρωθούν και τα δύο, οι επαφές με «Επικοινωνία στα αγγλικά» λαμβάνουν αυτό το κείμενο· αλλιώς λαμβάνουν το ελληνικό. Ίδιες μεταβλητές.</p>
  <div class="mb-3"><label class="form-label" for="gr-subject-en">Subject</label><input class="form-control" id="gr-subject-en" name="subject_en" value="<?php echo $e($src->subject_en ?? ''); ?>"<?php echo $dis; ?>></div>
  <div class="mb-1"><label class="form-label" for="gr-body-en">Text</label><textarea class="form-control" id="gr-body-en" name="body_en" rows="12"<?php echo $dis; ?>><?php echo $e($src->body_en ?? ''); ?></textarea></div>
 </details>

 <div class="mb-3"><span class="form-label d-block">Φωτογραφία / κάρτα (προαιρετικά)</span>
  <div class="gr-card-row">
   <?php if ($card !== ''): ?><img src="<?php echo $e(Greetings::absUrl($card)); ?>" alt=""><?php endif; ?>
   <div>
    <input class="form-control mb-2" name="card_image" value="<?php echo $e($card); ?>" placeholder="images/greetings/cards/xmas.jpg ή URL"<?php echo $dis; ?>>
    <?php if (!$locked): ?><input class="form-control" type="file" name="card_upload" accept="image/png,image/jpeg,image/gif" aria-label="Ανέβασμα εικόνας"><?php endif; ?>
    <div class="form-text">Εμφανίζεται σε όλο το πλάτος του email, κάτω από το λογότυπο και πάνω από το κείμενο. Αν γράψετε <code>{photo}</code> σε δική του γραμμή στο κείμενο, μπαίνει εκεί (π.χ. μετά την προσφώνηση). Προτεινόμενο πλάτος 1280 px (JPG/PNG/GIF έως 3 MB). Για αφαίρεση αδειάστε το πεδίο.</div>
   </div>
  </div>
 </div>

 <div class="mb-3"><span class="form-label d-block">Προγραμματισμός (προαιρετικά)</span>
  <div class="gr-when"><input class="form-control" type="date" name="send_date" id="gr-send-date" value="<?php echo $e($sendDate); ?>"<?php echo $dis; ?>><input class="form-control" type="time" name="send_time" value="<?php echo $e($sendTime ?: '09:30'); ?>"<?php echo $dis; ?>></div>
  <div class="form-text">Με «Προγραμματισμός αποστολής» τα μηνύματα μπαίνουν στην ουρά αυτόματα την ημερομηνία και ώρα αυτή (ζώνη ώρας: <?php echo $e(Greetings::tz()->getName()); ?>). Μέχρι τότε ο προγραμματισμός μπορεί να ακυρωθεί.</div>
 </div>

 <fieldset class="gr-audience mb-3"<?php echo $dis; ?>>
  <legend class="form-label fs-6 fw-semibold">Παραλήπτες</legend>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="all" id="gr-aud-all" <?php echo $mode === 'all' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-all">Όλες οι ενεργές επαφές</label></div>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="groups" id="gr-aud-groups" <?php echo $mode === 'groups' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-groups">Επαφές των ομάδων:</label></div>
  <div class="gr-sub gr-groups">
   <?php foreach ($this->groups as $g => $n): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="aud_groups[]" value="<?php echo $e($g); ?>" id="gr-g-<?php echo md5($g); ?>" <?php echo in_array(mb_strtolower($g), $selGroups, true) ? 'checked' : ''; ?>><label class="form-check-label" for="gr-g-<?php echo md5($g); ?>"><?php echo $e($g); ?> <small class="text-muted">(<?php echo (int) $n; ?>)</small></label></div><?php endforeach; ?>
   <?php if (!$this->groups): ?><small class="text-muted">Δεν υπάρχουν ομάδες. Ορίστε ομάδες στις επαφές (π.χ. «Πελάτες», «Συνεργάτες»).</small><?php endif; ?>
  </div>
  <div class="form-check"><input class="form-check-input" type="radio" name="aud_mode" value="contacts" id="gr-aud-contacts" <?php echo $mode === 'contacts' ? 'checked' : ''; ?>><label class="form-check-label" for="gr-aud-contacts">Επιλεγμένες επαφές:</label></div>
  <div class="gr-sub"><select class="form-select" name="aud_contacts[]" multiple aria-label="Επαφές"><?php foreach ($this->contacts as $c): ?><option value="<?php echo (int) $c->id; ?>" <?php echo in_array((int) $c->id, $selContacts, true) ? 'selected' : ''; ?>><?php echo $e(Greetings::contactLabel($c) . ' — ' . $c->email); ?></option><?php endforeach; ?></select>
   <div class="form-text">Ctrl / ⌘ + κλικ για πολλαπλή επιλογή.</div></div>
  <div class="mt-2 gr-when"><label for="gr-aud-lang">Γλώσσα:</label><?php echo Ui::select('aud_lang', ['el' => 'μόνο Ελληνικά', 'en' => 'μόνο English'], $aud['lang'] ?? '', 'όλες', 'class="form-select" id="gr-aud-lang"' . $dis); ?></div>
  <?php if ($k): ?><p class="mt-2 mb-0"><strong><?php echo $locked && !$scheduled ? 'Παραλήπτες' : 'Παραλήπτες με τις αποθηκευμένες επιλογές'; ?>: <?php echo (int) $this->total; ?></strong></p><?php endif; ?>
 </fieldset>

 <?php if (!$locked): ?>
 <div class="gr-actions">
  <button class="btn btn-success" type="submit" name="task" value="campaign.save">Αποθήκευση</button>
  <button class="btn btn-outline-secondary" type="submit" name="task" value="campaign.test">Αποθήκευση &amp; δοκιμή στο email μου</button>
  <button class="btn btn-outline-primary" type="submit" name="task" value="campaign.schedule" onclick="if(!document.getElementById('gr-send-date').value){alert('Ορίστε ημερομηνία και ώρα αποστολής στο πεδίο «Προγραμματισμός».');document.getElementById('gr-send-date').focus();return false;}return confirm('Προγραμματισμός της αποστολής; Μέχρι τότε μπορείτε να τον ακυρώσετε.');">Προγραμματισμός αποστολής</button>
  <button class="btn btn-primary" type="submit" name="task" value="campaign.send" onclick="return confirm('Έναρξη αποστολής σε όλους τους παραλήπτες τώρα; Δεν αναιρείται.');">Αποθήκευση &amp; αποστολή τώρα</button>
  <a class="btn btn-outline-secondary ms-auto" href="<?php echo Ui::url('view=campaigns'); ?>">Κλείσιμο</a>
 </div>
 <p class="form-text">Τα μηνύματα μπαίνουν σε ουρά και αποστέλλονται σταδιακά (<?php echo (int) Greetings::setting('batch_size'); ?> ανά εκτέλεση της χρονοπρογραμματισμένης εργασίας), ώστε να μη χαρακτηριστούν spam και να μην ξεπεραστούν τα όρια του server.</p>
 <?php endif; ?>
</div></div>
<input type="hidden" name="id" value="<?php echo (int) ($k->id ?? 0); ?>">
<?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if ($k): ?>
<div class="card"><div class="card-body gr-actions">
 <?php if ($scheduled): ?><?php echo Ui::button('campaign.unschedule', ['id' => $k->id], 'Ακύρωση προγραμματισμού', 'Η αποστολή θα γίνει ξανά πρόχειρη και δεν θα σταλεί. Συνέχεια;', 'btn btn-outline-danger'); ?><?php endif; ?>
 <?php if ($locked && !$scheduled): ?><a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Μηνύματα της αποστολής</a><?php endif; ?>
 <?php echo Ui::button('campaign.copy', ['id' => $k->id], 'Αντίγραφο ως νέα', '', 'btn btn-outline-primary'); ?>
 <?php if (in_array($k->status, ['draft', 'scheduled'], true)): ?><span class="ms-auto"><?php echo Ui::button('campaign.delete', ['id' => $k->id], 'Διαγραφή', 'Διαγραφή της αποστολής;', 'btn btn-outline-danger'); ?></span><?php endif; ?>
</div></div>
<?php endif; ?>

<?php if ($this->preview): ?>
<div class="card"><div class="card-header"><h2>Προεπισκόπηση</h2></div><div class="card-body">
 <dl class="gr-meta"><dt>Θέμα</dt><dd><?php echo $e($this->preview['subject']); ?></dd></dl>
 <?php echo Ui::preview($this->preview['body']); ?>
</div></div>
<?php if ($this->previewEn): ?>
<div class="card"><div class="card-header"><h2>🇬🇧 Προεπισκόπηση (αγγλικά)</h2></div><div class="card-body">
 <dl class="gr-meta"><dt>Subject</dt><dd><?php echo $e($this->previewEn['subject']); ?></dd></dl>
 <?php echo Ui::preview($this->previewEn['body']); ?>
</div></div>
<?php endif; ?>
<?php endif; ?>
</div>
