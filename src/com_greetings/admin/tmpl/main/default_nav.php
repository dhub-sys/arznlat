<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$active = ['contact' => 'contacts', 'campaign' => 'campaigns', 'message' => 'messages'][$this->getLayout()] ?? $this->getLayout();
$items = ['dashboard' => 'Επισκόπηση', 'campaigns' => 'Αποστολές', 'namedays' => 'Ονομαστικές εορτές', 'contacts' => 'Επαφές', 'messages' => 'Ιστορικό'];
if ($this->canAdmin) {
    $items['settings'] = 'Ρυθμίσεις μηνυμάτων';
}
$failed = (int) ($this->counts['failed'] ?? 0);
?>
<nav class="gr-nav" aria-label="Ευχές & Αποστολές">
 <?php foreach ($items as $key => $label): ?>
 <a class="<?php echo $active === $key ? 'active' : ''; ?>" href="<?php echo Ui::url('view=' . $key); ?>"><?php echo Ui::e($label); ?><?php if ($key === 'messages' && $failed): ?><span class="badge bg-danger" title="Μηνύματα που απέτυχαν"><?php echo $failed; ?></span><?php endif; ?></a>
 <?php endforeach; ?>
 <?php if ($this->canAdmin): ?><a href="<?php echo Ui::e(Ui::optionsUrl()); ?>">Σύνδεση &amp; Επιλογές</a><?php endif; ?>
</nav>
