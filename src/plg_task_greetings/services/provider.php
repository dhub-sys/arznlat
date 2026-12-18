<?php
\defined('_JEXEC') or die;

use Dazzlink\Plugin\Task\Greetings\Extension\Greetings;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

// The plugin's own classes and the component's helpers, also with a stale namespace map.
foreach ([
    'Dazzlink\\Plugin\\Task\\Greetings' => JPATH_PLUGINS . '/task/greetings/src',
    'Dazzlink\\Component\\Greetings\\Administrator' => JPATH_ADMINISTRATOR . '/components/com_greetings/src',
] as $ns => $dir) {
    if (is_dir($dir)) {
        \JLoader::registerNamespace($ns, $dir);
    }
}

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new Greetings((array) PluginHelper::getPlugin('task', 'greetings'));
                $plugin->setApplication(Factory::getApplication());
                return $plugin;
            }
        );
    }
};
