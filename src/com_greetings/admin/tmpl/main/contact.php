<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$c = $this->selected;
$v = static fn($k) => (string) ($c->$k ?? '');
$nd = $v('nameday');
$ndMov = isset(Greetings::MOVABLE_NAMEDAYS[$nd]) ? $nd : '';
[$ndM, $ndD] = preg_match('/^(\d{2})-(\d{2})$/', $nd, $m) ? [(int) $m[1], (int) $m[2]] : [0, 0];
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm" class="form-validate">
<div class="card"><div class="card-header"><h2><?php echo $c ? $e(Greetings::contactLabel($c)) : 'Νέα επαφή'; ?></h2></div><div class="card-body">
 <div class="row g-3">
  <div class="col-md-6"><label class="form-label" for="gr-name">Ονοματεπώνυμο</label><input class="form-control" id="gr-name" name="name" value="<?php echo $e($v('name')); ?>"></div>
  <div class="col-md-6"><label class="form-label" for="gr-company">Εταιρεία</label><input class="form-control" id="gr-company" name="company" value="<?php echo $e($v('company')); ?>"></div>
  <div class="col-md-6"><label class="form-label" for="gr-email">Email *</label><input class="form-control" type="email" id="gr-email" name="email" required value="<?php echo $e($v('email')); ?>"></div>
  <div class="col-md-6"><label class="form-label" for="gr-salutation">Προσφώνηση</label><input class="form-control" id="gr-salutation" name="salutation" value="<?php echo $e($v('salutation')); ?>" placeholder="<?php echo $e((string) Greetings::setting('greeting')); ?>">
   <div class="form-text">Π.χ. «Αγαπητέ κύριε Δημητρίου», χωρίς κόμμα (μπαίνει στο {greeting}). Κενό = η γενική προσφώνηση των ρυθμίσεων.</div></div>
  <div class="col-md-12"><span class="form-label d-block">Ονομαστική εορτή</span>
   <div class="gr-when">
    <select class="form-select" name="nd_day" aria-label="Ημέρα"><option value="0">Ημέρα</option><?php for ($i = 1; $i <= 31; $i++): ?><option value="<?php echo $i; ?>"<?php echo $ndD === $i ? ' selected' : ''; ?>><?php echo $i; ?></option><?php endfor; ?></select>
    <select class="form-select" name="nd_month" aria-label="Μήνας"><option value="0">Μήνας</option><?php foreach (Greetings::MONTHS_GEN as $i => $mn): ?><option value="<?php echo $i; ?>"<?php echo $ndM === $i ? ' selected' : ''; ?>><?php echo $e($mn); ?></option><?php endforeach; ?></select>
    <span class="text-muted">ή κινητή εορτή</span>
    <select class="form-select" name="nd_movable" aria-label="Κινητή εορτή"><option value="">—</option><?php foreach (Greetings::MOVABLE_NAMEDAYS as $key => [$label]): ?><option value="<?php echo $e($key); ?>"<?php echo $ndMov === $key ? ' selected' : ''; ?>><?php echo $e($label); ?></option><?php endforeach; ?></select>
   </div>
   <div class="form-text"><?php if ($nd !== ''): ?>Φέτος: <b><?php echo $e(Greetings::dateGr(Greetings::namedayDate($nd, (int) substr(Greetings::today(), 0, 4)))); ?></b>. <?php endif; ?>Την ημέρα της γιορτής στέλνεται αυτόματα το μήνυμα ευχών, στην ώρα αποστολής. Αφήστε κενό για να μη σταλεί. Οι κινητές εορτές υπολογίζονται από το Πάσχα κάθε χρονιάς.</div>
  </div>
  <div class="col-md-6"><label class="form-label" for="gr-groups">Ομάδες</label><input class="form-control" id="gr-groups" name="group_names" list="gr-group-list" value="<?php echo $e(implode(', ', $c ? Greetings::contactGroups($c) : [])); ?>" placeholder="π.χ. Πελάτες, VIP">
   <datalist id="gr-group-list"><?php foreach (array_keys($this->groups) as $g): ?><option value="<?php echo $e($g); ?>"><?php endforeach; ?></datalist>
   <div class="form-text">Χωρισμένες με κόμμα. Στις αποστολές μπορείτε να επιλέξετε παραλήπτες ανά ομάδα.<?php if ($this->groups): ?> Υπάρχουσες: <?php echo $e(implode(', ', array_keys($this->groups))); ?>.<?php endif; ?></div></div>
  <div class="col-md-3"><label class="form-label" for="gr-status">Κατάσταση</label><?php echo Ui::select('status', Greetings::CONTACT_STATUSES, $c->status ?? 'active', null, 'class="form-select" id="gr-status"'); ?>
   <div class="form-text">Σε ανενεργές επαφές δεν στέλνεται τίποτα.</div></div>
  <div class="col-md-3 d-flex align-items-center"><div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="gr-lang" name="lang_en" value="1"<?php echo ($c->lang ?? 'el') === 'en' ? ' checked' : ''; ?>><label class="form-check-label" for="gr-lang">🇬🇧 Επικοινωνία στα αγγλικά</label></div></div>
  <div class="col-12"><label class="form-label" for="gr-extra">Επιπλέον παραλήπτες αποστολών</label><input class="form-control" id="gr-extra" name="greeting_emails" value="<?php echo $e($v('greeting_emails')); ?>" placeholder="π.χ. maria@example.gr, logistirio@example.gr">
   <div class="form-text">Προαιρετικό: συνεργάτες της ίδιας εταιρείας που δεν είναι καταχωρημένοι. Λαμβάνουν μόνο τις μαζικές αποστολές (όχι τις ευχές ονομαστικής εορτής), ο καθένας σε δικό του μήνυμα με τη γενική προσφώνηση. Χωρίστε τα email με κόμμα.</div></div>
  <div class="col-12"><label class="form-label" for="gr-notes">Σημειώσεις</label><textarea class="form-control" id="gr-notes" name="notes" rows="3"><?php echo $e($v('notes')); ?></textarea></div>
 </div>
 <div class="gr-actions mt-3">
  <button class="btn btn-success" type="submit" name="task" value="contact.save">Αποθήκευση</button>
  <button class="btn btn-outline-success" type="submit" name="task" value="contact.save" onclick="this.form.after.value='new'">Αποθήκευση &amp; νέα</button>
  <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=contacts'); ?>">Κλείσιμο</a>
 </div>
</div></div>
<input type="hidden" name="id" value="<?php echo (int) ($c->id ?? 0); ?>"><input type="hidden" name="after" value="">
<?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if ($c): ?>
<div class="card"><div class="card-header"><h2>Ενημερώσεις &amp; ευχές</h2></div><div class="card-body gr-actions">
 <?php if ($c->unsubscribed_at): ?>
  <span class="badge bg-secondary">Διαγράφηκε από τις ενημερώσεις στις <?php echo $e(Greetings::datetimeGr($c->unsubscribed_at)); ?></span>
  <?php echo Ui::button('contact.unsubscribe', ['id' => $c->id, 'value' => 0], 'Επανεγγραφή', 'Η επαφή θα λαμβάνει ξανά ευχές και αποστολές. Το έχει ζητήσει η ίδια;', 'btn btn-sm btn-outline-primary'); ?>
 <?php else: ?>
  <span>Η επαφή λαμβάνει ευχές και αποστολές.</span>
  <?php echo Ui::button('contact.unsubscribe', ['id' => $c->id, 'value' => 1], 'Διαγραφή από ενημερώσεις', 'Η επαφή δεν θα λαμβάνει πλέον ευχές και αποστολές. Συνέχεια;', 'btn btn-sm btn-outline-secondary'); ?>
 <?php endif; ?>
 <?php if ($nd !== ''): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=settings&preview=nameday&contact=' . (int) $c->id); ?>#gr-nameday">Προεπισκόπηση ευχών εορτής</a><?php endif; ?>
 <span class="ms-auto"><?php echo Ui::button('contact.delete', ['id' => $c->id], 'Διαγραφή επαφής', 'Διαγραφή της επαφής μαζί με το ιστορικό μηνυμάτων της;', 'btn btn-sm btn-outline-danger'); ?></span>
</div></div>

<div class="card"><div class="card-header d-flex justify-content-between"><h2>Τελευταία μηνύματα</h2><a href="<?php echo Ui::url('view=messages&contact_id=' . (int) $c->id); ?>">Όλα</a></div><div class="card-body">
 <?php if (!$this->messages): ?><p class="text-muted mb-0">Δεν έχουν σταλεί μηνύματα σε αυτή την επαφή.</p><?php else: ?>
 <table class="table table-sm mb-0"><tbody>
 <?php foreach ($this->messages as $m): ?>
  <tr><td class="text-nowrap"><?php echo $e(Greetings::datetimeGr($m->sent ?: $m->created)); ?></td><td><?php echo $e(Greetings::KINDS[$m->kind] ?? $m->kind); ?></td>
   <td><a href="<?php echo Ui::url('view=message&id=' . (int) $m->id); ?>"><?php echo $e($m->subject); ?></a></td><td><?php echo Ui::status($m->status, Greetings::MESSAGE_STATUSES); ?></td></tr>
 <?php endforeach; ?>
 </tbody></table>
 <?php endif; ?>
</div></div>
<?php endif; ?>
</div>
