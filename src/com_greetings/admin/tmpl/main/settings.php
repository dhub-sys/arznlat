<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Markup;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$p = Greetings::params();
$v = static fn($k) => (string) $p->get($k, '');
$s = static fn($k) => (string) Greetings::setting($k);
[$fromName, $fromEmail] = Greetings::senderOf();
$app = Factory::getApplication();
$banks = Markup::banks();
while (count($banks) < 3) $banks[] = ['name' => '', 'iban' => '', 'beneficiary' => ''];
$colors = Greetings::brandColors();
$bc = static function (string $k): string { $x = strtolower(trim((string) Greetings::setting($k))); return preg_match('/^#[0-9a-f]{6}$/', $x) ? $x : (string) Greetings::defaults()[$k]; };
$use3 = preg_match('/^#[0-9a-f]{6}$/i', trim((string) Greetings::setting('banner_bg3'))) === 1;
$grad = (int) Greetings::setting('banner_gradient') === 1;
$logo = Greetings::emailLogoUrl();
$tzOwn = $v('timezone');
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>
<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm" enctype="multipart/form-data">

<div class="card" id="gr-nameday"><div class="card-header"><h2>Ευχές ονομαστικής εορτής</h2></div><div class="card-body">
 <div class="form-check mb-3"><input type="hidden" name="nameday_enabled" value="0"><input class="form-check-input" type="checkbox" id="gr-nd-on" name="nameday_enabled" value="1"<?php echo (int) Greetings::setting('nameday_enabled') ? ' checked' : ''; ?>>
  <label class="form-check-label" for="gr-nd-on">Αυτόματη αποστολή ευχών την ημέρα της ονομαστικής εορτής κάθε επαφής (στην ώρα αποστολής)</label></div>
 <div class="mb-3"><label class="form-label" for="gr-nd-subject">Θέμα</label><input class="form-control" id="gr-nd-subject" name="nameday_subject" value="<?php echo $e($s('nameday_subject')); ?>"></div>
 <div class="mb-3"><label class="form-label" for="gr-nd-body">Κείμενο</label><textarea class="form-control" id="gr-nd-body" name="nameday_body" rows="10"><?php echo $e($s('nameday_body')); ?></textarea>
  <?php echo Ui::variablesHelp(['{banner}' => 'χρωματιστό πλαίσιο «Χρόνια Πολλά!» με emojis, σε δική του γραμμή']); ?></div>
 <?php echo Ui::englishFields(['nameday_subject' => ['Subject'], 'nameday_body' => ['Text', 'textarea', 10]], 'Το πλαίσιο «Χρόνια Πολλά!» γίνεται αυτόματα «Happy Name Day!».'); ?>
 <div class="my-3"><span class="form-label d-block">Κάρτα (προαιρετικά)</span>
  <div class="gr-card-row">
   <?php if ($s('nameday_image') !== ''): ?><img src="<?php echo $e(Greetings::absUrl($s('nameday_image'))); ?>" alt=""><?php endif; ?>
   <div><input class="form-control mb-2" name="nameday_image" value="<?php echo $e($s('nameday_image')); ?>" placeholder="images/greetings/cards/xronia-polla.jpg ή URL">
    <input class="form-control" type="file" name="nameday_upload" accept="image/png,image/jpeg,image/gif" aria-label="Ανέβασμα κάρτας">
    <div class="form-text">Εμφανίζεται σε όλο το πλάτος του email πάνω από το κείμενο. Για αφαίρεση αδειάστε το πεδίο.</div></div>
  </div>
 </div>
 <fieldset class="gr-banner border rounded p-3<?php echo $grad ? '' : ' is-solid'; ?>" id="gr-banner">
  <legend class="fs-6 fw-semibold float-none w-auto px-1 mb-0">Χρώματα πλαισίου <code>{banner}</code></legend>
  <div class="gr-banner-grid">
   <div>
    <div class="form-check"><input type="hidden" name="banner_gradient" value="0"><input class="form-check-input" type="checkbox" id="gr-b-grad" name="banner_gradient" value="1" data-b="grad"<?php echo $grad ? ' checked' : ''; ?>><label class="form-check-label" for="gr-b-grad">Διαβάθμιση (gradient)</label></div>
    <div class="gr-colors">
     <label><span class="gr-solid-only">Φόντο</span><span class="gr-grad-only">Χρώμα 1</span><input type="color" name="banner_bg1" data-b="bg1" value="<?php echo $e($bc('banner_bg1')); ?>"></label>
     <label class="gr-grad-only">Χρώμα 2<input type="color" name="banner_bg2" data-b="bg2" value="<?php echo $e($bc('banner_bg2')); ?>"></label>
     <label class="gr-grad-only"><span><input type="checkbox" name="banner_use3" value="1" data-b="use3"<?php echo $use3 ? ' checked' : ''; ?>> Χρώμα 3</span><input type="color" name="banner_bg3" data-b="bg3" value="<?php echo $e($use3 ? strtolower(trim($s('banner_bg3'))) : '#ffc93c'); ?>"></label>
     <label>Γράμματα<input type="color" name="banner_text" data-b="text" value="<?php echo $e($bc('banner_text')); ?>"></label>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-b="reset">Επαναφορά αρχικών χρωμάτων</button>
   </div>
   <div class="gr-banner-demo" data-b="demo"><div>🎈🎉🎂🎁🎊</div><strong>Χρόνια Πολλά!</strong><span>Χαρούμενη γιορτή, γεμάτη χαμόγελα! 🌟</span></div>
  </div>
  <div class="form-text">Στο Outlook για Windows η διαβάθμιση εμφανίζεται ως ένα χρώμα (το μεσαίο). Διαλέξτε γράμματα με αρκετή αντίθεση ώστε να διαβάζονται.</div>
 </fieldset>
 <script>(function(){var r=document.getElementById('gr-banner');if(!r)return;var q=function(k){return r.querySelector('[data-b="'+k+'"]');};
 var paint=function(){var g=q('grad').checked,u=q('use3').checked;r.classList.toggle('is-solid',!g);q('bg3').disabled=!u;
  var bg=g?'linear-gradient(135deg,'+q('bg1').value+' 0%,'+q('bg2').value+(u?' 55%,'+q('bg3').value+' 100%':' 100%')+')':q('bg1').value;
  var d=q('demo');d.style.background=bg;d.style.color=q('text').value;};
 r.addEventListener('input',paint);r.addEventListener('change',paint);
 q('reset').addEventListener('click',function(){q('grad').checked=true;q('use3').checked=true;q('bg1').value='#ff5f8f';q('bg2').value='#ff9a3c';q('bg3').value='#ffc93c';q('text').value='#ffffff';paint();});
 paint();})();</script>
 <div class="gr-actions mt-3">
  <button class="btn btn-outline-primary" type="submit" name="task" value="settings.save" onclick="this.form.after.value='nameday_preview'">Αποθήκευση &amp; προεπισκόπηση</button>
  <button class="btn btn-outline-secondary" type="submit" name="task" value="settings.save" onclick="this.form.after.value='nameday_test'">Αποθήκευση &amp; δοκιμή στο email μου</button>
 </div>
 <?php if ($this->preview): ?>
 <div class="mt-3"><dl class="gr-meta"><dt>Προς</dt><dd><?php echo $e($this->preview['to']); ?></dd><dt>Θέμα</dt><dd><?php echo $e($this->preview['subject']); ?></dd></dl>
 <?php echo Ui::preview($this->preview['body']); ?></div>
 <?php if ($this->previewEn): ?><details class="mt-3"><summary>🇬🇧 Προεπισκόπηση στα αγγλικά — <?php echo $e($this->previewEn['subject']); ?></summary><?php echo Ui::preview($this->previewEn['body']); ?></details><?php endif; ?>
 <?php endif; ?>
</div></div>

<div class="card"><div class="card-header"><h2>Αποστολέας</h2></div><div class="card-body"><div class="row g-3">
 <div class="col-md-4"><label class="form-label" for="gr-from-name">Όνομα αποστολέα</label><input class="form-control" id="gr-from-name" name="from_name" value="<?php echo $e($v('from_name')); ?>" placeholder="<?php echo $e(Greetings::brandName()); ?>"></div>
 <div class="col-md-4"><label class="form-label" for="gr-from-email">Email αποστολέα</label><input class="form-control" type="email" id="gr-from-email" name="from_email" value="<?php echo $e($v('from_email')); ?>" placeholder="<?php echo $e((string) $app->get('mailfrom')); ?>"></div>
 <div class="col-md-4"><label class="form-label" for="gr-reply">Απαντήσεις (Reply-To)</label><input class="form-control" type="email" id="gr-reply" name="reply_to" value="<?php echo $e($v('reply_to')); ?>" placeholder="προαιρετικό"></div>
 <div class="col-md-6"><label class="form-label" for="gr-archive">Κεντρικό αρχείο (κρυφή κοινοποίηση)</label><input class="form-control" type="email" id="gr-archive" name="archive_email" value="<?php echo $e($v('archive_email')); ?>" placeholder="προαιρετικό">
  <div class="form-text">Κρυφό αντίγραφο κάθε μηνύματος προς τις επαφές (όχι των δοκιμαστικών).</div></div>
 <div class="col-12"><div class="form-text">Τώρα φεύγουν από: <b><?php echo $e($fromName . ' <' . $fromEmail . '>'); ?></b>. Κενά πεδία = ο αποστολέας της Γενικής Διαμόρφωσης του Joomla. Με Brevo το email πρέπει να είναι επιβεβαιωμένος αποστολέας ή να ανήκει σε πιστοποιημένο domain του λογαριασμού.</div></div>
</div></div></div>

<?php
$tr = Brevo::transport();
$apiKey = Brevo::apiKey();
$smtpPass = (string) $p->get('smtp_pass', '');
$checked = json_decode((string) $p->get('brevo_checked', ''), true);
$chk = static fn($k) => (int) Greetings::setting($k) === 1 ? ' checked' : '';
?>
<div class="card" id="gr-transport"><div class="card-header"><h2>Τρόπος αποστολής</h2></div><div class="card-body">
 <div class="row g-3 mb-2">
  <div class="col-md-5"><label class="form-label" for="gr-transport-sel">Αποστολή μέσω</label>
   <?php echo Ui::select('mail_transport', Brevo::TRANSPORTS, $tr, null, 'class="form-select" id="gr-transport-sel"'); ?></div>
  <div class="col-md-7 d-flex align-items-end"><div class="form-text">Το Brevo δίνει καλύτερη παράδοση (SPF/DKIM), στατιστικά και αυτόματο χειρισμό bounces. Λογαριασμός: <a href="https://app.brevo.com" target="_blank" rel="noopener">app.brevo.com</a>.</div></div>
 </div>

 <fieldset class="border rounded p-3 mb-3" data-tr="brevo_api">
  <legend class="fs-6 fw-semibold float-none w-auto px-1 mb-0">Brevo API</legend>
  <div class="row g-3">
   <div class="col-md-6"><label class="form-label" for="gr-brevo-key">Κλειδί API (v3)</label>
    <input class="form-control font-monospace" type="password" id="gr-brevo-key" name="brevo_api_key" value="" autocomplete="new-password" placeholder="<?php echo $e($apiKey !== '' ? 'Αποθηκευμένο: ' . Brevo::masked($apiKey) : 'xkeysib-…'); ?>">
    <div class="form-text">Brevo → Settings → SMTP &amp; API → API Keys → Generate a new API key. Αφήστε το κενό για να κρατήσετε το αποθηκευμένο.</div>
    <?php if ($apiKey !== ''): ?><div class="form-check"><input class="form-check-input" type="checkbox" id="gr-brevo-key-clear" name="brevo_api_key_clear" value="1"><label class="form-check-label" for="gr-brevo-key-clear">Διαγραφή αποθηκευμένου κλειδιού</label></div><?php endif; ?></div>
   <div class="col-md-6"><label class="form-label" for="gr-brevo-tags">Ετικέτες (tags)</label>
    <input class="form-control" id="gr-brevo-tags" name="brevo_tags" value="<?php echo $e($s('brevo_tags')); ?>" placeholder="greetings">
    <div class="form-text">Χωρισμένες με κόμμα. Προστίθεται αυτόματα και το είδος (campaign / greeting / test) για φίλτρα και στατιστικά στο Brevo.</div></div>
  </div>
 </fieldset>

 <fieldset class="border rounded p-3 mb-3" data-tr="smtp">
  <legend class="fs-6 fw-semibold float-none w-auto px-1 mb-0">SMTP</legend>
  <div class="row g-3">
   <div class="col-md-5"><label class="form-label" for="gr-smtp-host">Server</label><input class="form-control" id="gr-smtp-host" name="smtp_host" value="<?php echo $e($s('smtp_host')); ?>" placeholder="<?php echo $e(Brevo::SMTP_HOST); ?>"></div>
   <div class="col-md-2"><label class="form-label" for="gr-smtp-port">Θύρα</label><input class="form-control" type="number" min="1" max="65535" id="gr-smtp-port" name="smtp_port" value="<?php echo (int) Greetings::setting('smtp_port'); ?>"></div>
   <div class="col-md-5"><label class="form-label" for="gr-smtp-secure">Κρυπτογράφηση</label><?php echo Ui::select('smtp_secure', ['tls' => 'STARTTLS (θύρα 587 / 2525)', 'ssl' => 'SSL/TLS (θύρα 465)', 'none' => 'Καμία'], $s('smtp_secure'), null, 'class="form-select" id="gr-smtp-secure"'); ?></div>
   <div class="col-md-6"><label class="form-label" for="gr-smtp-user">Χρήστης (Login)</label><input class="form-control" id="gr-smtp-user" name="smtp_user" value="<?php echo $e($s('smtp_user')); ?>" autocomplete="off" placeholder="π.χ. 8a1b2c001@smtp-brevo.com"></div>
   <div class="col-md-6"><label class="form-label" for="gr-smtp-pass">Κωδικός (SMTP key)</label>
    <input class="form-control font-monospace" type="password" id="gr-smtp-pass" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?php echo $e($smtpPass !== '' ? 'Αποθηκευμένος: ' . Brevo::masked($smtpPass) : 'xsmtpsib-…'); ?>">
    <?php if ($smtpPass !== ''): ?><div class="form-check"><input class="form-check-input" type="checkbox" id="gr-smtp-pass-clear" name="smtp_pass_clear" value="1"><label class="form-check-label" for="gr-smtp-pass-clear">Διαγραφή αποθηκευμένου κωδικού</label></div><?php endif; ?></div>
   <div class="col-12"><div class="form-text">Για Brevo: Settings → SMTP &amp; API → SMTP. Server <code>smtp-relay.brevo.com</code>, θύρα 587, STARTTLS, ο «Login» ως χρήστης και ένα SMTP key ως κωδικός (όχι ο κωδικός του λογαριασμού).</div></div>
  </div>
 </fieldset>

 <fieldset class="border rounded p-3 mb-3" data-tr="brevo_api smtp">
  <legend class="fs-6 fw-semibold float-none w-auto px-1 mb-0">Επιλογές Brevo</legend>
  <div class="form-check"><input type="hidden" name="brevo_sandbox" value="0"><input class="form-check-input" type="checkbox" id="gr-brevo-sandbox" name="brevo_sandbox" value="1"<?php echo $chk('brevo_sandbox'); ?>>
   <label class="form-check-label" for="gr-brevo-sandbox">Δοκιμαστική λειτουργία (sandbox): το Brevo ελέγχει τα μηνύματα αλλά <b>δεν τα παραδίδει</b></label></div>
  <div class="form-check"><input type="hidden" name="brevo_sync_unsubscribes" value="0"><input class="form-check-input" type="checkbox" id="gr-brevo-unsub" name="brevo_sync_unsubscribes" value="1"<?php echo $chk('brevo_sync_unsubscribes'); ?>>
   <label class="form-check-label" for="gr-brevo-unsub">Αναφορά ως spam ή διαγραφή μέσω Brevo ⇒ η επαφή διαγράφεται από τις ενημερώσεις</label></div>
  <div class="form-check"><input type="hidden" name="brevo_deactivate_bounces" value="0"><input class="form-check-input" type="checkbox" id="gr-brevo-bounce" name="brevo_deactivate_bounces" value="1"<?php echo $chk('brevo_deactivate_bounces'); ?>>
   <label class="form-check-label" for="gr-brevo-bounce">Οριστική απόρριψη (hard bounce), μη έγκυρο ή μπλοκαρισμένο email ⇒ η επαφή γίνεται ανενεργή</label></div>
  <div class="mt-3"><label class="form-label" for="gr-brevo-wh">Webhook (παραδόσεις, ανοίγματα, bounces, spam)</label>
   <input class="form-control font-monospace" id="gr-brevo-wh" readonly value="<?php echo $e(Brevo::webhookUrl()); ?>" onclick="this.select()">
   <div class="form-text">Το κουμπί «Δημιουργία webhook στο Brevo» το καταχωρεί αυτόματα (χρειάζεται κλειδί API, και με SMTP). Ή προσθέστε το χειροκίνητα: Brevo → Settings → Webhooks → Transactional. Το site πρέπει να είναι προσβάσιμο από το internet.</div></div>
 </fieldset>

 <?php if (is_array($checked) && !empty($checked['lines'])): ?>
 <div class="alert alert-<?php echo !empty($checked['ok']) ? 'success' : 'warning'; ?> small" data-tr="brevo_api"><b>Τελευταίος έλεγχος (<?php echo $e(Greetings::datetimeGr((string) $checked['at'])); ?>):</b><br><?php echo implode('<br>', array_map($e, (array) $checked['lines'])); ?></div>
 <?php endif; ?>

 <div class="gr-actions">
  <button class="btn btn-outline-primary" type="submit" name="task" value="settings.save" onclick="this.form.after.value='transport_check'">Αποθήκευση &amp; έλεγχος σύνδεσης</button>
  <button class="btn btn-outline-secondary" type="submit" name="task" value="settings.save" onclick="this.form.after.value='transport_test'">Αποθήκευση &amp; δοκιμαστικό στο email μου</button>
  <button class="btn btn-outline-secondary" type="submit" name="task" value="settings.save" data-tr="brevo_api smtp" onclick="this.form.after.value='brevo_webhook'">Αποθήκευση &amp; δημιουργία webhook στο Brevo</button>
 </div>
 <script>(function(){var sel=document.getElementById('gr-transport-sel');if(!sel)return;var box=document.getElementById('gr-transport');
 var show=function(){box.querySelectorAll('[data-tr]').forEach(function(el){el.hidden=el.getAttribute('data-tr').split(' ').indexOf(sel.value)<0;});};
 sel.addEventListener('change',show);show();})();</script>
</div></div>

<div class="card"><div class="card-header"><h2>Αποστολή</h2></div><div class="card-body"><div class="row g-3">
 <div class="col-md-4"><label class="form-label" for="gr-greeting">Γενική προσφώνηση</label><input class="form-control" id="gr-greeting" name="greeting" value="<?php echo $e($s('greeting')); ?>">
  <div class="form-text">Το {greeting} όταν η επαφή δεν έχει δική της προσφώνηση. Χωρίς κόμμα.</div></div>
 <div class="col-md-3"><label class="form-label" for="gr-send-time">Ώρα αποστολής ευχών</label><input class="form-control" type="time" id="gr-send-time" name="send_time" value="<?php echo $e(Greetings::sendTimeLabel()); ?>">
  <div class="form-text">Κενό = οποιαδήποτε ώρα. Οι προγραμματισμένες αποστολές έχουν τη δική τους ώρα.</div></div>
 <div class="col-md-3"><label class="form-label" for="gr-tz">Ζώνη ώρας</label>
  <select class="form-select" id="gr-tz" name="timezone"><option value="">Του Joomla (<?php echo $e(Greetings::joomlaTz()->getName()); ?>)</option>
   <?php foreach (\DateTimeZone::listIdentifiers() as $tz): ?><option value="<?php echo $e($tz); ?>"<?php echo $tzOwn === $tz ? ' selected' : ''; ?>><?php echo $e($tz); ?></option><?php endforeach; ?></select></div>
 <div class="col-md-2"><label class="form-label" for="gr-batch">Μηνύματα ανά εκτέλεση</label><input class="form-control" type="number" min="1" max="200" id="gr-batch" name="batch_size" value="<?php echo (int) Greetings::setting('batch_size'); ?>"></div>
 <div class="col-12"><?php echo Ui::englishFields(['greeting' => ['Salutation']]); ?></div>
</div></div></div>

<div class="card"><div class="card-header"><h2>Επιχείρηση &amp; εμφάνιση email</h2></div><div class="card-body"><div class="row g-3">
 <div class="col-md-6"><label class="form-label" for="gr-brand">Επωνυμία ({company})</label><input class="form-control" id="gr-brand" name="brand_name" value="<?php echo $e($v('brand_name')); ?>" placeholder="<?php echo $e((string) $app->get('sitename')); ?>"></div>
 <div class="col-md-6"><label class="form-label" for="gr-web">Website</label><input class="form-control" id="gr-web" name="brand_website" value="<?php echo $e($v('brand_website')); ?>"></div>
 <div class="col-md-6"><label class="form-label" for="gr-addr">Διεύθυνση</label><input class="form-control" id="gr-addr" name="brand_address" value="<?php echo $e($v('brand_address')); ?>"></div>
 <div class="col-md-3"><label class="form-label" for="gr-phone">Τηλέφωνο</label><input class="form-control" id="gr-phone" name="brand_phone" value="<?php echo $e($v('brand_phone')); ?>"></div>
 <div class="col-md-3"><label class="form-label" for="gr-bemail">Email επικοινωνίας</label><input class="form-control" type="email" id="gr-bemail" name="brand_email" value="<?php echo $e($v('brand_email')); ?>"></div>
 <div class="col-md-12"><span class="form-label d-block">Λογότυπο email</span>
  <div class="gr-card-row">
   <?php if ($logo !== ''): ?><img src="<?php echo $e($logo); ?>" alt="" style="height:44px;width:auto"><?php endif; ?>
   <div><input class="form-control mb-2" name="email_logo" value="<?php echo $e($v('email_logo')); ?>" placeholder="images/logo.png">
    <input class="form-control" type="file" name="email_logo_upload" accept="image/png,image/jpeg,image/gif" aria-label="Ανέβασμα λογοτύπου">
    <div class="form-text">PNG, JPG ή GIF (τα προγράμματα email δεν δείχνουν SVG), έως 1 MB. Εμφανίζεται πάνω δεξιά, ύψος 44 px. Χωρίς λογότυπο εμφανίζεται η επωνυμία.</div></div>
  </div></div>
 <div class="col-md-3"><label class="form-label" for="gr-accent">Χρώμα (γραμμή, σύνδεσμοι)</label><input class="form-control form-control-color" type="color" id="gr-accent" name="accent_color" value="<?php echo $e($colors['accent']); ?>"></div>
 <div class="col-md-3"><label class="form-label" for="gr-secondary">Γράμματα επικεφαλίδων πινάκων</label><input class="form-control form-control-color" type="color" id="gr-secondary" name="secondary_color" value="<?php echo $e($colors['secondary']); ?>"></div>
 <div class="col-md-3"><label class="form-label" for="gr-font">Γραμματοσειρά</label><?php echo Ui::select('font', array_map(static fn($f) => $f['label'], Greetings::FONTS), $s('font'), null, 'class="form-select" id="gr-font"'); ?></div>
 <div class="col-md-3"><label class="form-label" for="gr-font-ol">Γραμματοσειρά Outlook (Windows)</label><?php echo Ui::select('font_outlook', array_map(static fn($f) => $f['label'], Greetings::OUTLOOK_FONTS), $s('font_outlook'), null, 'class="form-select" id="gr-font-ol"'); ?></div>
 <div class="col-12"><label class="form-label" for="gr-footer">Υποσέλιδο</label><textarea class="form-control" id="gr-footer" name="footer" rows="4" placeholder="Κενό = επωνυμία, διεύθυνση, τηλέφωνο, email, website"><?php echo $e($v('footer')); ?></textarea></div>
</div></div></div>

<div class="card"><div class="card-header"><h2>Τραπεζικοί λογαριασμοί ({banks})</h2></div><div class="card-body">
 <p class="form-text mt-0">Προαιρετικά: εμφανίζονται όπου γράψετε <code>{banks}</code> σε δική του γραμμή στο κείμενο.</p>
 <?php foreach ($banks as $i => $b): ?>
 <div class="row g-2 mb-2">
  <div class="col-md-3"><input class="form-control" name="bank_name[]" value="<?php echo $e($b['name']); ?>" placeholder="Τράπεζα" aria-label="Τράπεζα <?php echo $i + 1; ?>"></div>
  <div class="col-md-5"><input class="form-control font-monospace" name="bank_iban[]" value="<?php echo $e($b['iban']); ?>" placeholder="IBAN" aria-label="IBAN <?php echo $i + 1; ?>"></div>
  <div class="col-md-4"><input class="form-control" name="bank_beneficiary[]" value="<?php echo $e($b['beneficiary']); ?>" placeholder="Δικαιούχος" aria-label="Δικαιούχος <?php echo $i + 1; ?>"></div>
 </div>
 <?php endforeach; ?>
</div></div>

<div class="gr-actions mb-4">
 <button class="btn btn-success" type="submit" name="task" value="settings.save">Αποθήκευση ρυθμίσεων</button>
</div>
<input type="hidden" name="after" value="">
<?php echo HTMLHelper::_('form.token'); ?>
</form>
</div>
