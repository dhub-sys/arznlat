<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$f = $this->filters;
$groupNames = array_keys($this->groups);
?>
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Επαφές</h1><p>Οι παραλήπτες των ευχών και των αποστολών: στοιχεία, προσφώνηση, ονομαστική εορτή και ομάδες. Προσθέστε τις μία-μία ή όλες μαζί από Excel.</p></div>
  <a class="sp-primary-action" href="<?php echo Ui::url('view=contact'); ?>">＋ Νέα επαφή</a>
</section>
<div class="sp-card">
  <form class="sp-n-filters" method="get" action="index.php">
    <input type="hidden" name="option" value="<?php echo Greetings::OPTION; ?>"><input type="hidden" name="view" value="contacts">
    <input type="search" name="q" value="<?php echo $e($f['search']); ?>" placeholder="Όνομα, εταιρεία ή email">
    <?php echo Ui::select('status', Greetings::CONTACT_STATUSES, $f['status'], 'Όλες οι καταστάσεις'); ?>
    <?php if ($groupNames): ?><?php echo Ui::select('group', array_combine($groupNames, $groupNames), $f['group'], 'Όλες οι ομάδες'); ?><?php endif; ?>
    <?php echo Ui::select('lang', ['el' => 'Ελληνικά', 'en' => 'English'], $f['lang'], 'Όλες οι γλώσσες'); ?>
    <?php echo Ui::select('unsubscribed', ['1' => 'Διαγραμμένες από ενημερώσεις'], $f['unsubscribed'], 'Ενημερώσεις: όλες'); ?>
    <button class="btn btn-outline-secondary">Φιλτράρισμα</button>
    <?php if (array_filter($f)): ?><a class="btn btn-link" href="<?php echo Ui::url('view=contacts'); ?>">Καθαρισμός</a><?php endif; ?>
  </form>
  <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="gr-bulk"><input type="hidden" name="task" value="contact.delete"><?php echo HTMLHelper::_('form.token'); ?></form>
  <div class="table-responsive"><table class="table sp-offer-table">
    <thead><tr><th style="width:1%"><input type="checkbox" form="gr-bulk" onclick="document.querySelectorAll('.gr-cid').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Επιλογή όλων"></th>
     <th>Επαφή</th><th>Email</th><th>Ομάδες</th><th>Ονομαστική εορτή</th><th>Κατάσταση</th><th>Ενημερώσεις</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($this->rows as $c): $extra = Greetings::greetingExtras($c); ?>
      <tr>
        <td><input type="checkbox" class="gr-cid" form="gr-bulk" name="cid[]" value="<?php echo (int) $c->id; ?>" aria-label="Επιλογή"></td>
        <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $c->id); ?>"><strong><?php echo $e(trim((string) $c->name) !== '' ? $c->name : ($c->company ?: '—')); ?></strong></a><?php if (($c->lang ?? 'el') === 'en'): ?> <span class="badge bg-info" title="Επικοινωνία στα αγγλικά">EN</span><?php endif; ?><?php if (trim((string) $c->name) !== '' && trim((string) $c->company) !== ''): ?><br><small class="text-muted"><?php echo $e($c->company); ?></small><?php endif; ?></td>
        <td><?php echo $e($c->email); ?><?php if ($extra): ?><br><small class="text-muted" title="<?php echo $e(implode(', ', $extra)); ?>">+<?php echo count($extra); ?> επιπλέον παραλήπτες</small><?php endif; ?></td>
        <td><?php echo $e(implode(', ', Greetings::contactGroups($c))); ?></td>
        <td><?php echo $e(Greetings::namedayLabel((string) $c->nameday)); ?></td>
        <td><?php echo Ui::status($c->status, Greetings::CONTACT_STATUSES); ?></td>
        <td><?php echo $c->unsubscribed_at ? '<span class="sp-offer-status" title="' . $e(Greetings::datetimeGr($c->unsubscribed_at)) . '">Διαγράφηκε</span>' : '<span class="sp-offer-status is-accepted">Ναι</span>'; ?></td>
        <td class="sp-num sp-row-actions">
          <a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=contact&id=' . (int) $c->id); ?>">Άνοιγμα</a>
          <?php echo Ui::button('contact.delete', ['id' => $c->id], 'Διαγραφή', 'Οριστική διαγραφή της επαφής ' . Greetings::contactLabel($c) . '; Το ιστορικό των μηνυμάτων που της στάλθηκαν διατηρείται.', 'btn btn-sm btn-outline-danger'); ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$this->rows): ?><tr><td colspan="8" class="text-muted">Δεν υπάρχουν επαφές.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <div class="sp-n-actions"><span class="sp-n-help" style="align-self:center"><?php echo count($this->rows); ?> επαφές</span>
   <button type="submit" form="gr-bulk" class="btn btn-sm btn-outline-danger" onclick="if(!document.querySelector('.gr-cid:checked')){alert('Επιλέξτε επαφές.');return false;}return confirm('Διαγραφή των επιλεγμένων επαφών; Το ιστορικό των μηνυμάτων τους διατηρείται.');">Διαγραφή επιλεγμένων</button></div>
</div>
<div class="sp-card">
  <h2>Εισαγωγή από Excel</h2>
  <p class="sp-n-help">Κατεβάστε το πρότυπο, συμπληρώστε <b>μία γραμμή για κάθε επαφή</b> (Email υποχρεωτικό, Ονοματεπώνυμο, Εταιρεία, Προσφώνηση, Ονομαστική εορτή π.χ. 23/04, Ομάδες με κόμμα, Γλώσσα, Κατάσταση, Επιπλέον παραλήπτες) και ανεβάστε το. Υπάρχουσες επαφές (ίδιο email) ενημερώνονται, δεν διπλασιάζονται.</p>
  <div class="sp-n-actions">
    <a class="btn btn-outline-primary" href="<?php echo Ui::taskUrl('contact.template'); ?>">⭳ Λήψη προτύπου Excel</a>
    <a class="btn btn-outline-secondary" href="<?php echo Ui::taskUrl('contact.export'); ?>">⭳ Εξαγωγή επαφών σε Excel</a>
  </div>
  <form method="post" enctype="multipart/form-data" action="<?php echo $e(Ui::url('', false)); ?>" class="sp-n-filters">
    <input type="file" name="sheet" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
    <input type="hidden" name="task" value="contact.import"><?php echo HTMLHelper::_('form.token'); ?><button class="btn btn-primary">Εισαγωγή</button>
  </form>
  <p class="sp-n-help">Η εξαγωγή έχει την ίδια μορφή με το πρότυπο: μπορείτε να διορθώσετε στο Excel και να το ανεβάσετε ξανά. Γίνεται δεκτό και αρχείο .csv με τις ίδιες στήλες.</p>
</div>
<?php if ($this->dashboardAvailable): ?>
<div class="sp-card">
  <h2>Μεταφορά από το Dashboard</h2>
  <p class="sp-n-help">Βρέθηκε εγκατάσταση του Dashboard (com_supportplans). Οι πελάτες του γίνονται επαφές εδώ, με προσφώνηση, ονομαστική εορτή, γλώσσα, επιπλέον παραλήπτες και διαγραφή από ενημερώσεις. Οι ενεργές υπηρεσίες τους γίνονται ομάδες (π.χ. «Web Hosting»), ώστε να στέλνετε σε όσους έχουν συγκεκριμένη υπηρεσία.</p>
  <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" onsubmit="return confirm('Μεταφορά των πελατών του Dashboard; Οι υπάρχουσες επαφές με ίδιο email συμπληρώνονται, δεν διπλασιάζονται.');">
    <label class="sp-check"><input type="checkbox" name="with_settings" value="1" checked> Αντιγραφή και των ρυθμίσεων ευχών (αποστολέας, ρυθμός, μήνυμα εορτής, χρώματα, επωνυμία)</label>
    <div class="sp-n-actions"><button class="btn btn-outline-primary" type="submit">Μεταφορά από Dashboard</button></div>
    <input type="hidden" name="task" value="contact.importDashboard"><?php echo HTMLHelper::_('form.token'); ?>
  </form>
</div>
<?php endif; ?>
<?php echo $this->loadTemplate('bottom'); ?>
