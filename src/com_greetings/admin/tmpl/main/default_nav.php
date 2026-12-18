<?php
\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Ui;

/** @var \Dazzlink\Component\Greetings\Administrator\View\Main\HtmlView $this */
$layout = $this->getLayout();
$active = ['contact' => 'contacts', 'campaign' => 'campaigns', 'message' => 'messages'][$layout] ?? $layout;
$items = ['dashboard' => 'Επισκόπηση', 'campaigns' => 'Μαζικές αποστολές', 'namedays' => 'Ονομαστικές εορτές', 'contacts' => 'Επαφές', 'messages' => 'Ιστορικό'];
if ($this->canAdmin) {
    $items['settings'] = 'Ρυθμίσεις μηνυμάτων';
}
// One line under the menu: what this page is for.
$intro = [
    'dashboard' => 'Η κατάσταση με μια ματιά: τι περιμένει να σταλεί, ποιος γιορτάζει και τι χρειάζεται ρύθμιση.',
    'campaigns' => 'Ευχές ή ενημερώσεις προς πολλές επαφές μαζί. Φτιάξτε, δοκιμάστε στο email σας και στείλτε τώρα ή σε ορισμένη ημερομηνία.',
    'campaign' => 'Τρία βήματα: γράψτε το μήνυμα, διαλέξτε παραλήπτες, και στείλτε (ή προγραμματίστε). Πρώτα δείτε την προεπισκόπηση και στείλτε δοκιμή στο email σας.',
    'namedays' => 'Ποιος γιορτάζει και πότε. Οι ευχές στέλνονται αυτόματα την ημέρα της γιορτής, στην ώρα αποστολής.',
    'contacts' => 'Οι παραλήπτες σας. Προσθέστε τους έναν-έναν ή όλους μαζί από Excel, με ομάδες και ονομαστική εορτή.',
    'contact' => 'Τα στοιχεία της επαφής. Η προσφώνηση και η ονομαστική εορτή χρησιμοποιούνται στα μηνύματα.',
    'messages' => 'Κάθε email που εστάλη, περιμένει ή απέτυχε. Από εδώ ξαναστέλνετε ή ακυρώνετε.',
    'message' => 'Ένα μήνυμα όπως εστάλη (ή θα σταλεί).',
    'settings' => 'Κείμενα και εμφάνιση των μηνυμάτων: ευχές ονομαστικής εορτής, προσφώνηση, λογότυπο, χρώματα, υποσέλιδο.',
][$layout] ?? '';
$failed = (int) ($this->counts['failed'] ?? 0);
?>
<nav class="gr-nav" aria-label="Ευχές & Αποστολές">
 <?php foreach ($items as $key => $label): ?>
 <a class="<?php echo $active === $key ? 'active' : ''; ?>"<?php echo $active === $key ? ' aria-current="page"' : ''; ?> href="<?php echo Ui::url('view=' . $key); ?>"><?php echo Ui::e($label); ?><?php if ($key === 'messages' && $failed): ?><span class="badge bg-danger" title="Μηνύματα που απέτυχαν"><?php echo $failed; ?></span><?php endif; ?></a>
 <?php endforeach; ?>
 <?php if ($this->canAdmin): ?><a class="gr-nav-options" href="<?php echo Ui::e(Ui::optionsUrl()); ?>">⚙ Επιλογές αποστολής</a><?php endif; ?>
</nav>
<?php if ($intro !== ''): ?><p class="gr-intro"><?php echo Ui::e($intro); ?></p><?php endif; ?>
