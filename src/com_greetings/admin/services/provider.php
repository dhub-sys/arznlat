<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

// Our classes are found even when Joomla's namespace map (administrator/cache/autoload_psr4.php)
// is stale, e.g. right after an update on a server with OPcache, which would end in
// "Invalid controller class: display".
foreach ([
    'Dazzlink\\Component\\Greetings\\Administrator' => JPATH_ADMINISTRATOR . '/components/com_greetings/src',
    'Dazzlink\\Component\\Greetings\\Site' => JPATH_SITE . '/components/com_greetings/src',
] as $ns => $dir) {
    if (is_dir($dir)) {
        \JLoader::registerNamespace($ns, $dir);
    }
}

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Dazzlink\\Component\\Greetings'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Dazzlink\\Component\\Greetings'));
        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new MVCComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                return $component;
            }
        );
    }
};
