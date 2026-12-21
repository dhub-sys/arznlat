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
<?php echo $this->loadTemplate('top'); ?>
<section class="sp-dashboard-head">
  <div><span class="sp-eyebrow">Ευχές &amp; Αποστολές</span><h1>Ιστορικό μηνυμάτων</h1><p>Κάθε μήνυμα με το ακριβές περιεχόμενο που στάλθηκε. Τα αποτυχημένα ξαναδοκιμάζονται αυτόματα έως <?php echo Greetings::MAX_ATTEMPTS; ?> φορές.</p></div>
  <?php echo Ui::button('message.run', ['back' => 'view=messages'], 'Αποστολή ουράς τώρα', '', 'sp-primary-action'); ?>
</section>
<?php if ($campaign): ?><div class="sp-n-warning">Μηνύματα της αποστολής <a href="<?php echo Ui::url('view=campaign&id=' . (int) $campaign->id); ?>"><b><?php echo $e(Greetings::campaignTitle($campaign)); ?></b></a> · <a href="<?php echo Ui::url('view=messages'); ?>">όλα τα μηνύματα</a></div><?php endif; ?>
<?php if ($contact): ?><div class="sp-n-warning">Μηνύματα προς <a href="<?php echo Ui::url('view=contact&id=' . (int) $contact->id); ?>"><b><?php echo $e(Greetings::contactLabel($contact)); ?></b></a> · <a href="<?php echo Ui::url('view=messages'); ?>">όλα τα μηνύματα</a></div><?php endif; ?>
<div class="sp-card">
  <form class="sp-n-filters" method="get" action="index.php">
    <input type="hidden" name="option" value="<?php echo Greetings::OPTION; ?>"><input type="hidden" name="view" value="messages">
    <?php if ($f['campaign_id']): ?><input type="hidden" name="campaign_id" value="<?php echo (int) $f['campaign_id']; ?>"><?php endif; ?>
    <?php if ($f['contact_id']): ?><input type="hidden" name="contact_id" value="<?php echo (int) $f['contact_id']; ?>"><?php endif; ?>
    <input type="search" name="q" value="<?php echo $e($f['search']); ?>" placeholder="Email, θέμα, όνομα">
    <?php echo Ui::select('kind', Greetings::KINDS, $f['kind'], 'Όλοι οι τύποι'); ?>
    <?php echo Ui::select('status', Greetings::MESSAGE_STATUSES, $f['status'], 'Όλες οι καταστάσεις'); ?>
    <button class="btn btn-outline-secondary">Φιλτράρισμα</button>
    <a class="btn btn-outline-primary" href="<?php echo Ui::taskUrl('message.export', ltrim(substr($query, strlen('view=messages')), '&')); ?>">⭳ Excel</a>
    <span class="text-muted">Σε αναμονή: <?php echo (int) $this->counts['queued']; ?> · Απέτυχαν: <?php echo (int) $this->counts['failed']; ?></span>
  </form>
  <form method="post" action="<?php echo $e(Ui::url('', false)); ?>" id="gr-bulk"><input type="hidden" name="task" value="message.cancel"><?php echo HTMLHelper::_('form.token'); ?></form>
  <?php echo $this->loadTemplate('logtable'); ?>
  <div class="sp-n-actions"><span class="sp-n-help" style="align-self:center"><?php echo (int) $this->total; ?> μηνύματα</span>
   <button type="submit" form="gr-bulk" class="btn btn-sm btn-outline-danger" onclick="if(!document.querySelector('.gr-cid:checked')){alert('Επιλέξτε μηνύματα σε αναμονή.');return false;}return confirm('Ακύρωση των επιλεγμένων μηνυμάτων που περιμένουν να σταλούν;');">Ακύρωση επιλεγμένων</button></div>
  <?php echo Ui::pages($this->total, $this->page, 50, $query); ?>
</div>
<?php echo $this->loadTemplate('bottom'); ?>
