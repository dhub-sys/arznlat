<?php
/**
 * Package installer of Ευχές & Αποστολές: enables the task plugin and, on a new installation,
 * creates the Scheduled Task "Ευχές & Αποστολές" (every 5 minutes) when there is none.
 */
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;

class Pkg_GreetingsInstallerScript
{
    public function preflight($type, $parent): bool
    {
        if ($type !== 'uninstall' && version_compare(PHP_VERSION, '8.1', '<')) {
            Factory::getApplication()->enqueueMessage('Ευχές & Αποστολές: απαιτείται PHP 8.1 ή νεότερη.', 'error');
            return false;
        }
        return true;
    }

    public function postflight($type, $parent): bool
    {
        if ($type === 'uninstall') {
            return true;
        }
        $db = Factory::getContainer()->get('DatabaseDriver');
        $this->refreshNamespaceMap();
        $this->ensureTables($db);
        $this->ensureColumns($db);
        $this->moveMessageSettings($db);
        try {
            $q = (method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true))
                ->update($db->quoteName('#__extensions'))->set($db->quoteName('enabled') . '=1')
                ->where($db->quoteName('type') . '=' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . '=' . $db->quote('task'))
                ->where($db->quoteName('element') . '=' . $db->quote('greetings'));
            $db->setQuery($q)->execute();
        } catch (\Throwable $e) {
        }
        $this->ensureTask($db);
        return true;
    }

    /**
     * Rebuilds Joomla's namespace map (administrator/cache/autoload_psr4.php) and drops the cached
     * copies of the updated files from OPcache, so the new version is used at once.
     */
    private function refreshNamespaceMap(): void
    {
        try {
            if (!class_exists('JNamespacePsr4Map')) {
                \JLoader::register('JNamespacePsr4Map', JPATH_LIBRARIES . '/namespacemap.php');
            }
            (new \JNamespacePsr4Map())->create();
        } catch (\Throwable $e) {
        }
        if (function_exists('opcache_invalidate')) {
            $files = [JPATH_CACHE . '/autoload_psr4.php', JPATH_ADMINISTRATOR . '/cache/autoload_psr4.php'];
            foreach ([JPATH_ADMINISTRATOR . '/components/com_greetings', JPATH_SITE . '/components/com_greetings', JPATH_PLUGINS . '/task/greetings'] as $dir) {
                if (!is_dir($dir)) {
                    continue;
                }
                foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $f) {
                    if (substr((string) $f, -4) === '.php') {
                        $files[] = (string) $f;
                    }
                }
            }
            foreach (array_unique($files) as $f) {
                if (is_file($f)) {
                    @opcache_invalidate($f, true);
                }
            }
        }
    }

    /** Runs the component's install SQL (CREATE TABLE IF NOT EXISTS) so no table is missing, whatever path the installer took. */
    private function ensureTables($db): void
    {
        $file = JPATH_ADMINISTRATOR . '/components/com_greetings/sql/install.mysql.utf8mb4.sql';
        if (!is_file($file)) {
            return;
        }
        foreach ($db->splitSql((string) file_get_contents($file)) as $sql) {
            $sql = trim($sql);
            if ($sql === '') {
                continue;
            }
            try {
                $db->setQuery($sql)->execute();
            } catch (\Throwable $e) {
                Factory::getApplication()->enqueueMessage('Ευχές & Αποστολές: ' . $e->getMessage(), 'error');
            }
        }
    }

    /** Columns added after 1.0.1 (an ALTER that runs only when the column is missing). */
    private function ensureColumns($db): void
    {
        $add = [
            '#__greetings_contacts' => [
                'greeting_emails' => "ADD COLUMN `greeting_emails` varchar(1000) NOT NULL DEFAULT '' AFTER `group_names`",
            ],
        ];
        foreach ($add as $table => $columns) {
            try {
                $have = array_change_key_case($db->getTableColumns($table, false));
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($columns as $name => $sql) {
                if (isset($have[$name])) {
                    continue;
                }
                try {
                    $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ' . $sql)->execute();
                } catch (\Throwable $e) {
                    Factory::getApplication()->enqueueMessage('Ευχές & Αποστολές: ' . $e->getMessage(), 'error');
                }
            }
        }
    }

    /** Keys of the component Options (the same list as Greetings::COMPONENT_KEYS). */
    private const COMPONENT_KEYS = [
        'from_name', 'from_email', 'reply_to', 'archive_email',
        'timezone', 'send_time', 'batch_size', 'bulk_rate_count', 'bulk_rate_minutes',
    ];

    /**
     * 1.2.0: the message settings move from the component parameters to #__greetings_settings
     * (saving the Options would otherwise wipe them). Bank accounts and the Brevo/SMTP settings of 1.1–1.2 are dropped.
     */
    private function moveMessageSettings($db): void
    {
        try {
            $q = (method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true))
                ->select([$db->quoteName('extension_id'), $db->quoteName('params')])->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . '=' . $db->quote('component'))->where($db->quoteName('element') . '=' . $db->quote('com_greetings'));
            $row = $db->setQuery($q)->loadObject();
            if (!$row) {
                return;
            }
            $params = json_decode((string) $row->params, true);
            if (!is_array($params)) {
                return;
            }
            $keep = [];
            foreach ($params as $k => $v) {
                if (in_array($k, self::COMPONENT_KEYS, true) || $k === 'rules') {
                    $keep[$k] = $v;
                } elseif (!preg_match('/^(bank_|brevo_|smtp_|mail_transport|connection_status|webhook_url)/', (string) $k)) {
                    // INSERT IGNORE: a value already moved is not overwritten.
                    $db->setQuery('INSERT IGNORE INTO ' . $db->quoteName('#__greetings_settings') . ' (' . $db->quoteName('name') . ',' . $db->quoteName('value') . ') VALUES ('
                        . $db->quote((string) $k) . ',' . $db->quote(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . ')')->execute();
                }
            }
            $q = (method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true))
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('params') . '=' . $db->quote(json_encode((object) $keep, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)))
                ->where($db->quoteName('extension_id') . '=' . (int) $row->extension_id);
            $db->setQuery($q)->execute();
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage('Ευχές & Αποστολές: ' . $e->getMessage(), 'error');
        }
    }

    /** One Scheduled Task of type greetings.run, every 5 minutes (created through com_scheduler's own model). */
    private function ensureTask($db): void
    {
        $app = Factory::getApplication();
        try {
            $q = (method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true))
                ->select('COUNT(*)')->from($db->quoteName('#__scheduler_tasks'))->where($db->quoteName('type') . '=' . $db->quote('greetings.run'));
            if ((int) $db->setQuery($q)->loadResult() > 0) {
                return;
            }
            $model = $app->bootComponent('com_scheduler')->getMVCFactory()->createModel('Task', 'Administrator', ['ignore_request' => true]);
            $ok = $model && $model->save([
                'id' => 0,
                'title' => 'Ευχές & Αποστολές',
                'type' => 'greetings.run',
                'state' => 1,
                'execution_rules' => ['rule-type' => 'interval-minutes', 'interval-minutes' => '5', 'exec-day' => gmdate('d'), 'exec-time' => gmdate('H:i')],
                'params' => ['individual_log' => false, 'log_file' => '', 'notifications' => ['success_mail' => '0', 'failure_mail' => '0', 'fatal_failure_mail' => '1', 'orphan_mail' => '1']],
                'note' => 'Προγραμματισμένες αποστολές, ευχές ονομαστικής εορτής και ουρά email.',
            ]);
            if ($ok) {
                $app->enqueueMessage('Ευχές & Αποστολές: δημιουργήθηκε η χρονοπρογραμματισμένη εργασία «Ευχές & Αποστολές» (κάθε 5 λεπτά).');
                return;
            }
        } catch (\Throwable $e) {
        }
        $app->enqueueMessage('Ευχές & Αποστολές: δημιουργήστε μια χρονοπρογραμματισμένη εργασία τύπου «Ευχές & Αποστολές – Αποστολή email» με επανάληψη κάθε 5 λεπτά (Σύστημα → Χρονοπρογραμματισμένες εργασίες).', 'warning');
    }
}
