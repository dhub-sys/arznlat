<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$c = $this->selected;
$v = static fn($k, $d = '') => $c ? (string) ($c->$k ?? $d) : $d;
$nd = $v('nameday');
$ndMov = isset(Greetings::MOVABLE_NAMEDAYS[$nd]) ? $nd : '';
[$ndM, $ndD] = preg_match('/^(\d{2})-(\d{2})$/', $nd, $m) ? [(int) $m[1], (int) $m[2]] : [0, 0];
?>
<?php echo $this->loadTemplate('top'); ?>
<div class="sp-standalone-actions sp-offer-actions">
 <button type="button" class="btn btn-primary" onclick="spSubmit('contact.save')">Αποθήκευση</button>
 <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('adminForm').after.value='new';spSubmit('contact.save')">Αποθήκευση &amp; νέα</button>
 <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=contacts'); ?>">Κλείσιμο</a>
 <?php if ($c): ?><?php echo Ui::button('contact.delete', ['id' => $c->id], 'Διαγραφή επαφής', 'Οριστική διαγραφή της επαφής; Το ιστορικό των μηνυμάτων που της στάλθηκαν διατηρείται.', 'btn btn-outline-danger'); ?><?php endif; ?>
</div>
<?php if ($c): ?>
<section class="sp-cc-head">
 <div class="sp-cc-id">
  <div>
   <span class="sp-eyebrow">Καρτέλα επαφής</span>
   <h1><?php echo $e(trim((string) $c->name) !== '' ? $c->name : Greetings::contactLabel($c)); ?></h1>
   <div class="sp-cc-meta">
    <?php if (trim((string) $c->company) !== '' && trim((string) $c->name) !== ''): ?><span><?php echo $e($c->company); ?></span><?php endif; ?>
    <a href="mailto:<?php echo $e($c->email); ?>"><?php echo $e($c->email); ?></a>
    <?php echo $c->status === 'active' ? '<span class="sp-offer-status is-accepted">Ενεργή</span>' : '<span class="sp-offer-status is-rejected">Ανενεργή</span>'; ?>
    <?php if ($c->unsubscribed_at): ?><span class="sp-offer-status">Εκτός ενημερώσεων</span><?php endif; ?>
    <?php if ($nd !== ''): ?><span>Γιορτάζει: <?php echo $e(Greetings::namedayLabel($nd)); ?></span><?php endif; ?>
   </div>
  </div>
 </div>
</section>
<?php else: ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Νέα επαφή</h1><p>Η προσφώνηση και η ονομαστική εορτή χρησιμοποιούνται στις ευχές και στις αποστολές.</p></div>
</section>
<?php endif; ?>
<form action="<?php echo $e(Ui::url('', false)); ?>" method="post" id="adminForm" name="adminForm">
 <div class="sp-card">
  <h2><?php echo $c ? 'Στοιχεία επαφής' : 'Στοιχεία'; ?></h2>
  <div class="sp-grid">
   <label>Ονοματεπώνυμο<input name="name" value="<?php echo $e($v('name')); ?>"></label>
   <label>Εταιρεία<input name="company" value="<?php echo $e($v('company')); ?>"></label>
   <label>Email *<input type="email" name="email" required value="<?php echo $e($v('email')); ?>"></label>
   <label>Κατάσταση<?php echo Ui::select('status', Greetings::CONTACT_STATUSES, $v('status', 'active')); ?></label>
   <div class="sp-wide sp-check-row"><label class="sp-check"><input type="checkbox" name="lang_en" value="1"<?php echo ($c ? $v('lang') : Greetings::defaultLang()) === 'en' ? ' checked' : ''; ?>> 🇬🇧 Επικοινωνία στα αγγλικά</label><small class="sp-n-help">Οι ευχές ονομαστικής εορτής στέλνονται στα αγγλικά (τα αγγλικά κείμενα ορίζονται στις Ρυθμίσεις ευχών, στις ενότητες «English»). Στις αποστολές στέλνεται το αγγλικό κείμενο, αν έχει συμπληρωθεί. Γράψτε και την προσφώνηση στα αγγλικά, π.χ. Dear Mr Smith.</small></div>
   <label class="sp-wide">Προσφώνηση στα email<input name="salutation" maxlength="190" value="<?php echo $e($v('salutation')); ?>" placeholder="<?php echo $e((string) Greetings::setting('greeting')); ?> — π.χ. Αγαπητέ κύριε Δημητρίου"><small class="sp-n-help">Χωρίς κόμμα. Αν μείνει κενό, χρησιμοποιείται η γενική προσφώνηση των Ρυθμίσεων ευχών.</small></label>
   <label class="sp-wide">Ομάδες<input name="group_names" list="gr-group-list" value="<?php echo $e(implode(', ', $c ? Greetings::contactGroups($c) : [])); ?>" placeholder="π.χ. Πελάτες, Συνεργάτες, VIP">
    <small class="sp-n-help">Χωρισμένες με κόμμα. Στις αποστολές μπορείτε να επιλέξετε παραλήπτες ανά ομάδα.<?php if ($this->groups): ?> Υπάρχουσες: <?php echo $e(implode(', ', array_keys($this->groups))); ?>.<?php endif; ?></small></label>
   <datalist id="gr-group-list"><?php foreach (array_keys($this->groups) as $g): ?><option value="<?php echo $e($g); ?>"><?php endforeach; ?></datalist>
   <label class="sp-wide">Επιπλέον παραλήπτες αποστολών<textarea name="greeting_emails" rows="2" placeholder="synergatis@example.gr, allos@example.gr"><?php echo $e($v('greeting_emails')); ?></textarea>
    <small class="sp-n-help">Συνεργάτες της επαφής (π.χ. άλλα άτομα της ίδιας εταιρείας) που θέλετε να λαμβάνουν τις <b>μαζικές αποστολές</b>. Χωρίστε τα email με κόμμα. Ο καθένας παίρνει δικό του μήνυμα με τη γενική προσφώνηση. Δεν λαμβάνουν ευχές ονομαστικής εορτής.</small></label>
   <div class="sp-wide sp-field sp-n-nameday">
    <span class="sp-field-label">Ονομαστική εορτή</span>
    <div class="sp-n-when">
     <select name="nd_day" aria-label="Ημέρα"><option value="0">Ημέρα</option><?php for ($i = 1; $i <= 31; $i++): ?><option value="<?php echo $i; ?>"<?php echo $ndD === $i ? ' selected' : ''; ?>><?php echo $i; ?></option><?php endfor; ?></select>
     <select name="nd_month" aria-label="Μήνας"><option value="0">Μήνας</option><?php foreach (Greetings::MONTHS_GEN as $i => $mn): ?><option value="<?php echo $i; ?>"<?php echo $ndM === $i ? ' selected' : ''; ?>><?php echo $e($mn); ?></option><?php endforeach; ?></select>
     <span class="sp-n-or">ή κινητή εορτή</span>
     <select name="nd_movable" aria-label="Κινητή εορτή"><option value="">—</option><?php foreach (Greetings::MOVABLE_NAMEDAYS as $key => [$label]): ?><option value="<?php echo $e($key); ?>"<?php echo $ndMov === $key ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php endforeach; ?></select>
    </div>
    <small class="sp-n-help"><?php if ($nd !== ''): ?>Φέτος: <b><?php echo $e(Greetings::dateGr(Greetings::namedayDate($nd, (int) substr(Greetings::today(), 0, 4)))); ?></b>. <?php endif; ?>Την ημέρα της γιορτής στέλνεται αυτόματα το μήνυμα ευχών (Ρυθμίσεις ευχών), στην ώρα αποστολής. Αφήστε κενό για να μη σταλεί. Οι κινητές εορτές υπολογίζονται από το Πάσχα κάθε χρονιάς.</small>
   </div>
   <label class="sp-wide">Σημειώσεις<textarea name="notes" rows="3"><?php echo $e($v('notes')); ?></textarea></label>
  </div>
  <p class="sp-foot">Σε ανενεργές επαφές δεν αποστέλλεται κανένα μήνυμα.</p>
 </div>
 <input type="hidden" name="id" value="<?php echo (int) ($c->id ?? 0); ?>"><input type="hidden" name="after" value=""><input type="hidden" name="task" value="contact.save">
 <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php if ($c): ?>
<div class="sp-card">
  <h2>Ενημερωτικά μηνύματα</h2>
  <p><?php if ($c->unsubscribed_at): ?>
    <span class="sp-offer-status">Διαγράφηκε στις <?php echo $e(Greetings::datetimeGr($c->unsubscribed_at)); ?></span>
    <?php echo Ui::button('contact.unsubscribe', ['id' => $c->id, 'value' => 0], 'Επανεγγραφή', 'Επανεγγραφή μόνο αν η επαφή το ζήτησε. Συνέχεια;', 'btn btn-sm btn-outline-secondary'); ?>
  <?php else: ?>
    <span class="sp-offer-status is-accepted">Λαμβάνει</span>
    <?php echo Ui::button('contact.unsubscribe', ['id' => $c->id, 'value' => 1], 'Διαγραφή από ενημερώσεις', 'Η επαφή δεν θα λαμβάνει πλέον ευχές και αποστολές. Συνέχεια;', 'btn btn-sm btn-outline-secondary'); ?>
  <?php endif; ?>
  <?php if ($nd !== '' && $this->canAdmin): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=settings&preview=nameday&contact=' . (int) $c->id); ?>#sp-nameday-template">Προεπισκόπηση ευχών εορτής</a><?php endif; ?></p>
  <p class="sp-n-help">Η διαγραφή ισχύει για τις ευχές ονομαστικής εορτής και τις μαζικές αποστολές. Κάθε email έχει σύνδεσμο με τον οποίο ο παραλήπτης διαγράφεται μόνος του.</p>
</div>
<div class="sp-card">
  <div class="sp-title-row"><h2>Μηνύματα</h2><a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::url('view=messages&contact_id=' . (int) $c->id); ?>">Όλα</a></div>
  <?php echo $this->loadTemplate('logtable'); ?>
</div>
<?php endif; ?>
<?php echo $this->loadTemplate('bottom'); ?>
