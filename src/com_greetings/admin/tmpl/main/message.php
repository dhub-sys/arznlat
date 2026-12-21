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
$current = $contact && $contact->email !== '' ? (string) $contact->email : (string) $m->to_email;
?>
<?php echo $this->loadTemplate('top'); ?>
<div class="sp-standalone-actions sp-offer-actions"><a class="btn btn-outline-secondary" href="<?php echo Ui::url('view=messages'); ?>">← Ιστορικό</a>
<?php if (in_array($m->status, ['failed', 'cancelled'], true)): ?><?php echo Ui::button('message.retry', ['id' => $m->id], 'Επανάληψη αποστολής', '', 'btn btn-outline-primary'); ?><?php endif; ?>
<?php if ($m->status === 'queued'): ?><?php echo Ui::button('message.cancel', ['id' => $m->id], 'Ακύρωση', 'Ακύρωση του μηνύματος;', 'btn btn-outline-danger'); ?><?php endif; ?></div>
<div class="sp-card">
  <h2>Μήνυμα #<?php echo (int) $m->id; ?></h2>
  <dl class="sp-n-meta">
    <dt>Προς</dt><dd><?php echo $e($m->to_email); ?><?php if ($contact): ?> · <a href="<?php echo Ui::url('view=contact&id=' . (int) $contact->id); ?>"><?php echo $e(Greetings::contactLabel($contact)); ?></a><?php endif; ?></dd>
    <dt>Θέμα</dt><dd><?php echo $e($m->subject); ?></dd>
    <dt>Τύπος</dt><dd><?php echo $e(Greetings::KINDS[$m->kind] ?? $m->kind); ?><?php if ($campaign): ?> · <a href="<?php echo Ui::url('view=campaign&id=' . (int) $campaign->id); ?>"><?php echo $e(Greetings::campaignTitle($campaign)); ?></a><?php endif; ?><?php echo (int) $m->manual ? ' · χειροκίνητα' : ''; ?></dd>
    <dt>Κατάσταση</dt><dd><?php echo Ui::status($m->status, Greetings::MESSAGE_STATUSES); ?> <?php echo $m->last_error ? '<small class="text-muted">' . $e($m->last_error) . '</small>' : ''; ?></dd>
    <dt>Προσπάθειες</dt><dd><?php echo (int) $m->attempts; ?></dd>
    <dt>Δημιουργία / Αποστολή</dt><dd><?php echo $e(Greetings::datetimeGr($m->created)); ?> / <?php echo $m->sent ? $e(Greetings::datetimeGr($m->sent)) : ($m->status === 'queued' ? 'σε αναμονή από ' . $e(Greetings::datetimeGr($m->scheduled)) : '—'); ?></dd>
  </dl>
  <?php echo Ui::preview((string) $m->body); ?>
</div>
<?php if ($m->kind !== 'test' && in_array($m->status, ['sent', 'failed', 'cancelled'], true)): ?>
<div class="sp-card">
  <h2>Αποστολή ξανά</h2>
  <p class="sp-n-help">Στέλνει τώρα ένα αντίγραφο αυτού του μηνύματος (ίδιο θέμα και κείμενο) — για περισσότερους παραλήπτες χωρίστε τα email με κόμμα — π.χ. αν το email ήταν λάθος και το διορθώσατε στην καρτέλα της επαφής.<?php if ($contact && strcasecmp($current, (string) $m->to_email) !== 0): ?> <b>Το email της επαφής έχει αλλάξει από τότε</b> (στάλθηκε στο <?php echo $e($m->to_email); ?>).<?php endif; ?></p>
  <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" class="sp-n-filters">
   <input type="text" name="to" required size="40" title="Για περισσότερους παραλήπτες χωρίστε τα email με κόμμα" value="<?php echo $e($current); ?>" aria-label="Email παραλήπτη">
   <input type="hidden" name="id" value="<?php echo (int) $m->id; ?>"><input type="hidden" name="task" value="message.resend"><?php echo HTMLHelper::_('form.token'); ?>
   <button class="btn btn-primary" onclick="return confirm('Αποστολή του μηνύματος στο ' + this.form.to.value + ';')">Αποστολή ξανά</button>
  </form>
</div>
<?php endif; ?>
<?php echo $this->loadTemplate('bottom'); ?>
