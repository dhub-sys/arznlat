<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$p = Greetings::params();
$v = static fn($k) => (string) $p->get($k, '');
$s = static fn($k) => (string) Greetings::setting($k);
[$fromName, $fromEmail] = Greetings::senderOf();
$colors = Greetings::brandColors();
$bc = static function (string $k): string { $x = strtolower(trim((string) Greetings::setting($k))); return preg_match('/^#[0-9a-f]{6}$/', $x) ? $x : (string) Greetings::defaults()[$k]; };
$use3 = preg_match('/^#[0-9a-f]{6}$/i', trim($s('banner_bg3'))) === 1;
$grad = (int) Greetings::setting('banner_gradient') === 1;
$logo = Greetings::emailLogoUrl();
$siteName = (string) Factory::getApplication()->get('sitename');
?>
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Ρυθμίσεις ευχών &amp; αποστολής</h1><p>Αποστολέας και ρυθμός των αποστολών, μήνυμα ονομαστικής εορτής, χρώματα του πλαισίου «Χρόνια Πολλά!» και εμφάνιση των email.</p></div>
</section>
<div class="sp-standalone-actions sp-offer-actions">
 <button type="button" class="btn btn-primary" onclick="spSubmit('settings.save')">Αποθήκευση</button>
 <a class="btn btn-outline-secondary" href="<?php echo $e(Ui::optionsUrl()); ?>">Προχωρημένες επιλογές</a>
</div>
<form action="<?php echo $e(Ui::url('', false)); ?>" method="post" id="adminForm" name="adminForm" enctype="multipart/form-data">
 <div class="sp-card" id="sp-greeting-sender">
  <h2>Αποστολέας ευχών &amp; αποστολών</h2>
  <div class="sp-grid">
   <label>Όνομα αποστολέα<input name="from_name" value="<?php echo $e($v('from_name')); ?>" placeholder="<?php echo $e(Greetings::brandName()); ?>"></label>
   <label>Email αποστολέα<input type="email" name="from_email" value="<?php echo $e($v('from_email')); ?>" placeholder="π.χ. info@<?php echo $e(preg_replace('/^.*@/', '', $fromEmail) ?: 'example.gr'); ?>"></label>
   <label>Απαντήσεις (Reply-To)<input type="email" name="reply_to" value="<?php echo $e($v('reply_to')); ?>" placeholder="προαιρετικό"></label>
  </div>
  <div class="sp-grid">
   <label>Δοκιμαστικά προς<input name="test_email" value="<?php echo $e($s('test_email')); ?>" placeholder="<?php echo $e((string) Factory::getApplication()->getIdentity()->email); ?>"><small class="sp-n-help">Όλα τα δοκιμαστικά (κουμπιά «Δοκιμαστικό email»). Κενό = το email του λογαριασμού σας στο Joomla. Πολλά email: χωρίστε με κόμμα.</small></label>
   <label>Ειδοποίηση για διαγραφές<input name="unsub_notify" value="<?php echo $e($s('unsub_notify')); ?>" placeholder="π.χ. info@<?php echo $e(preg_replace('/^.*@/', '', $fromEmail) ?: 'example.gr'); ?>"><small class="sp-n-help">Λαμβάνει email κάθε φορά που κάποιος πατά «Διαγραφή από τις ενημερώσεις». Κενό = καμία ειδοποίηση.</small></label>
  </div>
  <p class="sp-n-help">Ισχύει για τις ευχές ονομαστικής εορτής, τις μαζικές αποστολές και τα δοκιμαστικά τους. Αν μείνει κενό, χρησιμοποιείται ο αποστολέας του Joomla (Σύστημα → Γενικές ρυθμίσεις → Διακομιστής). Τώρα φεύγουν από: <b><?php echo $e($fromName . ' <' . $fromEmail . '>'); ?></b>. Το email πρέπει να επιτρέπεται από τον SMTP server σας (ίδιο domain, SPF/DKIM).</p>
  <div class="sp-n-actions"><button type="button" class="btn btn-sm btn-outline-secondary" onclick="spSubmit('connection.test')">Δοκιμαστικό email</button></div>
 </div>
 <div class="sp-card" id="sp-default-lang">
  <h2>Προεπιλεγμένη γλώσσα</h2>
  <div class="sp-grid">
   <label>Γλώσσα<?php echo Ui::select('default_lang', ['el' => '🇬🇷 Ελληνικά', 'en' => '🇬🇧 English'], Greetings::defaultLang()); ?></label>
   <div class="sp-wide sp-check-row"><label class="sp-check"><input type="checkbox" name="lang_all" value="1"> Αλλαγή και όλων των υπαρχουσών επαφών σε αυτή τη γλώσσα</label></div>
  </div>
  <p class="sp-n-help">Με <b>English</b>: οι νέες επαφές (και όσες εισάγονται από Excel χωρίς γλώσσα) είναι αγγλόφωνες, και στη νέα αποστολή το αγγλικό κείμενο είναι το κύριο, με τα ελληνικά προαιρετικά από κάτω. Οι αγγλόφωνες επαφές λαμβάνουν και την προσφώνηση, τον σύνδεσμο διαγραφής και τις ευχές εορτής στα αγγλικά. Μια αποστολή γραμμένη μόνο σε μία γλώσσα στέλνεται σε όλους σε αυτή τη γλώσσα. Η γλώσσα κάθε επαφής αλλάζει και από την καρτέλα της («Επικοινωνία στα αγγλικά»).</p>
 </div>
 <div class="sp-card" id="sp-bulk-rate">
  <h2>Ρυθμός μαζικών αποστολών</h2>
  <div class="sp-grid">
   <label>Μηνύματα<input type="number" min="0" max="1000" name="bulk_rate_count" value="<?php echo (int) Greetings::setting('bulk_rate_count'); ?>"></label>
   <label>ανά (λεπτά)<input type="number" min="1" max="1440" name="bulk_rate_minutes" value="<?php echo max(1, (int) Greetings::setting('bulk_rate_minutes')); ?>"></label>
   <label>Αποστολή από<input type="time" name="bulk_hours_from" value="<?php echo $e(Greetings::setting('bulk_hours_from')); ?>"></label>
   <label>έως<input type="time" name="bulk_hours_to" value="<?php echo $e(Greetings::setting('bulk_hours_to')); ?>"></label>
   <label>Ώρα ευχών εορτής<input type="time" name="send_time" value="<?php echo $e(Greetings::sendTimeLabel() ?: '09:30'); ?>"></label>
  </div>
  <p class="sp-n-help">Πόσα μηνύματα των μαζικών αποστολών φεύγουν το πολύ μέσα στα λεπτά που ορίζετε, π.χ. <b>30 ανά 60</b>. Τα μηνύματα μοιράζονται ομοιόμορφα (30 ανά 60 = περίπου 1 κάθε 2 λεπτά), όχι όλα μαζί. Οι ευχές ονομαστικής εορτής και τα δοκιμαστικά δεν επηρεάζονται και φεύγουν πρώτα. <b>0 = χωρίς όριο</b> (<?php echo (int) Greetings::setting('batch_size'); ?> ανά εκτέλεση της εργασίας).
  <b>Ώρες αποστολής</b>: οι μαζικές αποστολές φεύγουν μόνο μέσα στο ωράριο αυτό (π.χ. 08:00 έως 21:00)· εκτός ωραρίου η ουρά σταματά και συνεχίζει αυτόματα την επόμενη ημέρα από την ώρα έναρξης. Κενά = όλο το 24ωρο.
  <?php if (Greetings::bulkRate()): ?>Με τις ρυθμίσεις αυτές, 1200 παραλήπτες που ξεκινούν τώρα θέλουν <?php echo $e(Greetings::bulkDuration(1200)); ?>.<?php endif; ?> Οι ευχές εορτής στέλνονται από την ώρα αυτή και μετά (<?php echo $e(Greetings::tz()->getName()); ?>).</p>
 </div>
 <div class="sp-card" id="sp-nameday-template">
  <h2>Πρότυπο: Ευχές ονομαστικής εορτής</h2>
  <label class="sp-check"><input type="hidden" name="nameday_enabled" value="0"><input type="checkbox" name="nameday_enabled" value="1"<?php echo (int) Greetings::setting('nameday_enabled') ? ' checked' : ''; ?>> Αυτόματη αποστολή ευχών την ημέρα της ονομαστικής εορτής της επαφής (στην ώρα αποστολής)</label>
  <div class="sp-grid">
   <label class="sp-wide">Θέμα<input name="nameday_subject" value="<?php echo $e($s('nameday_subject')); ?>"></label>
   <div class="sp-wide sp-field"><span class="sp-field-label">Κείμενο</span><textarea name="nameday_body" rows="8" data-sp-editor><?php echo $e($s('nameday_body')); ?></textarea></div>
   <?php echo Ui::englishFields(['nameday_subject' => ['Θέμα'], 'nameday_body' => ['Κείμενο', 'editor', 8]], 'Το πανό «Χρόνια Πολλά!» γίνεται αυτόματα «Happy Name Day!».'); ?>
   <div class="sp-wide sp-field sp-n-card">
    <span class="sp-field-label">Κάρτα (προαιρετικά)</span>
    <div class="sp-n-card-row">
     <?php if ($s('nameday_image') !== ''): ?><img src="<?php echo $e(Greetings::absUrl($s('nameday_image'))); ?>" alt=""><?php endif; ?>
     <div><input name="nameday_image" value="<?php echo $e($s('nameday_image')); ?>" placeholder="images/greetings/cards/xronia-polla.jpg ή URL">
      <label class="sp-n-upload">ή ανεβάστε εικόνα <input type="file" name="nameday_upload" accept="image/png,image/jpeg,image/gif"></label>
      <small class="sp-n-help">Εμφανίζεται σε όλο το πλάτος του email πάνω από το κείμενο. Για αφαίρεση αδειάστε το πεδίο.</small></div>
    </div>
   </div>
  </div>
  <p class="sp-n-help">Μεταβλητές: <code>{banner}</code> (χρωματιστό πλαίσιο «Χρόνια Πολλά!» με emojis, σε δική του γραμμή) <code>{greeting}</code> <code>{client_name}</code> <code>{client_company}</code> <code>{company}</code>. Emojis μπορείτε να γράψετε απευθείας στο κείμενο (Windows: <kbd>Win</kbd>+<kbd>.</kbd>, Mac: <kbd>Ctrl</kbd>+<kbd>⌘</kbd>+<kbd>Space</kbd>). Η ημερομηνία ορίζεται στην καρτέλα κάθε επαφής· στέλνεται μία φορά τον χρόνο και όχι σε όσους έχουν διαγραφεί από τις ενημερώσεις.</p>
  <fieldset class="sp-n-banner<?php echo $grad ? '' : ' is-solid'; ?>" id="sp-n-banner">
   <legend>Χρώματα πλαισίου <code>{banner}</code></legend>
   <div class="sp-n-banner-grid">
    <div class="sp-n-banner-fields">
     <label class="sp-check"><input type="hidden" name="banner_gradient" value="0"><input type="checkbox" name="banner_gradient" value="1" data-b="grad"<?php echo $grad ? ' checked' : ''; ?>> Διαβάθμιση (gradient)</label>
     <div class="sp-n-colors">
      <label><span class="sp-n-solid-only">Φόντο</span><span class="sp-n-grad-only">Χρώμα 1</span><input type="color" name="banner_bg1" data-b="bg1" value="<?php echo $e($bc('banner_bg1')); ?>"></label>
      <label class="sp-n-grad-only">Χρώμα 2<input type="color" name="banner_bg2" data-b="bg2" value="<?php echo $e($bc('banner_bg2')); ?>"></label>
      <label class="sp-n-grad-only"><span><input type="checkbox" name="banner_use3" value="1" data-b="use3"<?php echo $use3 ? ' checked' : ''; ?>> Χρώμα 3</span><input type="color" name="banner_bg3" data-b="bg3" value="<?php echo $e($use3 ? strtolower(trim($s('banner_bg3'))) : '#ffc93c'); ?>"></label>
      <label>Γράμματα<input type="color" name="banner_text" data-b="text" value="<?php echo $e($bc('banner_text')); ?>"></label>
     </div>
     <button type="button" class="btn btn-sm btn-outline-secondary" data-b="reset">Επαναφορά αρχικών χρωμάτων</button>
    </div>
    <div class="sp-n-banner-demo" data-b="demo"><div>🎈🎉🎂🎁🎊</div><strong>Χρόνια Πολλά!</strong><span>Χαρούμενη γιορτή, γεμάτη χαμόγελα! 🌟</span></div>
   </div>
   <small class="sp-n-help">Στο Outlook για Windows η διαβάθμιση εμφανίζεται ως ένα χρώμα (το μεσαίο). Διαλέξτε γράμματα με αρκετή αντίθεση ώστε να διαβάζονται.</small>
  </fieldset>
  <script>(function(){var r=document.getElementById('sp-n-banner');if(!r)return;var q=function(k){return r.querySelector('[data-b="'+k+'"]');};
  var paint=function(){var g=q('grad').checked,u=q('use3').checked;r.classList.toggle('is-solid',!g);q('bg3').disabled=!u;
   var bg=g?'linear-gradient(135deg,'+q('bg1').value+' 0%,'+q('bg2').value+(u?' 55%,'+q('bg3').value+' 100%':' 100%')+')':q('bg1').value;
   var d=q('demo');d.style.background=bg;d.style.color=q('text').value;};
  r.addEventListener('input',paint);r.addEventListener('change',paint);
  q('reset').addEventListener('click',function(){q('grad').checked=true;q('use3').checked=true;q('bg1').value='#ff5f8f';q('bg2').value='#ff9a3c';q('bg3').value='#ffc93c';q('text').value='#ffffff';paint();});
  paint();})();</script>
  <div class="sp-n-actions">
   <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('adminForm').after.value='nameday_preview';spSubmit('settings.save')">Αποθήκευση &amp; προεπισκόπηση</button>
   <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('adminForm').after.value='nameday_test';spSubmit('settings.save')">Αποθήκευση &amp; δοκιμαστικό email</button>
  </div>
  <?php if ($this->preview): ?>
  <div class="sp-n-nameday-preview"><p class="sp-n-help">Όπως θα τη λάβει ο επόμενος που γιορτάζει (αποθηκευμένο κείμενο).</p><dl class="sp-n-meta"><dt>Προς</dt><dd><?php echo $e($this->preview['to']); ?></dd><dt>Θέμα</dt><dd><?php echo $e($this->preview['subject']); ?></dd></dl>
  <?php echo Ui::preview($this->preview['body']); ?>
  <?php if ($this->previewEn): ?><details class="sp-n-en"><summary>🇬🇧 Προεπισκόπηση στα αγγλικά — <?php echo $e($this->previewEn['subject']); ?></summary><?php echo Ui::preview($this->previewEn['body']); ?></details><?php endif; ?></div>
  <?php endif; ?>
 </div>
 <div class="sp-card" id="sp-greeting">
  <h2>Προσφώνηση</h2>
  <div class="sp-grid">
   <label class="sp-wide">Γενική προσφώνηση<input name="greeting" value="<?php echo $e($s('greeting')); ?>"><small class="sp-n-help">Το <code>{greeting}</code> όταν η επαφή δεν έχει δική της προσφώνηση. Χωρίς κόμμα.</small></label>
   <?php echo Ui::englishFields(['greeting' => ['Salutation']]); ?>
  </div>
 </div>
 <div class="sp-card" id="sp-brand">
  <h2>Επιχείρηση &amp; εμφάνιση email</h2>
  <div class="sp-grid">
   <label>Επωνυμία (<code>{company}</code>)<input name="brand_name" value="<?php echo $e($v('brand_name')); ?>" placeholder="<?php echo $e($siteName); ?>"></label>
   <label>Website<input name="brand_website" value="<?php echo $e($v('brand_website')); ?>"></label>
   <label>Διεύθυνση<input name="brand_address" value="<?php echo $e($v('brand_address')); ?>"></label>
   <label>Τηλέφωνο<input name="brand_phone" value="<?php echo $e($v('brand_phone')); ?>"></label>
   <label>Email επικοινωνίας<input type="email" name="brand_email" value="<?php echo $e($v('brand_email')); ?>"></label>
   <div class="sp-wide sp-field sp-n-card">
    <span class="sp-field-label">Λογότυπο email</span>
    <div class="sp-n-card-row">
     <?php if ($logo !== ''): ?><img src="<?php echo $e($logo); ?>" alt="" style="height:44px;width:auto"><?php endif; ?>
     <div><input name="email_logo" value="<?php echo $e($v('email_logo')); ?>" placeholder="images/logo.png">
      <label class="sp-n-upload">ή ανεβάστε εικόνα <input type="file" name="email_logo_upload" accept="image/png,image/jpeg,image/gif"></label>
      <small class="sp-n-help">PNG, JPG ή GIF (τα προγράμματα email δεν δείχνουν SVG), έως 1 MB. Εμφανίζεται πάνω δεξιά, ύψος 44 px. Χωρίς λογότυπο εμφανίζεται η επωνυμία.</small></div>
    </div>
   </div>
   <label class="sp-wide">Πάνω μέρος του email<?php echo Ui::select('email_header', ['show' => 'Λογότυπο (ή επωνυμία, αν δεν υπάρχει λογότυπο) με χρωματιστή γραμμή', 'line' => 'Μόνο η χρωματιστή γραμμή, χωρίς λογότυπο / επωνυμία', 'none' => 'Τίποτα: το email ξεκινά κατευθείαν από την κάρτα ή το κείμενο'], (string) Greetings::setting('email_header') ?: 'show'); ?><small class="sp-n-help">Ισχύει για όλα τα μηνύματα: αποστολές, ευχές εορτής και δοκιμαστικά. Με «Αποθήκευση» και ένα δοκιμαστικό email βλέπετε το αποτέλεσμα.</small></label>
   <label>Χρώμα (γραμμή, σύνδεσμοι)<input type="color" name="accent_color" value="<?php echo $e($colors['accent']); ?>"></label>
   <label>Γράμματα επικεφαλίδων<input type="color" name="secondary_color" value="<?php echo $e($colors['secondary']); ?>"></label>
   <label>Γραμματοσειρά<?php echo Ui::select('font', array_map(static fn($f) => $f['label'], Greetings::FONTS), $s('font')); ?></label>
   <label>Γραμματοσειρά Outlook (Windows)<?php echo Ui::select('font_outlook', array_map(static fn($f) => $f['label'], Greetings::OUTLOOK_FONTS), $s('font_outlook')); ?></label>
   <label class="sp-wide">Υποσέλιδο<textarea name="footer" rows="4" placeholder="Κενό = επωνυμία, διεύθυνση, τηλέφωνο, email, website"><?php echo $e($v('footer')); ?></textarea></label>
  </div>
 </div>
 <input type="hidden" name="after" value=""><input type="hidden" name="task" value="settings.save">
 <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php echo $this->loadTemplate('bottom'); ?>
