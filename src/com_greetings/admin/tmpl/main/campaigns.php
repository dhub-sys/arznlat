<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
?>
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Μαζικές αποστολές</h1><p>Ελεύθερα μηνύματα και ευχετήριες κάρτες (Χριστούγεννα, Πάσχα κ.ά.) σε όλες τις επαφές, σε ομάδες ή σε επιλεγμένες, αμέσως ή σε προγραμματισμένη ημερομηνία. Οι επαφές που έχουν διαγραφεί από τις ενημερώσεις εξαιρούνται αυτόματα.</p></div>
  <a class="sp-primary-action" href="<?php echo Ui::url('view=campaign'); ?>">＋ Νέα αποστολή</a>
</section>
<div class="sp-card sp-n-gallery">
  <h2>Νέα αποστολή από πρότυπο</h2>
  <p class="sp-n-help">Επιλέξτε πρότυπο: συμπληρώνονται θέμα, κείμενο (ελληνικά &amp; αγγλικά) και προτεινόμενη ημερομηνία αποστολής. Στη συνέχεια προσθέτετε φωτογραφία ή κάρτα, επιλέγετε παραλήπτες και ορίζετε προγραμματισμό.</p>
  <div class="sp-n-gallery-grid">
   <?php foreach (Greetings::campaignPresets() as $key => [$label, $subject, , $date]): ?>
   <a class="sp-n-preset" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>">
    <strong><?php echo $e($label); ?></strong>
    <span><?php echo $e(str_replace('{company}', Greetings::brandName(), $subject)); ?></span>
    <small><?php echo $date !== '' ? 'Προτεινόμενη αποστολή: ' . $e(Greetings::dateGr($date)) . ' 09:30' : 'Χωρίς ημερομηνία'; ?></small>
   </a>
   <?php endforeach; ?>
   <a class="sp-n-preset is-blank" href="<?php echo Ui::url('view=campaign'); ?>"><strong>＋ Κενή αποστολή</strong><span>Ελεύθερο μήνυμα / ανακοίνωση</span><small>π.χ. αλλαγή ωραρίου</small></a>
  </div>
</div>
<div class="sp-card">
  <h2>Αποστολές</h2>
  <div class="table-responsive"><table class="table sp-offer-table">
    <thead><tr><th>Θέμα</th><th>Κατάσταση</th><th class="sp-center">Παραλήπτες</th><th class="sp-center">Εστάλησαν</th><th class="sp-center">Απέτυχαν</th><th>Δημιουργία / αποστολή</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($this->rows as $k): $left = max(0, (int) $k->recipients - (int) $k->sent_count - (int) $k->failed_count); ?>
      <tr>
        <td><a href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><strong><?php echo $e($k->subject ?: '(χωρίς θέμα)'); ?></strong></a></td>
        <td><?php echo Ui::status($k->status, Greetings::CAMPAIGN_STATUSES); ?></td>
        <td class="sp-center"><?php echo $k->status === 'queued' ? (int) $k->recipients : '—'; ?></td>
        <td class="sp-center"><?php echo (int) $k->sent_count; ?><?php if ($k->status === 'queued' && $left > 0): ?><br><small class="text-muted">απομένουν <?php echo $left; ?><?php echo $left > 1 && Greetings::bulkRate() ? ', ' . $e(Greetings::bulkDuration($left)) : ''; ?></small><?php endif; ?></td>
        <td class="sp-center"><?php echo (int) $k->failed_count; ?></td>
        <td><?php echo $e(Greetings::datetimeGr($k->created)); ?><?php if ($k->status === 'scheduled' && $k->send_at): ?><br><small>Αποστολή: <b><?php echo $e(Greetings::datetimeGr($k->send_at)); ?></b></small><?php elseif ($k->queued): ?><br><small>Ξεκίνησε: <?php echo $e(Greetings::datetimeGr($k->queued)); ?></small><?php endif; ?></td>
        <td class="sp-num sp-row-actions"><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><?php echo $k->status === 'draft' ? 'Επεξεργασία' : 'Προβολή'; ?></a>
        <?php if (in_array($k->status, ['draft', 'scheduled'], true)): ?><?php echo Ui::button('campaign.delete', ['id' => $k->id], 'Διαγραφή', 'Διαγραφή της αποστολής;', 'btn btn-sm btn-outline-danger'); ?><?php else: ?><a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Μηνύματα</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$this->rows): ?><tr><td colspan="7" class="text-muted">Δεν υπάρχουν αποστολές.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php echo $this->loadTemplate('bottom'); ?>
