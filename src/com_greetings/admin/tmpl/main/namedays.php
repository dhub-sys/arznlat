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
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Ονομαστικές εορτές</h1><p>Οι επαφές με ονομαστική εορτή, με σειρά επόμενης γιορτής. Την ημέρα της γιορτής φεύγει αυτόματα το μήνυμα ευχών<?php echo Greetings::sendTimeLabel() !== '' ? ' στις ' . $e(Greetings::sendTimeLabel()) : ''; ?>. Η εορτή ορίζεται στην καρτέλα κάθε επαφής.</p></div>
  <?php if ($this->canAdmin): ?><a class="sp-primary-action is-secondary" href="<?php echo Ui::url('view=settings'); ?>#sp-nameday-template">✎ Μήνυμα ευχών</a><?php endif; ?>
</section>
<?php if (!$enabled): ?><div class="sp-n-warning"><strong>Η αυτόματη αποστολή ευχών είναι απενεργοποιημένη</strong> (Ρυθμίσεις ευχών).</div><?php endif; ?>
<div class="sp-card sp-n-namedays">
  <?php if (!$this->namedays): ?><p class="text-muted">Δεν έχει οριστεί ονομαστική εορτή σε καμία ενεργή επαφή. Ανοίξτε μια επαφή και συμπληρώστε το πεδίο «Ονομαστική εορτή» (ή εισάγετε τις εορτές από Excel).</p>
  <?php else: ?>
  <div class="table-responsive"><table class="table sp-offer-table">
   <thead><tr><th>Επόμενη γιορτή</th><th>Επαφή</th><th>Εορτή</th><th>Email</th><th>Ευχές</th><th></th></tr></thead>
   <tbody><?php foreach ($this->namedays as $row): $c = $row['contact']; $d = $row['date']; ?>
    <tr<?php echo $d <= $soon ? ' class="is-soon"' : ''; ?>><td><strong><?php echo $e($d === $today ? 'Σήμερα' : Greetings::dateGr($d)); ?></strong><?php if ($d !== $today && $d <= $soon): ?> <small class="text-muted">σε <?php echo (int) Greetings::daysUntil($d); ?> ημ.</small><?php endif; ?></td>
     <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $c->id); ?>"><?php echo $e(Greetings::contactLabel($c)); ?></a><?php echo ($c->lang ?? 'el') === 'en' ? ' <span class="badge bg-info" title="Επικοινωνία στα αγγλικά">EN</span>' : ''; ?></td>
     <td><?php echo $e(Greetings::namedayLabel((string) $c->nameday)); ?></td>
     <td><?php echo $e($c->email); ?></td>
     <td><?php echo $c->unsubscribed_at ? '<span class="sp-offer-status is-rejected">Διαγράφηκε από ενημερώσεις</span>' : ($enabled ? '<span class="sp-offer-status is-accepted">Αυτόματα</span>' : '<span class="sp-offer-status">Ανενεργές</span>'); ?></td>
     <td class="sp-num"><?php if ($this->canAdmin): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=settings&preview=nameday&contact=' . (int) $c->id); ?>#sp-nameday-template">Προεπισκόπηση</a><?php endif; ?></td></tr>
   <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<?php echo $this->loadTemplate('bottom'); ?>
