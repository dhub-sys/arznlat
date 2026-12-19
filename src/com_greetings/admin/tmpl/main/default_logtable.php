<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** The messages table of the Dashboard (Ιστορικό and the contact card). @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$isLog = $this->getLayout() === 'messages';
$rows = $isLog ? $this->rows : $this->messages;
?>
<div class="table-responsive"><table class="table sp-offer-table">
  <thead><tr><?php if ($isLog): ?><th style="width:1%"><input type="checkbox" form="gr-bulk" onclick="document.querySelectorAll('.gr-cid').forEach(function(c){c.checked=this.checked}.bind(this))" aria-label="Επιλογή όλων" title="Επιλογή όλων των μηνυμάτων σε αναμονή"></th><?php endif; ?><th>Ημερομηνία</th><th>Προς</th><th>Τύπος</th><th>Θέμα</th><th>Κατάσταση</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $m): ?>
    <?php $when = $m->sent ?: ($m->status === 'queued' ? $m->scheduled : $m->created); ?>
    <tr>
      <?php if ($isLog): ?><td><?php if ($m->status === 'queued'): ?><input type="checkbox" class="gr-cid" form="gr-bulk" name="cid[]" value="<?php echo (int) $m->id; ?>" aria-label="Επιλογή"><?php endif; ?></td><?php endif; ?>
      <td><?php echo $e(Greetings::datetimeGr($when)); ?></td>
      <td><?php echo $e($m->to_email); ?><?php if (!empty($m->contact_name)): ?><br><small class="text-muted"><?php echo $e($m->contact_name); ?></small><?php endif; ?></td>
      <td><?php echo $e(Greetings::KINDS[$m->kind] ?? $m->kind); ?></td>
      <td><?php echo $e($m->subject); ?></td>
      <td><?php echo Ui::status($m->status, Greetings::MESSAGE_STATUSES); ?><?php if ((int) $m->attempts > 1): ?> <small class="text-muted"><?php echo (int) $m->attempts; ?> προσπ.</small><?php endif; ?><?php if ($m->last_error && $m->status !== 'sent'): ?><br><small class="text-muted"><?php echo $e(mb_substr((string) $m->last_error, 0, 160)); ?></small><?php endif; ?></td>
      <td class="sp-num sp-row-actions">
        <a class="btn btn-sm btn-outline-primary" href="<?php echo Ui::url('view=message&id=' . (int) $m->id); ?>">Προβολή</a>
        <?php if (in_array($m->status, ['failed', 'cancelled'], true)): ?><?php echo Ui::button('message.retry', ['id' => $m->id], 'Επανάληψη', '', 'btn btn-sm btn-outline-secondary'); ?><?php endif; ?>
        <?php if ($m->status === 'queued'): ?><?php echo Ui::button('message.cancel', ['id' => $m->id], 'Ακύρωση', 'Ακύρωση του μηνύματος;', 'btn btn-sm btn-outline-danger'); ?><?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="<?php echo $isLog ? 7 : 6; ?>" class="text-muted">Δεν υπάρχουν μηνύματα.</td></tr><?php endif; ?>
  </tbody>
</table></div>
