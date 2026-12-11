<?php
namespace Dazzlink\Plugin\Task\Greetings\Extension;

\defined('_JEXEC') or die;

use Dazzlink\Component\Greetings\Administrator\Helper\Greetings as Helper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

/**
 * Scheduled Task routine "Ευχές & Αποστολές – Αποστολή email": each run queues the scheduled
 * campaigns whose time has come and today's name day wishes (from the send time on), then
 * sends the next batch of the queue. Recommended: every 5 minutes.
 */
final class Greetings extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    protected const TASKS_MAP = [
        'greetings.run' => [
            'langConstPrefix' => 'PLG_TASK_GREETINGS_RUN',
            'method'          => 'runGreetings',
        ],
    ];

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList' => 'advertiseRoutines',
            'onExecuteTask'     => 'standardRoutineHandler',
        ];
    }

    protected function runGreetings(ExecuteTaskEvent $event): int
    {
        if (!class_exists(Helper::class)) {
            $this->logTask('The component Ευχές & Αποστολές (com_greetings) is not installed.', 'error');
            return Status::KNOCKOUT;
        }
        try {
            $r = Helper::run();
            $this->logTask(sprintf('Queued: %d, sent: %d, failed: %d', $r['queued'], $r['sent'], $r['failed']));
            return Status::OK;
        } catch (\Throwable $e) {
            $this->logTask($e->getMessage(), 'error');
            return Status::KNOCKOUT;
        }
    }
}
