<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Brevo;
use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$c = $this->contactCounts;
$s = $this->scheduler;
$today = Greetings::today();
[$fromName, $fromEmail] = Greetings::senderOf();
$lastRun = (string) Greetings::params()->get('last_run', '');
$transport = Brevo::transport();
$checked = json_decode((string) Greetings::params()->get('brevo_checked', ''), true);
$hasKey = Brevo::apiKey() !== '';
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<div class="gr-kpis">
 <div class="gr-kpi"><span>Ενεργές επαφές</span><strong><?php echo (int) $c['active']; ?></strong><small>από <?php echo (int) $c['total']; ?> συνολικά</small></div>
 <div class="gr-kpi"><span>Με ονομαστική εορτή</span><strong><?php echo (int) $c['namedays']; ?></strong><small><?php echo count($this->namedays); ?> γιορτάζουν τις επόμενες 30 ημέρες</small></div>
 <div class="gr-kpi"><span>Σε αναμονή αποστολής</span><strong><?php echo (int) $this->counts['queued'] + (int) $this->counts['sending']; ?></strong><small><?php echo (int) $this->counts['sent']; ?> εστάλησαν συνολικά</small></div>
 <div class="gr-kpi"><span>Απέτυχαν</span><strong class="<?php echo $this->counts['failed'] ? 'text-danger' : ''; ?>"><?php echo (int) $this->counts['failed']; ?></strong><small><?php echo (int) $c['unsubscribed']; ?> επαφές έχουν διαγραφεί από τις ενημερώσεις</small></div>
</div>

<?php if (!$s['plugin'] || !$s['task'] || (int) $s['task']->state !== 1): ?>
<div class="alert alert-warning">
 <strong>Η αυτόματη αποστολή δεν είναι ενεργή.</strong>
 <?php if (!$s['plugin']): ?>Ενεργοποιήστε το plugin <b>Task - Ευχές &amp; Αποστολές</b> (Σύστημα → Plugins).
 <?php elseif (!$s['task']): ?>Δημιουργήστε μια εργασία στο <a href="index.php?option=com_scheduler&amp;view=select&amp;layout=default">Σύστημα → Χρονοπρογραμματισμένες εργασίες → Νέα</a> με τύπο <b>«Ευχές &amp; Αποστολές – Αποστολή email»</b> και επανάληψη <b>κάθε 5 λεπτά</b>.
 <?php else: ?>Η χρονοπρογραμματισμένη εργασία <a href="index.php?option=com_scheduler&amp;task=task.edit&amp;id=<?php echo (int) $s['task']->id; ?>"><?php echo $e($s['task']->title); ?></a> είναι απενεργοποιημένη.<?php endif; ?>
 Μέχρι τότε, οι ευχές ονομαστικής εορτής και οι προγραμματισμένες αποστολές φεύγουν μόνο με το κουμπί «Εκτέλεση τώρα».
</div>
<?php endif; ?>

<div class="row">
 <div class="col-lg-7">
  <div class="card">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Ονομαστικές εορτές — επόμενες 30 ημέρες</h2><a href="<?php echo Ui::url('view=namedays'); ?>">Όλες</a></div>
   <div class="card-body">
    <?php if (!(int) Greetings::setting('nameday_enabled')): ?><div class="alert alert-info mb-3">Η αυτόματη αποστολή ευχών είναι απενεργοποιημένη (Ρυθμίσεις μηνυμάτων).</div><?php endif; ?>
    <?php if (!$this->namedays): ?><p class="text-muted mb-0">Κανείς δεν γιορτάζει τις επόμενες 30 ημέρες. Η εορτή ορίζεται στην καρτέλα κάθε επαφής.</p>
    <?php else: ?>
    <table class="table table-sm mb-0"><tbody>
    <?php foreach ($this->namedays as $row): $ct = $row['contact']; $d = $row['date']; ?>
     <tr><td class="text-nowrap"><strong><?php echo $e($d === $today ? 'Σήμερα' : Greetings::dateGr($d)); ?></strong></td>
      <td><a href="<?php echo Ui::url('view=contact&id=' . (int) $ct->id); ?>"><?php echo $e(Greetings::contactLabel($ct)); ?></a><?php if ($ct->unsubscribed_at): ?> <span class="badge bg-secondary">διαγράφηκε από ενημερώσεις</span><?php endif; ?></td>
      <td class="text-muted small"><?php echo $e(Greetings::namedayLabel((string) $ct->nameday)); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
   </div>
  </div>
  <div class="card">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Πρόσφατες αποστολές</h2><a href="<?php echo Ui::url('view=campaigns'); ?>">Όλες</a></div>
   <div class="card-body">
    <?php if (!$this->rows): ?><p class="text-muted mb-0">Δεν υπάρχουν αποστολές ακόμα. Ξεκινήστε από ένα πρότυπο στις <a href="<?php echo Ui::url('view=campaigns'); ?>">Αποστολές</a>.</p>
    <?php else: ?>
    <table class="table table-sm mb-0"><tbody>
    <?php foreach ($this->rows as $k): ?>
     <tr><td><a href="<?php echo Ui::url('view=campaign&id=' . (int) $k->id); ?>"><?php echo $e($k->subject ?: '(χωρίς θέμα)'); ?></a></td>
      <td><?php echo Ui::status($k->status, Greetings::CAMPAIGN_STATUSES); ?></td>
      <td class="text-nowrap small"><?php echo $k->status === 'scheduled' ? 'για ' . $e(Greetings::datetimeGr($k->send_at)) : ((int) $k->sent_count . ' / ' . (int) $k->recipients . ' εστάλησαν'); ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
   </div>
  </div>
 </div>
 <div class="col-lg-5">
  <div class="card" id="gr-connection">
   <div class="card-header d-flex justify-content-between align-items-center"><h2>Σύνδεση email</h2>
    <?php if ($this->canAdmin): ?><a href="<?php echo $e(Ui::optionsUrl()); ?>">Ρυθμίσεις σύνδεσης</a><?php endif; ?></div>
   <div class="card-body">
    <dl class="gr-meta">
     <dt>Αποστολή μέσω</dt><dd><b><?php echo $e(Brevo::TRANSPORTS[$transport]); ?></b><?php if ((int) Greetings::setting('brevo_sandbox') === 1 && $transport !== 'joomla'): ?> <span class="badge bg-warning text-dark">sandbox – δεν παραδίδονται</span><?php endif; ?></dd>
     <?php if ($transport === 'brevo_api'): ?><dt>Κλειδί API</dt><dd><?php echo $hasKey ? '<code>' . $e(Brevo::masked(Brevo::apiKey())) . '</code>' : '<span class="badge bg-danger">Δεν έχει οριστεί</span>'; ?></dd><?php endif; ?>
     <?php if ($transport === 'smtp'): ?><dt>SMTP</dt><dd><?php echo $e(Greetings::setting('smtp_host') . ':' . (int) Greetings::setting('smtp_port')); ?></dd><?php endif; ?>
     <dt>Αποστολέας</dt><dd><?php echo $e($fromName . ' <' . $fromEmail . '>'); ?></dd>
    </dl>
    <?php if ($transport === 'joomla'): ?>
    <div class="alert alert-info">Τα email φεύγουν με τις ρυθμίσεις της Γενικής Διαμόρφωσης του Joomla.
     <?php if ($this->canAdmin): ?><br><b>Για σύνδεση με Brevo:</b> <a href="<?php echo $e(Ui::optionsUrl()); ?>">Σύνδεση &amp; Επιλογές</a> → «Αποστολή μέσω: Brevo – API» → επικολλήστε το κλειδί API → Αποθήκευση.<?php endif; ?></div>
    <?php elseif ($transport === 'brevo_api' && is_array($checked) && !empty($checked['lines'])): ?>
    <div class="alert alert-<?php echo !empty($checked['ok']) ? 'success' : 'warning'; ?> small">Τελευταίος έλεγχος (<?php echo $e(Greetings::datetimeGr((string) $checked['at'])); ?>):<br><?php echo implode('<br>', array_map($e, (array) $checked['lines'])); ?></div>
    <?php endif; ?>
    <?php if ($this->canAdmin): ?>
    <div class="gr-actions">
     <?php if ($transport !== 'joomla'): ?><?php echo Ui::button('connection.check', [], 'Έλεγχος σύνδεσης', '', 'btn btn-outline-primary btn-sm'); ?><?php endif; ?>
     <?php echo Ui::button('connection.test', [], 'Δοκιμαστικό στο email μου', '', 'btn btn-outline-secondary btn-sm'); ?>
     <?php if ($transport !== 'joomla' && $hasKey): ?><?php echo Ui::button('connection.webhook', [], 'Δημιουργία webhook στο Brevo', 'Να καταχωρηθεί το webhook αυτού του site στον λογαριασμό Brevo;', 'btn btn-outline-secondary btn-sm'); ?><?php endif; ?>
    </div>
    <?php endif; ?>
   </div>
  </div>
  <div class="card">
   <div class="card-header"><h2>Αυτόματη αποστολή</h2></div>
   <div class="card-body">
    <dl class="gr-meta">
     <dt>Ώρα ευχών</dt><dd><?php echo Greetings::sendTimeLabel() !== '' ? $e(Greetings::sendTimeLabel()) . ' (' . $e(Greetings::tz()->getName()) . ')' : 'οποιαδήποτε ώρα'; ?></dd>
     <dt>Ανά εκτέλεση</dt><dd><?php echo (int) Greetings::setting('batch_size'); ?> μηνύματα</dd>
     <dt>Εργασία</dt><dd><?php if ($s['task']): ?><?php echo (int) $s['task']->state === 1 ? '<span class="badge bg-success">Ενεργή</span>' : '<span class="badge bg-warning text-dark">Ανενεργή</span>'; ?> · επόμενη: <?php echo $e(Greetings::datetimeGr($s['task']->next_execution)); ?><?php else: ?><span class="badge bg-danger">Δεν υπάρχει</span><?php endif; ?></dd>
     <dt>Τελευταία εκτέλεση</dt><dd><?php echo $e(Greetings::datetimeGr($lastRun ?: null)); ?></dd>
     <?php if ($s['task'] && $s['lazy'] && !$s['webcron']): ?><dt>Σημείωση</dt><dd class="small text-muted">Η εργασία εκτελείται από τον Lazy Scheduler, δηλαδή όταν υπάρχουν επισκέψεις στο site. Για ακρίβεια ώρας ορίστε cron (Χρονοπρογραμματισμένες εργασίες → Επιλογές → Web Cron).</dd><?php endif; ?>
    </dl>
    <?php echo Ui::button('message.run', ['back' => 'view=dashboard'], 'Εκτέλεση τώρα', '', 'btn btn-primary'); ?>
    <p class="form-text mb-0">Στέλνει τις σημερινές ευχές (αγνοώντας την ώρα), τις προγραμματισμένες αποστολές που έφτασε η ώρα τους και την επόμενη παρτίδα της ουράς.</p>
   </div>
  </div>
  <div class="card">
   <div class="card-header"><h2>Γρήγορη αποστολή από πρότυπο</h2></div>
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
