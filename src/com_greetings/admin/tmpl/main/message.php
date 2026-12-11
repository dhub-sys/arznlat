<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Dazzlink\Component\Greetings\Administrator\Helper\Ui;
use Joomla\CMS\HTML\HTMLHelper;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$e = [Ui::class, 'e'];
$m = $this->selected;
$contact = (int) $m->contact_id ? Greetings::contact((int) $m->contact_id) : null;
$campaign = (int) $m->campaign_id ? Greetings::campaign((int) $m->campaign_id) : null;
?>
<div class="gr-app">
<?php echo $this->loadTemplate('nav'); ?>
<div class="card"><div class="card-header"><h2><?php echo $e($m->subject); ?></h2></div><div class="card-body">
 <dl class="gr-meta">
  <dt>Προς</dt><dd><?php echo $e($m->to_email); ?><?php if ($contact): ?> · <a href="<?php echo Ui::url('view=contact&id=' . (int) $contact->id); ?>"><?php echo $e(Greetings::contactLabel($contact)); ?></a><?php endif; ?></dd>
  <dt>Είδος</dt><dd><?php echo $e(Greetings::KINDS[$m->kind] ?? $m->kind); ?><?php if ($campaign): ?> · <a href="<?php echo Ui::url('view=campaign&id=' . (int) $campaign->id); ?>"><?php echo $e($campaign->subject); ?></a><?php endif; ?><?php echo (int) $m->manual ? ' · χειροκίνητα' : ''; ?></dd>
  <dt>Κατάσταση</dt><dd><?php echo Ui::status($m->status, Greetings::MESSAGE_STATUSES); ?><?php echo Ui::provider($m->provider_status ?? ''); ?> <?php echo (int) $m->attempts; ?> προσπάθειες</dd>
  <dt>Δημιουργία</dt><dd><?php echo $e(Greetings::datetimeGr($m->created)); ?></dd>
  <dt>Αποστολή</dt><dd><?php echo $m->sent ? $e(Greetings::datetimeGr($m->sent)) : ($m->status === 'queued' ? 'σε αναμονή από ' . $e(Greetings::datetimeGr($m->scheduled)) : '—'); ?></dd>
  <?php if (!empty($m->provider_id)): ?><dt>Brevo message-id</dt><dd><code><?php echo $e($m->provider_id); ?></code></dd><?php endif; ?>
  <?php if ($m->last_error): ?><dt>Σφάλμα</dt><dd class="text-danger"><?php echo $e($m->last_error); ?></dd><?php endif; ?>
 </dl>
 <div class="gr-actions">
  <?php if (in_array($m->status, ['failed', 'cancelled'], true)): ?><?php echo Ui::button('message.retry', ['id' => $m->id], 'Νέα προσπάθεια τώρα', '', 'btn btn-primary'); ?><?php endif; ?>
  <?php if ($m->status === 'queued'): ?><?php echo Ui::button('message.cancel', ['id' => $m->id], 'Ακύρωση', 'Ακύρωση του μηνύματος;', 'btn btn-outline-danger'); ?><?php endif; ?>
  <?php if ($m->kind !== 'test'): ?>
  <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" class="gr-actions ms-auto" onsubmit="return confirm('Αποστολή αντιγράφου του μηνύματος στη διεύθυνση αυτή τώρα;');">
   <input class="form-control w-auto" type="email" name="to" required placeholder="Αποστολή ξανά σε…" value="<?php echo $e($contact && strcasecmp((string) $contact->email, (string) $m->to_email) !== 0 ? $contact->email : ''); ?>">
   <button class="btn btn-outline-primary" type="submit" name="task" value="message.resend">Αποστολή ξανά</button>
   <input type="hidden" name="id" value="<?php echo (int) $m->id; ?>"><?php echo HTMLHelper::_('form.token'); ?>
  </form>
  <?php endif; ?>
 </div>
</div></div>
<div class="card"><div class="card-header"><h2>Το μήνυμα</h2></div><div class="card-body"><?php echo Ui::preview((string) $m->body); ?></div></div>
</div>
