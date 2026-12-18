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
$taskOk = $s['plugin'] && $s['task'] && (int) $s['task']->state === 1;
$queued = (int) $this->counts['queued'] + (int) $this->counts['sending'];

// Πρώτα βήματα: what is still missing for the sending to work.
$steps = [
    ['done' => trim((string) $p->get('from_email', '')) !== '', 'title' => 'Ορίστε τον αποστολέα',
        'text' => 'Όνομα και email που βλέπουν οι παραλήπτες. Τώρα: ' . $fromName . ' <' . $fromEmail . '>.',
        'link' => $this->canAdmin ? [Ui::optionsUrl(), 'Επιλογές αποστολής'] : null],
    ['done' => (string) $p->get('test_sent_at', '') !== '', 'title' => 'Στείλτε ένα δοκιμαστικό email',
        'text' => 'Ελέγχει ότι ο διακομιστής email του Joomla στέλνει σωστά και ότι το μήνυμα δεν πάει στα spam.',
        'button' => $this->canAdmin ? ['connection.test', 'Δοκιμαστικό στο email μου'] : null],
    ['done' => (int) Greetings::setting('bulk_rate_count') > 0, 'title' => 'Ορίστε ρυθμό αποστολής',
        'text' => 'Πόσα μηνύματα την ώρα επιτρέπει ο πάροχος hosting (π.χ. 30 ανά 60 λεπτά), για να μη μπλοκαριστούν οι μαζικές αποστολές.',
        'link' => $this->canAdmin ? [Ui::optionsUrl(), 'Ρυθμός αποστολής'] : null],
    ['done' => $taskOk, 'title' => 'Ενεργοποιήστε την αυτόματη αποστολή',
        'text' => !$s['plugin'] ? 'Ενεργοποιήστε το plugin «Task - Ευχές & Αποστολές» (Σύστημα → Plugins).'
            : (!$s['task'] ? 'Δημιουργήστε χρονοπρογραμματισμένη εργασία «Ευχές & Αποστολές – Αποστολή email» με επανάληψη κάθε 5 λεπτά.' : 'Η χρονοπρογραμματισμένη εργασία είναι απενεργοποιημένη.'),
        'link' => !$s['plugin'] ? ['index.php?option=com_plugins&view=plugins&filter[folder]=task', 'Plugins']
            : (!$s['task'] ? ['index.php?option=com_scheduler&view=select&layout=default', 'Νέα εργασία'] : ['index.php?option=com_scheduler&task=task.edit&id=' . (int) $s['task']->id, 'Άνοιγμα εργασίας'])],
    ['done' => (int) $c['active'] > 0, 'title' => 'Προσθέστε επαφές',
        'text' => 'Μία-μία ή όλες μαζί από Excel. Με ονομαστική εορτή για τις αυτόματες ευχές.',
        'link' => [Ui::url('view=contacts'), 'Επαφές']],
];
$pending = array_filter($steps, static fn($st) => !$st['done']);
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<?php if ($pending): ?>
<div class="card gr-steps">
 <div class="card-header"><h2>Πρώτα βήματα — <?php echo count($steps) - count($pending); ?> από <?php echo count($steps); ?> έτοιμα</h2></div>
 <div class="card-body">
  <ol class="gr-checklist">
  <?php foreach ($steps as $st): ?>
   <li class="<?php echo $st['done'] ? 'is-done' : ''; ?>">
    <span class="gr-check" aria-hidden="true"><?php echo $st['done'] ? '✓' : ''; ?></span>
    <div><strong><?php echo $e($st['title']); ?></strong><?php if ($st['done']): ?> <span class="visually-hidden">(έγινε)</span><?php endif; ?>
     <?php if (!$st['done']): ?><div class="text-muted small"><?php echo $e($st['text']); ?></div><?php endif; ?></div>
    <?php if (!$st['done']): ?><div class="gr-step-action">
     <?php if (!empty($st['button'])): ?><?php echo Ui::button($st['button'][0], [], $st['button'][1], '', 'btn btn-sm btn-primary'); ?>
     <?php elseif (!empty($st['link'])): ?><a class="btn btn-sm btn-primary" href="<?php echo $e($st['link'][0]); ?>"><?php echo $e($st['link'][1]); ?></a><?php endif; ?>
    </div><?php endif; ?>
   </li>
  <?php endforeach; ?>
  </ol>
 </div>
</div>
<?php endif; ?>

<div class="gr-kpis">
 <a class="gr-kpi" href="<?php echo Ui::url('view=contacts'); ?>"><span>Ενεργές επαφές</span><strong><?php echo (int) $c['active']; ?></strong><small>από <?php echo (int) $c['total']; ?> συνολικά</small></a>
 <a class="gr-kpi" href="<?php echo Ui::url('view=namedays'); ?>"><span>Γιορτάζουν τις επόμενες 30 ημέρες</span><strong><?php echo count($this->namedays); ?></strong><small><?php echo (int) $c['namedays']; ?> επαφές έχουν ονομαστική εορτή</small></a>
 <a class="gr-kpi" href="<?php echo Ui::url('view=messages&status=queued'); ?>"><span>Περιμένουν να σταλούν</span><strong><?php echo $queued; ?></strong><small><?php echo $queued > 1 && Greetings::bulkRate() ? 'διάρκεια ' . $e(Greetings::bulkDuration($queued)) : (int) $this->counts['sent'] . ' εστάλησαν συνολικά'; ?></small></a>
 <a class="gr-kpi" href="<?php echo Ui::url('view=messages&status=failed'); ?>"><span>Απέτυχαν</span><strong class="<?php echo $this->counts['failed'] ? 'text-danger' : ''; ?>"><?php echo (int) $this->counts['failed']; ?></strong><small><?php echo $this->counts['failed'] ? 'πατήστε για να τα δείτε' : 'κανένα πρόβλημα'; ?></small></a>
</div>

<div class="row">
 <div class="col-lg-7">
  <div class="card">
   <div class="card-header"><h2>Τι θέλετε να κάνετε;</h2></div>
   <div class="card-body gr-quick">
    <a class="gr-quick-item" href="<?php echo Ui::url('view=campaign'); ?>"><span class="gr-quick-icon" aria-hidden="true">✉️</span><strong>Νέα μαζική αποστολή</strong><small>Ευχές ή ενημέρωση σε πολλές επαφές, από έτοιμο πρότυπο ή από την αρχή.</small></a>
    <a class="gr-quick-item" href="<?php echo Ui::url('view=contacts'); ?>"><span class="gr-quick-icon" aria-hidden="true">👥</span><strong>Επαφές</strong><small>Προσθήκη, εισαγωγή από Excel, ομάδες και ονομαστικές εορτές.</small></a>
    <?php if ($this->canAdmin): ?><a class="gr-quick-item" href="<?php echo Ui::url('view=settings'); ?>"><span class="gr-quick-icon" aria-hidden="true">🎉</span><strong>Ευχές ονομαστικής εορτής</strong><small>Κείμενο και εμφάνιση των αυτόματων ευχών, με προεπισκόπηση.</small></a><?php endif; ?>
    <a class="gr-quick-item" href="<?php echo Ui::url('view=messages'); ?>"><span class="gr-quick-icon" aria-hidden="true">📋</span><strong>Ιστορικό μηνυμάτων</strong><small>Τι εστάλη, τι περιμένει και τι απέτυχε.</small></a>
   </div>
  </div>

  <div class="card">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Ονομαστικές εορτές — επόμενες 30 ημέρες</h2><a href="<?php echo Ui::url('view=namedays'); ?>">Όλες</a></div>
   <div class="card-body">
    <?php if (!(int) Greetings::setting('nameday_enabled')): ?><div class="alert alert-warning mb-3">Οι αυτόματες ευχές ονομαστικής εορτής είναι <b>απενεργοποιημένες</b> (Ρυθμίσεις μηνυμάτων).</div><?php endif; ?>
    <?php if (!$this->namedays): ?><p class="text-muted mb-0">Κανείς δεν γιορτάζει τις επόμενες 30 ημέρες. Η εορτή ορίζεται στην καρτέλα κάθε επαφής.</p>
    <?php else: ?>
    <table class="table table-sm mb-0"><tbody>
    <?php foreach ($this->namedays as $row): $ct = $row['contact']; $d = $row['date']; ?>
     <tr><td class="text-nowrap"><strong><?php echo $e($d === $today ? 'Σήμερα' : Greetings::dateGr($d)); ?></strong></td>
      <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $ct->id); ?>"><?php echo $e(Greetings::contactLabel($ct)); ?></a><?php if ($ct->unsubscribed_at): ?> <span class="badge bg-secondary">δεν θέλει ενημερώσεις</span><?php endif; ?></td>
      <td class="text-muted small"><?php echo $e(Greetings::namedayLabel((string) $ct->nameday)); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
   </div>
  </div>

  <div class="card">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Πρόσφατες μαζικές αποστολές</h2><a href="<?php echo Ui::url('view=campaigns'); ?>">Όλες</a></div>
   <div class="card-body">
    <?php if (!$this->rows): ?><p class="text-muted mb-0">Δεν υπάρχουν αποστολές ακόμα. <a href="<?php echo Ui::url('view=campaign'); ?>">Ξεκινήστε από ένα πρότυπο</a>.</p>
    <?php else: ?>
    <table class="table table-sm mb-0"><tbody>
    <?php foreach ($this->rows as $k): $left = max(0, (int) $k->recipients - (int) $k->sent_count); ?>
     <tr><td><a href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><?php echo $e($k->subject ?: '(χωρίς θέμα)'); ?></a></td>
      <td><?php echo Ui::status($k->status, Greetings::CAMPAIGN_STATUSES); ?></td>
      <td class="text-nowrap small"><?php if ($k->status === 'scheduled'): ?>για <?php echo $e(Greetings::datetimeGr($k->send_at)); ?>
       <?php elseif ($k->status === 'queued'): ?><?php echo (int) $k->sent_count . ' / ' . (int) $k->recipients; ?> εστάλησαν<?php echo $left > 1 && Greetings::bulkRate() ? ' · απομένουν ' . $e(Greetings::bulkDuration($left)) : ''; ?>
       <?php else: ?>πρόχειρη<?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
   </div>
  </div>
 </div>

 <div class="col-lg-5">
  <div class="card" id="gr-mail">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Αποστολή email</h2>
    <?php if ($this->canAdmin): ?><a href="<?php echo $e(Ui::optionsUrl()); ?>">Αλλαγή</a><?php endif; ?></div>
   <div class="card-body">
    <dl class="gr-meta">
     <dt>Αποστολέας</dt><dd><?php echo $e($fromName . ' <' . $fromEmail . '>'); ?></dd>
     <dt>Ρυθμός μαζικών αποστολών</dt><dd><?php echo Greetings::bulkRate() ? $e(Greetings::bulkRateLabel()) : '<span class="text-warning-emphasis">χωρίς όριο</span>'; ?></dd>
     <dt>Ώρα ευχών εορτής</dt><dd><?php echo Greetings::sendTimeLabel() !== '' ? $e(Greetings::sendTimeLabel()) . ' (' . $e(Greetings::tz()->getName()) . ')' : 'οποιαδήποτε ώρα'; ?></dd>
     <dt>Αυτόματη αποστολή</dt><dd><?php if ($taskOk): ?><span class="badge bg-success">Ενεργή</span> · επόμενη <?php echo $e(Greetings::datetimeGr($s['task']->next_execution)); ?><?php else: ?><span class="badge bg-danger">Ανενεργή</span><?php endif; ?></dd>
     <dt>Τελευταία εκτέλεση</dt><dd><?php echo $e(Greetings::datetimeGr($lastRun ?: null)); ?></dd>
    </dl>
    <?php if ($taskOk && $s['lazy'] && !$s['webcron']): ?><p class="form-text">Η εργασία εκτελείται όταν υπάρχουν επισκέψεις στο site (Lazy Scheduler). Για ακριβή ώρα ορίστε cron: Χρονοπρογραμματισμένες εργασίες → Επιλογές → Web Cron.</p><?php endif; ?>
    <div class="gr-actions">
     <?php echo Ui::button('message.run', ['back' => 'view=dashboard'], 'Εκτέλεση τώρα', '', 'btn btn-primary btn-sm'); ?>
     <?php if ($this->canAdmin): ?><?php echo Ui::button('connection.test', [], 'Δοκιμαστικό στο email μου', '', 'btn btn-outline-secondary btn-sm'); ?><?php endif; ?>
    </div>
    <p class="form-text mb-0">«Εκτέλεση τώρα»: στέλνει τις σημερινές ευχές, τις προγραμματισμένες αποστολές που έφτασε η ώρα τους και την επόμενη παρτίδα της ουράς (με τον ρυθμό αποστολής).</p>
   </div>
  </div>

  <div class="card">
   <div class="card-header"><h2>Έτοιμα πρότυπα</h2></div>
   <div class="card-body">
    <div class="list-group">
    <?php foreach (Greetings::campaignPresets() as $key => [$label, , , $date]): ?>
     <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?php echo Ui::url('view=campaign&preset=' . $key); ?>"><span><?php echo $e($label); ?></span><small class="text-muted"><?php echo $date !== '' ? $e(Greetings::dateGr($date)) : ''; ?></small></a>
    <?php endforeach; ?>
    </div>
   </div>
  </div>
 </div>
</div>
</div>
