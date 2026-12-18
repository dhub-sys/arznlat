<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<div class="card"><div class="card-header"><h2>Νέα αποστολή από πρότυπο</h2></div><div class="card-body">
 <p class="form-text mt-0">Επιλέξτε πρότυπο: συμπληρώνονται θέμα, κείμενο (ελληνικά &amp; αγγλικά) και προτεινόμενη ημερομηνία αποστολής. Στη συνέχεια προσθέτετε φωτογραφία ή κάρτα, επιλέγετε παραλήπτες και ορίζετε προγραμματισμό.</p>
 <div class="gr-gallery">
  <?php foreach (Greetings::campaignPresets() as $key => [$label, $subject, , $date]): ?>
  <a class="gr-preset" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>">
   <strong><?php echo $e($label); ?></strong>
   <span><?php echo $e(str_replace('{company}', Greetings::brandName(), $subject)); ?></span>
   <small><?php echo $date !== '' ? 'Προτεινόμενη αποστολή: ' . $e(Greetings::dateGr($date)) . ' 09:30' : 'Χωρίς ημερομηνία'; ?></small>
  </a>
  <?php endforeach; ?>
  <a class="gr-preset is-blank" href="<?php echo Ui::url('view=campaign'); ?>"><strong>＋ Κενή αποστολή</strong><span>Ελεύθερο μήνυμα / ανακοίνωση</span><small>π.χ. αλλαγή ωραρίου</small></a>
 </div>
</div></div>

<div class="card"><div class="card-header"><h2>Οι αποστολές σας</h2></div><div class="card-body">
 <div class="table-responsive"><table class="table table-striped align-middle">
  <thead><tr><th>Θέμα</th><th>Κατάσταση</th><th class="text-center">Παραλήπτες</th><th class="text-center">Εστάλησαν</th><th class="text-center">Απέτυχαν</th><th>Δημιουργία / αποστολή</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($this->rows as $k): ?>
   <tr>
    <td><a href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><strong><?php echo $e($k->subject ?: '(χωρίς θέμα)'); ?></strong></a></td>
    <td><?php echo Ui::status($k->status, Greetings::CAMPAIGN_STATUSES); ?></td>
    <td class="text-center"><?php echo $k->status === 'queued' ? (int) $k->recipients : '—'; ?></td><td class="text-center"><?php echo (int) $k->sent_count; ?><?php $left = max(0, (int) $k->recipients - (int) $k->sent_count - (int) $k->failed_count); if ($k->status === 'queued' && $left > 0): ?><br><small class="text-muted">απομένουν <?php echo $left; ?><?php echo $left > 1 && Greetings::bulkRate() ? ', ' . $e(Greetings::bulkDuration($left)) : ''; ?></small><?php endif; ?></td><td class="text-center"><?php echo (int) $k->failed_count; ?></td>
    <td class="small"><?php echo $e(Greetings::datetimeGr($k->created)); ?><?php if ($k->status === 'scheduled' && $k->send_at): ?><br>Αποστολή: <b><?php echo $e(Greetings::datetimeGr($k->send_at)); ?></b><?php elseif ($k->queued): ?><br>Ξεκίνησε: <?php echo $e(Greetings::datetimeGr($k->queued)); ?><?php endif; ?></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><?php echo $k->status === 'draft' ? 'Επεξεργασία' : 'Προβολή'; ?></a>
     <?php if (in_array($k->status, ['draft', 'scheduled'], true)): ?><?php echo Ui::button('campaign.delete', ['id' => $k->id], 'Διαγραφή', 'Διαγραφή της αποστολής;', 'btn btn-sm btn-outline-danger'); ?>
     <?php else: ?><a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::url('view=messages&campaign_id=' . (int) $k->id); ?>">Μηνύματα</a><?php endif; ?></td>
   </tr>
  <?php endforeach; ?>
  <?php if (!$this->rows): ?><tr><td colspan="7" class="text-muted">Δεν υπάρχουν αποστολές.</td></tr><?php endif; ?>
  </tbody>
 </table></div>
</div></div>
</div>
