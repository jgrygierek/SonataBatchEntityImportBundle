<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Bundle;

use JG\BatchEntityImportBundle\Import\ImportHandler;
use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;
use JG\SonataBatchEntityImportBundle\Admin\AdminImportExtension;
use JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface;
use JG\SonataBatchEntityImportBundle\Controller\ImportCrudController;
use JG\SonataBatchEntityImportBundle\SonataBatchEntityImportBundle;
use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractExtensionTestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\Config\Definition\ArrayNode;
use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Argument\ServiceLocatorArgument;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Extension\ConfigurationExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;

class SonataBatchEntityImportBundleConfigurationTest extends AbstractExtensionTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // parameters set by kernel, required by AbstractBundle in Symfony 7.4
        $this->setParameter('kernel.environment', 'test');
        $this->setParameter('kernel.build_dir', sys_get_temp_dir());
    }

    public function testDefaultTemplates(): void
    {
        $this->load();

        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.templates.select_file', '@SonataBatchEntityImport/select_file.html.twig');
        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.templates.edit_matrix', '@SonataBatchEntityImport/edit_matrix.html.twig');
        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.templates.button', '@SonataBatchEntityImport/button.html.twig');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument(AdminImportExtension::class, 0, '%sonata_batch_entity_import.templates.button%');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument(AdminImportExtension::class, 1, '%sonata_batch_entity_import.permissions%');
        $this->assertContainerBuilderHasServiceDefinitionWithArgument(AdminImportExtension::class, 2, '%sonata_batch_entity_import.controller%');
        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.controller', ImportCrudController::class);
        self::assertFalse($this->container->hasParameter('sonata_batch_entity_import.templates'));
        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.permissions', ['IMPORT']);
        $this->assertContainerBuilderHasServiceDefinitionWithTag(AdminImportExtension::class, 'sonata.admin.extension', ['global' => true]);
    }

    public function testCustomTemplates(): void
    {
        $this->load(['templates' => ['button' => 'custom_button.html.twig']]);

        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.templates.button', 'custom_button.html.twig');
        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.templates.select_file', '@SonataBatchEntityImport/select_file.html.twig');
    }

    public function testCustomController(): void
    {
        $this->load(['controller' => 'app.import_controller']);

        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.controller', 'app.import_controller');
    }

    public function testControllerCanNotBeEmpty(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['controller' => '']);
    }

    public function testCustomPermissions(): void
    {
        $this->load(['permissions' => ['CREATE', 'EDIT']]);

        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.permissions', ['CREATE', 'EDIT']);
    }

    public function testPermissionsFromLastConfigurationReplacePreviousOnes(): void
    {
        // e.g. configuration of environment overrides main configuration
        $this->getContainerExtensions()[0]->load([['permissions' => ['CREATE']], ['permissions' => ['EDIT']]], $this->container);

        $this->assertContainerBuilderHasParameter('sonata_batch_entity_import.permissions', ['EDIT']);
    }

    public function testPermissionsCanNotBeEmpty(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['permissions' => []]);
    }

    public function testDocumentationUrls(): void
    {
        $extension = $this->getContainerExtensions()[0];
        self::assertInstanceOf(ConfigurationExtensionInterface::class, $extension);
        $configuration = $extension->getConfiguration([], $this->container);
        self::assertNotNull($configuration);
        $tree = $configuration->getConfigTreeBuilder()->buildTree();
        self::assertInstanceOf(ArrayNode::class, $tree);

        // used e.g. in config classes generated by Symfony
        $expectedUrls = [
            'templates' => 'https://github.com/jgrygierek/SonataBatchEntityImportBundle/blob/master/docs/templates.md',
            'permissions' => 'https://github.com/jgrygierek/SonataBatchEntityImportBundle/blob/master/docs/admin.md#permissions',
            'controller' => 'https://github.com/jgrygierek/SonataBatchEntityImportBundle/blob/master/docs/controller.md',
        ];
        foreach ($expectedUrls as $name => $url) {
            $node = $tree->getChildren()[$name];
            self::assertInstanceOf(BaseNode::class, $node);
            self::assertSame($url, $node->getAttribute('docUrl'));
        }
    }

    public function testPermissionHasToBeString(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['permissions' => [1]]);
    }

    public function testTemplateHasToBeString(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['templates' => ['button' => true]]);
    }

    public function testPermissionCanNotBeEmptyString(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->load(['permissions' => ['']]);
    }

    public function testDefaultController(): void
    {
        $this->load();

        $this->assertContainerBuilderHasServiceDefinitionWithTag(ImportCrudController::class, 'controller.service_arguments');
        self::assertTrue($this->container->getDefinition(ImportCrudController::class)->isAutoconfigured());
        // reference is replaced by locator of subscribed services by RegisterServiceSubscribersPass
        $this->assertContainerBuilderHasServiceDefinitionWithMethodCall(ImportCrudController::class, 'setContainer', [new Reference(ContainerInterface::class)]);
    }

    public function testImportConfigurationHasTag(): void
    {
        $this->load();

        $autoConfiguredInstances = $this->container->getAutoconfiguredInstanceof();
        self::assertArrayHasKey(ImportConfigurationInterface::class, $autoConfiguredInstances);
        self::assertNotEmpty($autoConfiguredInstances[ImportConfigurationInterface::class]->getTag(SonataBatchEntityImportBundle::CONFIGURATION_TAG));
    }

    public function testImportControllerGetsConfigurationsAndHandler(): void
    {
        $this->load();

        $autoConfiguredInstances = $this->container->getAutoconfiguredInstanceof();
        self::assertArrayHasKey(ImportControllerInterface::class, $autoConfiguredInstances);

        $calls = $autoConfiguredInstances[ImportControllerInterface::class]->getMethodCalls();
        self::assertCount(2, $calls);

        [$method, [$locator]] = $calls[0];
        self::assertSame('setImportConfigurations', $method);
        $this->assertImportConfigurationsLocator($locator);

        [$method, [$handler]] = $calls[1];
        self::assertSame('setImportHandler', $method);
        self::assertEquals(new Reference(ImportHandler::class), $handler);
    }

    private function assertImportConfigurationsLocator(mixed $locator): void
    {
        self::assertInstanceOf(ServiceLocatorArgument::class, $locator);
        $taggedIterator = $locator->getTaggedIteratorArgument();
        self::assertInstanceOf(TaggedIteratorArgument::class, $taggedIterator);
        self::assertSame(SonataBatchEntityImportBundle::CONFIGURATION_TAG, $taggedIterator->getTag());
        self::assertTrue($taggedIterator->needsIndexes());
    }

    protected function getContainerExtensions(): array
    {
        $extension = new SonataBatchEntityImportBundle()->getContainerExtension();
        self::assertNotNull($extension);

        return [$extension];
    }
}
