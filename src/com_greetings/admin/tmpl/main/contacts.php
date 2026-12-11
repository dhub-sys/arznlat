<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$f = $this->filters;
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<form method="get" action="index.php" class="card"><div class="card-body gr-actions">
 <input type="hidden" name="option" value="com_greetings"><input type="hidden" name="view" value="contacts">
 <input class="form-control w-auto" type="search" name="q" value="<?php echo $e($f['search']); ?>" placeholder="Αναζήτηση ονόματος, εταιρείας, email">
 <?php echo Ui::select('status', Greetings::CONTACT_STATUSES, $f['status'], 'Όλες οι καταστάσεις', 'class="form-select w-auto"'); ?>
 <?php echo Ui::select('group', array_combine(array_keys($this->groups), array_keys($this->groups)) ?: [], $f['group'], 'Όλες οι ομάδες', 'class="form-select w-auto"'); ?>
 <?php echo Ui::select('lang', ['el' => 'Ελληνικά', 'en' => 'English'], $f['lang'], 'Όλες οι γλώσσες', 'class="form-select w-auto"'); ?>
 <?php echo Ui::select('unsubscribed', ['1' => 'Διαγραμμένες από ενημερώσεις'], $f['unsubscribed'], 'Εγγεγραμμένες & μη', 'class="form-select w-auto"'); ?>
 <button class="btn btn-primary" type="submit">Φίλτρο</button>
 <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=contacts'); ?>">Καθαρισμός</a>
 <span class="ms-auto"><a class="btn btn-success" href="<?php echo Ui::url('view=contact'); ?>">＋ Νέα επαφή</a></span>
</div></form>

<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm">
<div class="card"><div class="card-body">
 <div class="table-responsive"><table class="table table-striped align-middle">
  <thead><tr><th class="w-1"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.gr-cid').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Επιλογή όλων"></th>
   <th>Όνομα / εταιρεία</th><th>Email</th><th>Ομάδες</th><th>Ονομαστική εορτή</th><th>Γλώσσα</th><th>Κατάσταση</th></tr></thead>
  <tbody>
  <?php foreach ($this->rows as $c): ?>
   <tr>
    <td><input type="checkbox" class="form-check-input gr-cid" name="cid[]" value="<?php echo (int) $c->id; ?>" aria-label="Επιλογή"></td>
    <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $c->id); ?>"><strong><?php echo $e(trim((string) $c->name) !== '' ? $c->name : ($c->company ?: $c->email)); ?></strong></a><?php if (trim((string) $c->name) !== '' && trim((string) $c->company) !== ''): ?><br><small class="text-muted"><?php echo $e($c->company); ?></small><?php endif; ?></td>
    <td><?php echo $e($c->email); ?></td>
    <td><?php foreach (Greetings::contactGroups($c) as $g): ?><span class="gr-tag"><?php echo $e($g); ?></span><?php endforeach; ?></td>
    <td><?php echo $e(Greetings::namedayLabel((string) $c->nameday)); ?></td>
    <td><?php echo $c->lang === 'en' ? '🇬🇧 EN' : 'EL'; ?></td>
    <td><?php echo Ui::status($c->status, Greetings::CONTACT_STATUSES); ?><?php if ($c->unsubscribed_at): ?> <span class="badge bg-secondary" title="<?php echo $e(Greetings::datetimeGr($c->unsubscribed_at)); ?>">Διαγράφηκε από ενημερώσεις</span><?php endif; ?></td>
   </tr>
  <?php endforeach; ?>
  <?php if (!$this->rows): ?><tr><td colspan="7" class="text-muted">Δεν βρέθηκαν επαφές.</td></tr><?php endif; ?>
  </tbody>
 </table></div>
 <div class="gr-actions">
  <span class="text-muted"><?php echo count($this->rows); ?> επαφές</span>
  <button type="submit" name="task" value="contact.delete" class="btn btn-sm btn-outline-danger ms-auto" onclick="if(!document.querySelector('.gr-cid:checked')){alert('Επιλέξτε επαφές.');return false;}return confirm('Διαγραφή των επιλεγμένων επαφών και του ιστορικού τους;');">Διαγραφή επιλεγμένων</button>
 </div>
</div></div>
<?php echo HTMLHelper::_('form.token'); ?>
</form>

<div class="row">
 <div class="col-lg-7">
  <div class="card"><div class="card-header"><h2>Εισαγωγή από Excel / CSV</h2></div><div class="card-body">
   <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" enctype="multipart/form-data" class="gr-actions">
    <input class="form-control w-auto" type="file" name="sheet" accept=".xlsx,.csv" required>
    <button class="btn btn-primary" type="submit" name="task" value="contact.import">Εισαγωγή</button>
    <?php echo HTMLHelper::_('form.token'); ?>
   </form>
   <p class="form-text">Μία γραμμή ανά επαφή: Email (υποχρεωτικό), Ονοματεπώνυμο, Εταιρεία, Προσφώνηση, Ονομαστική εορτή (π.χ. 23/04), Ομάδες (με κόμμα), Γλώσσα, Κατάσταση. Υπάρχουσες επαφές (ίδιο email) ενημερώνονται.</p>
   <a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::taskUrl('contact.template'); ?>">Πρότυπο Excel</a>
   <a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::taskUrl('contact.export'); ?>">Εξαγωγή όλων σε Excel</a>
  </div></div>
 </div>
 <?php if ($this->dashboardAvailable): ?>
 <div class="col-lg-5">
  <div class="card"><div class="card-header"><h2>Μεταφορά από το Dashboard</h2></div><div class="card-body">
   <p>Βρέθηκε εγκατάσταση του Dashboard (com_supportplans). Οι πελάτες του γίνονται επαφές εδώ, με προσφώνηση, ονομαστική εορτή, γλώσσα και διαγραφή από ενημερώσεις. Οι ενεργές υπηρεσίες τους γίνονται ομάδες (π.χ. «Web Hosting»), ώστε να στέλνετε σε όσους έχουν συγκεκριμένη υπηρεσία.</p>
   <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" onsubmit="return confirm('Μεταφορά των πελατών του Dashboard; Οι υπάρχουσες επαφές με ίδιο email συμπληρώνονται, δεν διπλασιάζονται.');">
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="with_settings" value="1" id="gr-with-settings" checked><label class="form-check-label" for="gr-with-settings">Αντιγραφή και των ρυθμίσεων ευχών (αποστολέας, μήνυμα εορτής, χρώματα, επωνυμία, τράπεζες)</label></div>
    <button class="btn btn-outline-primary" type="submit" name="task" value="contact.importDashboard">Μεταφορά από Dashboard</button>
    <?php echo HTMLHelper::_('form.token'); ?>
   </form>
  </div></div>
 </div>
 <?php endif; ?>
</div>
</div>
