<?php
namespace Dazzlink\Component\Greetings\Administrator\Controller;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Shared helpers of the task controllers. Every change is POST + form token; the component
 * dispatcher already requires core.manage, settings and imports require core.admin.
 */
abstract class AbstractTaskController extends BaseController
{
    protected function guard(string $permission = 'core.manage'): void
    {
        if (strtoupper($this->input->getMethod()) !== 'POST') {
            throw new \RuntimeException('Method not allowed', 405);
        }
        $this->checkToken('post');
        $this->allow($permission);
        // Messages queued from the administrator are manual (the scheduled task is not a controller).
        Greetings::$manual = true;
    }

    protected function allow(string $permission): void
    {
        if (!$this->app->getIdentity()->authorise($permission, Greetings::OPTION)) {
            throw new \RuntimeException($this->app->getLanguage()->_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    protected function db()
    {
        return Factory::getContainer()->get('DatabaseDriver');
    }

    protected function msg(string $text, string $type = 'message'): void
    {
        $this->app->enqueueMessage($text, $type);
    }

    /** Redirect inside the component: "view=campaign&id=3#fragment". */
    protected function go(string $query): void
    {
        [$query, $fragment] = array_pad(explode('#', $query, 2), 2, '');
        $this->setRedirect(Route::_('index.php?option=' . Greetings::OPTION . ($query !== '' ? '&' . ltrim($query, '&') : ''), false) . ($fragment !== '' ? '#' . $fragment : ''));
    }

    protected function str(string $name, int $max = 190): string
    {
        return mb_substr(trim((string) $this->input->post->getString($name, '')), 0, $max);
    }

    /** Light-markup text (rendered and escaped when shown). */
    protected function text(string $name, int $max = 50000): string
    {
        return mb_substr(str_replace(["\r\n", "\r"], "\n", (string) $this->input->post->get($name, '', 'raw')), 0, $max);
    }

    /** "#rrggbb" from a colour field, '' (= default) otherwise. */
    protected function hex(string $name): string
    {
        $v = strtolower(trim((string) $this->input->post->getString($name, '')));
        return preg_match('/^#[0-9a-f]{6}$/', $v) ? $v : '';
    }

    protected function email(string $name): string
    {
        $v = trim((string) $this->input->post->getString($name, ''));
        return $v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '';
    }

    /** INSERT or UPDATE $fields (column => PHP value) and return the id. */
    protected function store(string $table, array $fields, int $id): int
    {
        $db = $this->db();
        $now = Greetings::now();
        $fields['modified'] = $now;
        if (!$id) {
            $fields['created'] = $now;
        }
        $obj = (object) $fields;
        if ($id) {
            $obj->id = $id;
            $db->updateObject($table, $obj, 'id', true);
            return $id;
        }
        $db->insertObject($table, $obj, 'id');
        return (int) $obj->id;
    }

    /** The signed-in administrator as a "contact" for previews and tests. */
    protected function me(): object
    {
        $u = $this->app->getIdentity();
        return (object) ['id' => 0, 'name' => (string) $u->name, 'company' => '', 'email' => Greetings::testRecipients((string) $u->email), 'salutation' => '', 'status' => 'active', 'unsubscribed_at' => null, 'lang' => Greetings::defaultLang()];
    }

    /**
     * An uploaded image (PNG / JPG / GIF, up to $maxMb MB) saved in images/greetings/$folder.
     * Returns its path, null when nothing was uploaded or it was rejected (with a message).
     */
    protected function saveImage(string $field, string $folder = 'cards', int $maxMb = 3): ?string
    {
        $upload = $this->input->files->get($field, null, 'raw');
        if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $tmp = (string) ($upload['tmp_name'] ?? '');
        $info = (int) $upload['error'] === UPLOAD_ERR_OK && is_uploaded_file($tmp) && (int) $upload['size'] <= $maxMb * 1024 * 1024 ? @getimagesize($tmp) : false;
        $ext = $info ? ([IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif'][$info[2]] ?? '') : '';
        if ($ext === '') {
            $this->msg('Η εικόνα πρέπει να είναι PNG, JPG ή GIF έως ' . $maxMb . ' MB.', 'error');
            return null;
        }
        $rel = 'images/greetings/' . $folder . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dir = JPATH_ROOT . '/images/greetings/' . $folder;
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!@move_uploaded_file($tmp, JPATH_ROOT . '/' . $rel)) {
            $this->msg('Δεν ήταν δυνατή η αποθήκευση της εικόνας στο ' . $dir . '.', 'error');
            return null;
        }
        @chmod(JPATH_ROOT . '/' . $rel, 0644);
        return $rel;
    }
}
