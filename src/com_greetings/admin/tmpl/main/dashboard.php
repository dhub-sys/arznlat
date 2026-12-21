<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$c = $this->contactCounts;
$s = $this->scheduler;
$today = Greetings::today();
[$fromName, $fromEmail] = Greetings::senderOf();
$p = Greetings::params();
$lastRun = (string) $p->get('last_run', '');
$stale = $lastRun === '' || strtotime($lastRun . ' UTC') < time() - 2 * 3600;
$taskOk = $s['plugin'] && $s['task'] && (int) $s['task']->state === 1;
$queued = (int) $this->counts['queued'] + (int) $this->counts['sending'];
$settings = Ui::url('view=settings');

// What is still missing for the sending to work.
$steps = [
    ['done' => trim((string) $p->get('from_email', '')) !== '', 'title' => 'Αποστολέας',
        'text' => 'Όνομα και email που βλέπουν οι παραλήπτες. Τώρα: ' . $fromName . ' <' . $fromEmail . '>.',
        'link' => $this->canAdmin ? [$settings . '#sp-greeting-sender', 'Ορισμός'] : null],
    ['done' => (string) $p->get('test_sent_at', '') !== '', 'title' => 'Δοκιμαστικό email',
        'text' => 'Ελέγχει ότι ο διακομιστής email του Joomla στέλνει σωστά και ότι το μήνυμα δεν πάει στα spam.',
        'button' => $this->canAdmin ? ['connection.test', 'Δοκιμαστικό email'] : null],
    ['done' => (int) Greetings::setting('bulk_rate_count') > 0, 'title' => 'Ρυθμός μαζικών αποστολών',
        'text' => 'Πόσα μηνύματα επιτρέπει ο πάροχος hosting (π.χ. 30 ανά 60 λεπτά), για να μη μπλοκαριστούν οι αποστολές.',
        'link' => $this->canAdmin ? [$settings . '#sp-bulk-rate', 'Ορισμός'] : null],
    ['done' => $taskOk, 'title' => 'Αυτόματη αποστολή (χρονοπρογραμματισμένη εργασία)',
        'text' => !$s['plugin'] ? 'Ενεργοποιήστε το plugin «Task - Ευχές & Αποστολές» (Σύστημα → Plugins).'
            : (!$s['task'] ? 'Δημιουργήστε εργασία «Ευχές & Αποστολές – Αποστολή email» με επανάληψη κάθε 5 λεπτά.' : 'Η χρονοπρογραμματισμένη εργασία είναι απενεργοποιημένη.'),
        'link' => !$s['plugin'] ? ['index.php?option=com_plugins&view=plugins&filter[folder]=task', 'Plugins']
            : (!$s['task'] ? ['index.php?option=com_scheduler&view=select&layout=default', 'Νέα εργασία'] : ['index.php?option=com_scheduler&task=task.edit&id=' . (int) $s['task']->id, 'Άνοιγμα εργασίας'])],
    ['done' => (int) $c['active'] > 0, 'title' => 'Επαφές',
        'text' => 'Μία-μία ή όλες μαζί από Excel, με ονομαστική εορτή για τις αυτόματες ευχές.',
        'link' => [Ui::url('view=contacts'), 'Επαφές']],
];
$pending = array_filter($steps, static fn($st) => !$st['done']);
?>
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Επισκόπηση</h1><p>Μαζικές αποστολές ευχών και ενημερώσεων, αυτόματες ευχές ονομαστικής εορτής και το ιστορικό κάθε μηνύματος.</p></div>
  <div class="sp-head-actions">
    <a class="sp-primary-action" href="<?php echo Ui::url('view=campaign'); ?>">＋ Νέα αποστολή</a>
    <a class="sp-primary-action is-secondary" href="<?php echo Ui::url('view=contact'); ?>">＋ Νέα επαφή</a>
  </div>
</section>
<?php if ($stale && $taskOk): ?>
<div class="sp-n-warning"><strong>Η αυτόματη αποστολή δεν έχει τρέξει <?php echo $lastRun === '' ? 'ακόμα' : 'τις τελευταίες 2 ώρες'; ?>.</strong>
<?php echo $s['lazy'] && !$s['webcron'] ? 'Η εργασία εκτελείται μόνο όταν υπάρχουν επισκέψεις στο site (Lazy Scheduler). Για ακριβή ώρα ορίστε cron: Χρονοπρογραμματισμένες εργασίες → Επιλογές → Web Cron.' : 'Ελέγξτε τη χρονοπρογραμματισμένη εργασία «Ευχές & Αποστολές – Αποστολή email».'; ?></div>
<?php endif; ?>
<?php if ($pending): ?>
<div class="sp-card">
  <h2>Πρώτα βήματα — <?php echo count($steps) - count($pending); ?> από <?php echo count($steps); ?> έτοιμα</h2>
  <ul class="sp-n-diag">
  <?php foreach ($steps as $st): ?>
   <li class="<?php echo $st['done'] ? 'is-ok' : 'is-warn'; ?>"><strong><?php echo $e($st['title']); ?></strong><?php if (!$st['done']): ?> — <?php echo $e($st['text']); ?>
    <?php if (!empty($st['button'])): ?><?php echo Ui::button($st['button'][0], [], $st['button'][1], '', 'btn btn-sm btn-outline-primary'); ?>
    <?php elseif (!empty($st['link'])): ?><a class="btn btn-sm btn-outline-primary" href="<?php echo $e($st['link'][0]); ?>"><?php echo $e($st['link'][1]); ?></a><?php endif; ?>
   <?php endif; ?></li>
  <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>
<section class="sp-kpis sp-n-kpis">
  <article><span>Ενεργές επαφές</span><strong><?php echo (int) $c['active']; ?></strong><small>από <?php echo (int) $c['total']; ?> · <a href="<?php echo Ui::url('view=contacts'); ?>">Επαφές</a><?php if ($unsub = Greetings::recentUnsubscribes(30)): ?><br><a href="<?php echo Ui::url('view=contacts&unsubscribed=1'); ?>"><?php echo $unsub; ?> <?php echo $unsub === 1 ? 'διαγραφή' : 'διαγραφές'; ?> σε 30 ημέρες</a><?php endif; ?></small></article>
  <article><span>Γιορτάζουν σε 30 ημέρες</span><strong><?php echo count($this->namedays); ?></strong><small><?php echo (int) $c['namedays']; ?> με ονομαστική εορτή · <a href="<?php echo Ui::url('view=namedays'); ?>">Εορτές</a></small></article>
  <article><span>Σε αναμονή</span><strong><?php echo $queued; ?></strong><small><?php echo $queued > 1 && Greetings::bulkRate() ? 'διάρκεια ' . $e(Greetings::bulkDuration($queued)) : (int) $this->counts['sent'] . ' εστάλησαν συνολικά'; ?></small></article>
  <article><span>Απέτυχαν</span><strong><?php echo (int) $this->counts['failed']; ?></strong><small><?php if ($this->counts['failed']): ?><a href="<?php echo Ui::url('view=messages&status=failed'); ?>">Δείτε τα μηνύματα</a><?php else: ?>τελευταία εκτέλεση: <?php echo $e(Greetings::datetimeGr($lastRun ?: null)); ?><?php endif; ?></small></article>
</section>
<?php if (!Greetings::bulkHoursOpen() && $queued > 0): ?><div class="sp-n-warning"><strong>Εκτός ωραρίου μαζικών αποστολών (<?php echo $e(Greetings::bulkHoursLabel()); ?>).</strong> Τα μηνύματα των αποστολών περιμένουν και συνεχίζουν αυτόματα στην ώρα έναρξης· οι ευχές ονομαστικής εορτής δεν επηρεάζονται.</div><?php endif; ?>
<div class="sp-n-actions"><?php echo Ui::button('message.run', ['back' => 'view=dashboard'], 'Αποστολή ουράς τώρα', '', 'btn btn-outline-primary'); ?>
<span class="sp-n-help" style="align-self:center">Στέλνει τις σημερινές ευχές, τις προγραμματισμένες αποστολές που έφτασε η ώρα τους και την επόμενη παρτίδα της ουράς<?php echo Greetings::bulkRate() ? ' (' . $e(Greetings::bulkRateLabel()) . ')' : ''; ?>.</span></div>
<div class="sp-card">
  <div class="sp-title-row"><h2>Μαζικές αποστολές</h2><a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::url('view=campaigns'); ?>">Όλες</a></div>
  <div class="table-responsive"><table class="table sp-offer-table">
    <thead><tr><th>Θέμα</th><th>Κατάσταση</th><th>Πρόοδος</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($this->rows as $k): $left = max(0, (int) $k->recipients - (int) $k->sent_count - (int) $k->failed_count); ?>
     <tr><td><a href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><strong><?php echo $e(Greetings::campaignTitle($k)); ?></strong></a></td>
      <td><?php echo Ui::status($k->status, Greetings::CAMPAIGN_STATUSES); ?></td>
      <td><?php if ($k->status === 'scheduled'): ?>Αποστολή: <b><?php echo $e(Greetings::datetimeGr($k->send_at)); ?></b>
       <?php elseif ($k->status === 'queued'): ?><?php echo (int) $k->sent_count . ' / ' . (int) $k->recipients; ?> εστάλησαν<?php echo $left > 1 && Greetings::bulkRate() ? '<br><small class="text-muted">απομένουν ' . $e(Greetings::bulkDuration($left)) . '</small>' : ''; ?>
       <?php else: ?><span class="text-muted">δεν έχει σταλεί</span><?php endif; ?></td>
      <td class="sp-num sp-row-actions"><a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><?php echo $k->status === 'draft' ? 'Επεξεργασία' : 'Προβολή'; ?></a></td></tr>
    <?php endforeach; ?>
    <?php if (!$this->rows): ?><tr><td colspan="4" class="text-muted">Δεν υπάρχουν αποστολές ακόμα. <a href="<?php echo Ui::url('view=campaigns'); ?>">Ξεκινήστε από ένα πρότυπο</a>.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<div class="sp-card">
  <div class="sp-title-row"><h2>Ονομαστικές εορτές — επόμενες 30 ημέρες</h2><a class="btn btn-sm btn-outline-secondary" href="<?php echo Ui::url('view=namedays'); ?>">Όλες</a></div>
  <?php if (!(int) Greetings::setting('nameday_enabled')): ?><div class="sp-n-warning"><strong>Οι αυτόματες ευχές ονομαστικής εορτής είναι απενεργοποιημένες</strong> (Ρυθμίσεις ευχών).</div><?php endif; ?>
  <?php if (!$this->namedays): ?><p class="text-muted">Κανείς δεν γιορτάζει τις επόμενες 30 ημέρες. Η εορτή ορίζεται στην καρτέλα κάθε επαφής.</p>
  <?php else: ?>
  <div class="table-responsive"><table class="table sp-offer-table">
   <thead><tr><th>Ημερομηνία</th><th>Επαφή</th><th>Εορτή</th><th>Ευχές</th></tr></thead>
   <tbody><?php foreach ($this->namedays as $row): $ct = $row['contact']; $d = $row['date']; ?>
    <tr class="is-soon"><td><strong><?php echo $e($d === $today ? 'Σήμερα' : Greetings::dateGr($d)); ?></strong></td>
     <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $ct->id); ?>"><?php echo $e(Greetings::contactLabel($ct)); ?></a></td>
     <td><?php echo $e(Greetings::namedayLabel((string) $ct->nameday)); ?></td>
     <td><?php echo $ct->unsubscribed_at ? '<span class="sp-offer-status is-rejected">Διαγράφηκε από ενημερώσεις</span>' : ((int) Greetings::setting('nameday_enabled') ? '<span class="sp-offer-status is-accepted">Αυτόματα</span>' : '<span class="sp-offer-status">Ανενεργές</span>'); ?></td></tr>
   <?php endforeach; ?></tbody>
  </table></div>
  <?php endif; ?>
</div>
<div class="sp-card" id="sp-mail">
  <div class="sp-title-row"><h2>Αποστολή email</h2><?php if ($this->canAdmin): ?><a class="btn btn-sm btn-outline-secondary" href="<?php echo $settings; ?>">Ρυθμίσεις</a><?php endif; ?></div>
  <dl class="sp-n-meta">
   <dt>Αποστολέας</dt><dd><?php echo $e($fromName . ' <' . $fromEmail . '>'); ?></dd>
   <dt>Δοκιμαστικά προς</dt><dd><?php echo $e(Greetings::testRecipients((string) \Joomla\CMS\Factory::getApplication()->getIdentity()->email)); ?></dd>
   <dt>Ειδοποίηση διαγραφών</dt><dd><?php echo Greetings::setting('unsub_notify') !== '' ? $e(Greetings::setting('unsub_notify')) : 'καμία'; ?></dd>
   <dt>Ρυθμός αποστολών</dt><dd><?php echo Greetings::bulkRate() ? $e(Greetings::bulkRateLabel()) : 'χωρίς όριο (' . (int) Greetings::setting('batch_size') . ' ανά εκτέλεση της εργασίας)'; ?></dd>
   <dt>Ώρα ευχών εορτής</dt><dd><?php echo Greetings::sendTimeLabel() !== '' ? $e(Greetings::sendTimeLabel()) . ' (' . $e(Greetings::tz()->getName()) . ')' : 'οποιαδήποτε ώρα'; ?></dd>
   <dt>Αυτόματη αποστολή</dt><dd><?php if ($taskOk): ?><span class="sp-offer-status is-accepted">Ενεργή</span> επόμενη <?php echo $e(Greetings::datetimeGr($s['task']->next_execution)); ?><?php else: ?><span class="sp-offer-status is-rejected">Ανενεργή</span><?php endif; ?></dd>
   <dt>Τελευταία εκτέλεση</dt><dd><?php echo $e(Greetings::datetimeGr($lastRun ?: null)); ?></dd>
  </dl>
  <?php if ($this->canAdmin): ?><div class="sp-n-actions"><?php echo Ui::button('connection.test', [], 'Δοκιμαστικό email', '', 'btn btn-outline-secondary'); ?></div><?php endif; ?>
</div>
<?php echo $this->loadTemplate('bottom'); ?>
