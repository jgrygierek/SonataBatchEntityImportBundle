<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Controller;

use Generator;
use JG\BatchEntityImportBundle\Model\Configuration\ImportConfigurationInterface;
use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Configuration\UserImportConfiguration;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller\TestImportCrudController;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sonata\AdminBundle\Admin\AdminInterface;
use stdClass;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class ImportCrudControllerTest extends TestCase
{
    public function testConfigurationSelectedByAdmin(): void
    {
        $configuration = $this->createStub(ImportConfigurationInterface::class);
        $otherConfiguration = $this->createStub(ImportConfigurationInterface::class);

        $controller = $this->createController($this->createAdminWithImport(UserImportConfiguration::class));
        $controller->setImportConfigurations(new ServiceLocator([
            UserImportConfiguration::class => static fn (): ImportConfigurationInterface => $configuration,
            'Other\Configuration' => static fn (): ImportConfigurationInterface => $otherConfiguration,
        ]));

        self::assertSame($configuration, $controller->exposeImportConfiguration());
    }

    public function testConfigurationSetDirectlyHasPriority(): void
    {
        $configuration = $this->createStub(ImportConfigurationInterface::class);

        $controller = $this->createController($this->createStub(AdminInterface::class));
        $controller->setImportConfiguration($configuration);

        self::assertSame($configuration, $controller->exposeImportConfiguration());
    }

    public function testExceptionWhenAdminDoesNotSupportImport(): void
    {
        $controller = $this->createController($this->createStub(AdminInterface::class));
        $controller->setImportConfigurations(new ServiceLocator([]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains(AdminWithImportInterface::class);

        $controller->exposeImportConfiguration();
    }

    public function testExceptionWhenConfigurationsAreNotSet(): void
    {
        $controller = $this->createController($this->createAdminWithImport(UserImportConfiguration::class));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains('Import configurations are not set');

        $controller->exposeImportConfiguration();
    }

    public function testExceptionWhenConfigurationIsNotRegistered(): void
    {
        $controller = $this->createController($this->createAdminWithImport(UserImportConfiguration::class));
        $controller->setImportConfigurations(new ServiceLocator([]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('Import configuration "%s" not found', UserImportConfiguration::class));

        $controller->exposeImportConfiguration();
    }

    public function testExceptionWhenServiceIsNotConfiguration(): void
    {
        $controller = $this->createController($this->createAdminWithImport(UserImportConfiguration::class));
        $controller->setImportConfigurations(new ServiceLocator([
            UserImportConfiguration::class => static fn (): stdClass => new stdClass(),
        ]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains(ImportConfigurationInterface::class);

        $controller->exposeImportConfiguration();
    }

    #[DataProvider('actionProvider')]
    public function testAccessIsCheckedBeforeImport(string $action): void
    {
        $admin = $this->createMockForIntersectionOfInterfaces([AdminInterface::class, AdminWithImportInterface::class]);
        $admin
            ->expects(self::once())
            ->method('checkAccess')
            ->with('import')
            ->willThrowException(new AccessDeniedException());
        $admin->expects(self::never())->method('getImportConfigurationClassName');

        $controller = $this->createController($admin);

        $this->expectException(AccessDeniedException::class);

        $controller->{$action}(new Request());
    }

    public static function actionProvider(): Generator
    {
        yield ['importAction'];
        yield ['importSaveAction'];
    }

    #[DataProvider('actionProvider')]
    public function testAdminIsCheckedBeforeAccess(string $action): void
    {
        $admin = $this->createMock(AdminInterface::class);
        // admin without import has no "import" action in access mapping
        $admin->expects(self::never())->method('checkAccess');

        $controller = $this->createController($admin);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains(AdminWithImportInterface::class);

        $controller->{$action}(new Request());
    }

    public function testExceptionWhenImportHandlerIsNotSet(): void
    {
        $controller = $this->createController($this->createAdminWithImport(UserImportConfiguration::class));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('Import handler is not set. Implement "%s" in "%s"', ImportControllerInterface::class, TestImportCrudController::class));

        $controller->exposeImportHandler();
    }

    /**
     * @param AdminInterface<object> $admin
     */
    private function createController(AdminInterface $admin): TestImportCrudController
    {
        $controller = new TestImportCrudController();
        $controller->setAdmin($admin);

        return $controller;
    }

    /**
     * @return AdminInterface<object>
     */
    private function createAdminWithImport(string $configurationClass): AdminInterface
    {
        $admin = $this->createStubForIntersectionOfInterfaces([AdminInterface::class, AdminWithImportInterface::class]);
        $admin->method('getImportConfigurationClassName')->willReturn($configurationClass);

        return $admin;
    }
}
