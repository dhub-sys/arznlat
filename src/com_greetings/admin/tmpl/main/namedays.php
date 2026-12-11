<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$today = Greetings::today();
$soon = Greetings::addDays($today, 30);
$enabled = (int) Greetings::setting('nameday_enabled');
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>
<p class="lead">Οι επαφές με ονομαστική εορτή, με σειρά επόμενης γιορτής. Την ημέρα της γιορτής φεύγει αυτόματα το μήνυμα ευχών<?php echo Greetings::sendTimeLabel() !== '' ? ' στις ' . $e(Greetings::sendTimeLabel()) : ''; ?>. Η εορτή ορίζεται στην καρτέλα κάθε επαφής.
<?php if ($this->canAdmin): ?> <a href="<?php echo Ui::url('view=settings'); ?>#gr-nameday">✎ Μήνυμα ευχών</a><?php endif; ?></p>
<?php if (!$enabled): ?><div class="alert alert-warning"><strong>Η αυτόματη αποστολή ευχών είναι απενεργοποιημένη</strong> (Ρυθμίσεις → Ευχές ονομαστικής εορτής).</div><?php endif; ?>
<div class="card"><div class="card-body">
 <?php if (!$this->namedays): ?><p class="text-muted mb-0">Δεν έχει οριστεί ονομαστική εορτή σε καμία ενεργή επαφή. Ανοίξτε μια επαφή και συμπληρώστε το πεδίο «Ονομαστική εορτή» (ή εισάγετε τις εορτές από Excel).</p>
 <?php else: ?>
 <div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Επόμενη γιορτή</th><th>Επαφή</th><th>Εορτή</th><th>Email</th><th>Ευχές</th><th></th></tr></thead>
  <tbody><?php foreach ($this->namedays as $row): $c = $row['contact']; $d = $row['date']; ?>
   <tr<?php echo $d <= $soon ? ' class="gr-soon"' : ''; ?>><td class="text-nowrap"><strong><?php echo $e($d === $today ? 'Σήμερα' : Greetings::dateGr($d)); ?></strong><?php if ($d !== $today && $d <= $soon): ?> <small class="text-muted">σε <?php echo (int) Greetings::daysUntil($d); ?> ημ.</small><?php endif; ?></td>
    <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $c->id); ?>"><?php echo $e(Greetings::contactLabel($c)); ?></a><?php echo $c->lang === 'en' ? ' <small>🇬🇧</small>' : ''; ?></td>
    <td><?php echo $e(Greetings::namedayLabel((string) $c->nameday)); ?></td>
    <td><?php echo $e($c->email); ?></td>
    <td><?php echo $c->unsubscribed_at ? '<span class="badge bg-secondary">Διαγράφηκε από ενημερώσεις</span>' : ($enabled ? '<span class="badge bg-success">Αυτόματα</span>' : '<span class="badge bg-light text-dark">Ανενεργές</span>'); ?></td>
    <td class="text-end"><?php if ($this->canAdmin): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=settings&preview=nameday&contact=' . (int) $c->id); ?>#gr-nameday">Προεπισκόπηση</a><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody>
 </table></div>
 <?php endif; ?>
</div></div>
</div>
