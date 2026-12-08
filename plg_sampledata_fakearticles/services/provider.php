<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Sampledata.fakearticles
 * @copyright   (C) 2026 Brian Teeman
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Teeman\Plugin\SampleData\FakeArticles\Extension\FakeArticles;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(FakeArticles::class, function (Container $container) {
                $plugin = new FakeArticles(
                    (array) PluginHelper::getPlugin('sampledata', 'fakearticles')
                );
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            })
        );
    }
};
