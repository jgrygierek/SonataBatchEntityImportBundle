<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle;

use JG\BatchEntityImportBundle\Import\ImportHandler;
use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;
use JG\SonataBatchEntityImportBundle\Admin\AdminImportExtension;
use JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface;
use JG\SonataBatchEntityImportBundle\Controller\ImportCrudController;
use Psr\Container\ContainerInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

final class SonataBatchEntityImportBundle extends AbstractBundle
{
    public const string CONFIGURATION_TAG = 'sonata.batch_entity_import.configuration';

    private const string DOCUMENTATION_URL = 'https://github.com/jgrygierek/SonataBatchEntityImportBundle/blob/master/docs';
    private const array DEFAULT_TEMPLATES = [
        'select_file' => '@SonataBatchEntityImport/select_file.html.twig',
        'edit_matrix' => '@SonataBatchEntityImport/edit_matrix.html.twig',
        'button' => '@SonataBatchEntityImport/button.html.twig',
    ];

    public function configure(DefinitionConfigurator $definition): void
    {
        $children = $definition->rootNode()->children();

        $templates = $children
            ->arrayNode('templates')
            ->docUrl(self::DOCUMENTATION_URL . '/templates.md')
            ->addDefaultsIfNotSet()
            ->children();
        foreach (self::DEFAULT_TEMPLATES as $name => $template) {
            $templates->stringNode($name)->defaultValue($template)->cannotBeEmpty();
        }

        $children
            ->arrayNode('permissions')
            ->info('Permissions of admin required to use import, all of them have to be granted. IMPORT permission is checked by role security handler as e.g. ROLE_ADMIN_USER_IMPORT role.')
            ->docUrl(self::DOCUMENTATION_URL . '/admin.md#permissions')
            ->stringPrototype()->cannotBeEmpty()->end()
            ->requiresAtLeastOneElement()
            // list from other configuration file (e.g. of environment) replaces previous one, instead of being added to it
            ->performNoDeepMerging()
            ->defaultValue([AdminImportExtension::PERMISSION_IMPORT]);

        $children
            ->stringNode('controller')
            ->info('Service of controller with import actions, used by import routes of all admins. It has to implement ImportControllerInterface, e.g. extend ImportCrudController.')
            ->docUrl(self::DOCUMENTATION_URL . '/controller.md')
            ->defaultValue(ImportCrudController::class)
            ->cannotBeEmpty();
    }

    /**
     * @param array{templates: array<string, string>, permissions: list<string>, controller: string} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $parameters = $container->parameters();
        $parameters->set('sonata_batch_entity_import.controller', $config['controller']);
        $parameters->set('sonata_batch_entity_import.permissions', $config['permissions']);
        foreach ($config['templates'] as $name => $template) {
            $parameters->set('sonata_batch_entity_import.templates.' . $name, $template);
        }

        $services = $container->services();

        $services->set(AdminImportExtension::class)
            ->args([
                param('sonata_batch_entity_import.templates.button'),
                param('sonata_batch_entity_import.permissions'),
                param('sonata_batch_entity_import.controller'),
            ])
            ->tag('sonata.admin.extension', ['global' => true]);

        $services->set(ImportCrudController::class)
            ->autoconfigure()
            ->tag('controller.service_arguments')
            ->call('setContainer', [service(ContainerInterface::class)]);

        // configuration is selected by admin when controller is used, so controller gets locator with all configurations,
        // only configurations which are really used are created
        $builder
            ->registerForAutoconfiguration(ImportConfigurationInterface::class)
            ->addTag(self::CONFIGURATION_TAG);

        $builder
            ->registerForAutoconfiguration(ImportControllerInterface::class)
            ->addMethodCall('setImportConfigurations', [tagged_locator(self::CONFIGURATION_TAG)])
            ->addMethodCall('setImportHandler', [new Reference(ImportHandler::class)]);
    }
}
