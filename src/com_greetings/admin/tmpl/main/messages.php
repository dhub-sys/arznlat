<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$f = $this->filters;
$query = 'view=messages' . ($f['kind'] ? '&kind=' . $f['kind'] : '') . ($f['status'] ? '&status=' . $f['status'] : '') . ($f['campaign_id'] ? '&campaign_id=' . $f['campaign_id'] : '')
    . ($f['contact_id'] ? '&contact_id=' . $f['contact_id'] : '') . ($f['search'] !== '' ? '&q=' . rawurlencode($f['search']) : '');
$campaign = $f['campaign_id'] ? Greetings::campaign((int) $f['campaign_id']) : null;
$contact = $f['contact_id'] ? Greetings::contact((int) $f['contact_id']) : null;
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>

<form method="get" action="index.php" class="card"><div class="card-body gr-actions">
 <input type="hidden" name="option" value="com_greetings"><input type="hidden" name="view" value="messages">
 <?php if ($f['campaign_id']): ?><input type="hidden" name="campaign_id" value="<?php echo (int) $f['campaign_id']; ?>"><?php endif; ?>
 <?php if ($f['contact_id']): ?><input type="hidden" name="contact_id" value="<?php echo (int) $f['contact_id']; ?>"><?php endif; ?>
 <input class="form-control w-auto" type="search" name="q" value="<?php echo $e($f['search']); ?>" placeholder="Email, θέμα, όνομα">
 <?php echo Ui::select('kind', Greetings::KINDS, $f['kind'], 'Όλα τα είδη', 'class="form-select w-auto"'); ?>
 <?php echo Ui::select('status', Greetings::MESSAGE_STATUSES, $f['status'], 'Όλες οι καταστάσεις', 'class="form-select w-auto"'); ?>
 <button class="btn btn-primary" type="submit">Φίλτρο</button>
 <a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=messages'); ?>">Καθαρισμός</a>
 <span class="ms-auto"><?php echo Ui::button('message.run', ['back' => 'view=messages'], 'Εκτέλεση τώρα', '', 'btn btn-outline-primary'); ?></span>
</div></form>
<?php if ($campaign): ?><div class="alert alert-info">Μηνύματα της αποστολής <a href="<?php echo Ui::url('view=campaign&id=' . (int) $campaign->id); ?>"><?php echo $e($campaign->subject); ?></a>.</div><?php endif; ?>
<?php if ($contact): ?><div class="alert alert-info">Μηνύματα προς <a href="<?php echo Ui::url('view=contact&id=' . (int) $contact->id); ?>"><?php echo $e(Greetings::contactLabel($contact)); ?></a>.</div><?php endif; ?>

<form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="adminForm" name="adminForm">
<div class="card"><div class="card-body">
 <div class="table-responsive"><table class="table table-striped align-middle">
  <thead><tr><th class="w-1"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.gr-cid').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Επιλογή όλων"></th>
   <th>Δημιουργία</th><th>Είδος</th><th>Προς</th><th>Θέμα</th><th>Κατάσταση</th><th>Αποστολή</th></tr></thead>
  <tbody>
  <?php foreach ($this->rows as $m): ?>
   <tr>
    <td><?php if ($m->status === 'queued'): ?><input type="checkbox" class="form-check-input gr-cid" name="cid[]" value="<?php echo (int) $m->id; ?>" aria-label="Επιλογή"><?php endif; ?></td>
    <td class="text-nowrap small"><?php echo $e(Greetings::datetimeGr($m->created)); ?></td>
    <td class="small"><?php echo $e(Greetings::KINDS[$m->kind] ?? $m->kind); ?></td>
    <td><?php echo $e($m->to_email); ?><?php if ($m->contact_name): ?><br><small class="text-muted"><?php echo $e($m->contact_name); ?></small><?php endif; ?></td>
    <td><a href="<?php echo Ui::url('view=message&id=' . (int) $m->id); ?>"><?php echo $e($m->subject); ?></a><?php if ($m->last_error && $m->status !== 'sent'): ?><br><small class="text-danger"><?php echo $e(mb_substr((string) $m->last_error, 0, 160)); ?></small><?php endif; ?></td>
    <td><?php echo Ui::status($m->status, Greetings::MESSAGE_STATUSES); ?><?php echo Ui::provider($m->provider_status ?? ''); ?><?php if ((int) $m->attempts > 1): ?> <small class="text-muted"><?php echo (int) $m->attempts; ?> προσπ.</small><?php endif; ?></td>
    <td class="text-nowrap small"><?php echo $m->sent ? $e(Greetings::datetimeGr($m->sent)) : ($m->status === 'queued' ? 'από ' . $e(Greetings::datetimeGr($m->scheduled)) : '—'); ?></td>
   </tr>
  <?php endforeach; ?>
  <?php if (!$this->rows): ?><tr><td colspan="7" class="text-muted">Δεν υπάρχουν μηνύματα.</td></tr><?php endif; ?>
  </tbody>
 </table></div>
 <div class="gr-actions">
  <span class="text-muted"><?php echo (int) $this->total; ?> μηνύματα</span>
  <button type="submit" name="task" value="message.cancel" class="btn btn-sm btn-outline-danger ms-auto" onclick="if(!document.querySelector('.gr-cid:checked')){alert('Επιλέξτε μηνύματα σε αναμονή.');return false;}return confirm('Ακύρωση των επιλεγμένων μηνυμάτων που περιμένουν να σταλούν;');">Ακύρωση επιλεγμένων</button>
 </div>
 <?php echo Ui::pages($this->total, $this->page, 50, $query); ?>
</div></div>
<?php echo HTMLHelper::_('form.token'); ?>
</form>
</div>
