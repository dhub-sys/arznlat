<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/**
 * Opening of every screen: the workspace of the Dashboard (Ευχές & Αποστολές) with its section
 * switcher, inside Joomla's administrator (Joomla's own sidebar stays on the left).
 *
 * @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this
 */
$e = [Ui::class, 'e'];
$layout = $this->getLayout();
$active = ['contact' => 'contacts', 'campaign' => 'campaigns', 'message' => 'messages'][$layout] ?? $layout;
$groups = [
    '' => ['dashboard' => 'Επισκόπηση'],
    'Αποστολές' => ['campaigns' => 'Μαζικές αποστολές', 'namedays' => 'Ονομαστικές εορτές'],
    'Παραλήπτες & ιστορικό' => ['contacts' => 'Επαφές', 'messages' => 'Ιστορικό μηνυμάτων'],
];
if ($this->canAdmin) {
    $groups['Ρυθμίσεις'] = ['settings' => 'Ρυθμίσεις ευχών & αποστολής'];
}
$current = '';
foreach ($groups as $g) {
    if (isset($g[$active])) $current = $g[$active];
}
$failed = (int) ($this->counts['failed'] ?? 0);
?>
<div class="sp-saas-root sp-gr">
<section class="sp-workspace sp-offers-workspace">
 <div class="sp-n-toolbar" id="sp-n-toolbar">
  <details class="sp-n-switch">
   <summary><span class="sp-n-switch-k">Ευχές &amp; Αποστολές</span><strong><?php echo $e($current); ?></strong><?php if ($failed): ?><span class="sp-offer-status is-rejected" title="Μηνύματα που απέτυχαν"><?php echo $failed; ?></span><?php endif; ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary>
   <div class="sp-n-switch-menu">
    <?php foreach ($groups as $gTitle => $gItems): ?>
    <div class="sp-n-switch-group"><?php if ($gTitle !== ''): ?><span><?php echo $e($gTitle); ?></span><?php endif; ?>
     <?php foreach ($gItems as $key => $label): ?><a class="<?php echo $active === $key ? 'is-active' : ''; ?>" href="<?php echo Ui::url('view=' . $key); ?>"><?php echo $e($label); ?><?php if ($key === 'messages' && $failed): ?> <span class="sp-offer-status is-rejected"><?php echo $failed; ?></span><?php endif; ?></a><?php endforeach; ?>
    </div>
    <?php endforeach; ?>
   </div>
  </details>
 </div>
 <script>function spSubmit(task){var f=document.getElementById('adminForm');if(!f)return;if(!f.reportValidity||f.reportValidity()){f.querySelector('input[name="task"]').value=task;f.submit();}}</script>
 <script>window.spCustomVariables=function(){return <?php echo json_encode([['{greeting}', 'Προσφώνηση'], ['{client_name}', 'Όνομα επαφής'], ['{client_company}', 'Εταιρεία επαφής'], ['{client_email}', 'Email επαφής'], ['{company}', 'Η επωνυμία σας'], ['{photo}', 'Φωτογραφία / κάρτα (αποστολές)'], ['{banner}', 'Πλαίσιο «Χρόνια Πολλά!» (ευχές εορτής)']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;};</script>
