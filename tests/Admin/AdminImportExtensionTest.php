<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Tests\Admin;

use Generator;
use JG\SonataBatchEntityImportBundle\Admin\AdminImportExtension;
use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use JG\SonataBatchEntityImportBundle\Controller\ImportCrudController;
use JG\SonataBatchEntityImportBundle\Tests\Fixtures\Configuration\UserImportConfiguration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Controller\CRUDController;
use Sonata\AdminBundle\Route\RouteCollection;

class AdminImportExtensionTest extends TestCase
{
    private AdminImportExtension $extension;

    protected function setUp(): void
    {
        $this->extension = new AdminImportExtension('@SonataBatchEntityImport/button.html.twig', [AdminImportExtension::PERMISSION_IMPORT], ImportCrudController::class);
    }

    public function testConfiguredRoutesForImportAdmin(): void
    {
        $routeCollection = new RouteCollection('admin.code', 'admin_user', '/user', CRUDController::class);
        $this->extension->configureRoutes($this->getAdminWithImport(), $routeCollection);

        self::assertTrue($routeCollection->has('import'));
        self::assertTrue($routeCollection->has('import_save'));
        // data is saved only by POST request
        self::assertSame(['POST'], $routeCollection->get('import_save')->getMethods());
        self::assertSame([], $routeCollection->get('import')->getMethods());
        // controller of admin is not used by import routes, so it doesn't have to support import
        self::assertSame(ImportCrudController::class . '::importAction', $routeCollection->get('import')->getDefault('_controller'));
        self::assertSame(ImportCrudController::class . '::importSaveAction', $routeCollection->get('import_save')->getDefault('_controller'));
        self::assertSame('admin.code', $routeCollection->get('import')->getDefault('_sonata_admin'));
    }

    public function testRoutesUseCustomController(): void
    {
        $extension = new AdminImportExtension('@SonataBatchEntityImport/button.html.twig', ['IMPORT'], 'app.import_controller');
        $routeCollection = new RouteCollection('admin.code', 'admin_user', '/user', CRUDController::class);
        $extension->configureRoutes($this->getAdminWithImport(), $routeCollection);

        self::assertSame('app.import_controller::importAction', $routeCollection->get('import')->getDefault('_controller'));
        self::assertSame('app.import_controller::importSaveAction', $routeCollection->get('import_save')->getDefault('_controller'));
    }

    public function testRoutesDefinedByAdminAreNotChanged(): void
    {
        $routeCollection = new RouteCollection('admin.code', 'admin_user', '/user', CRUDController::class);
        // e.g. defined in configureRoutes() of admin, which is called before extensions
        $routeCollection->add('import', 'custom-import', ['_controller' => 'app.user_import_controller::importAction']);
        $routeCollection->add('import_save', 'custom-import-save', ['_controller' => 'app.user_import_controller::importSaveAction']);

        $this->extension->configureRoutes($this->getAdminWithImport(), $routeCollection);

        self::assertSame('app.user_import_controller::importAction', $routeCollection->get('import')->getDefault('_controller'));
        self::assertSame('/user/custom-import', $routeCollection->get('import')->getPath());
        self::assertSame('app.user_import_controller::importSaveAction', $routeCollection->get('import_save')->getDefault('_controller'));
        self::assertSame('/user/custom-import-save', $routeCollection->get('import_save')->getPath());
    }

    public function testConfigureRoutesForNormalAdmin(): void
    {
        $routeCollection = new RouteCollection('', '', '', '');
        $this->extension->configureRoutes($this->getAdmin(), $routeCollection);

        self::assertFalse($routeCollection->has('import'));
        self::assertFalse($routeCollection->has('import_save'));
    }

    public function testConfigureActionButtonsForImportAdmin(): void
    {
        $result = $this->extension->configureActionButtons($this->getAdminWithImport(), ['create' => ['template' => 'create.html.twig']], 'list');

        self::assertSame([
            'create' => ['template' => 'create.html.twig'],
            'import' => ['template' => '@SonataBatchEntityImport/button.html.twig'],
        ], $result);
    }

    #[DataProvider('actionsWithoutImportButtonProvider')]
    public function testImportButtonIsShownOnlyOnList(string $action): void
    {
        $result = $this->extension->configureActionButtons($this->getAdminWithImport(), ['create' => ['template' => 'create.html.twig']], $action);

        self::assertSame(['create' => ['template' => 'create.html.twig']], $result);
    }

    public static function actionsWithoutImportButtonProvider(): Generator
    {
        yield ['create'];
        yield ['edit'];
        yield ['show'];
        yield ['delete'];
        yield ['import'];
        yield [''];
    }

    public function testConfigureActionButtonsForNormalAdmin(): void
    {
        $result = $this->extension->configureActionButtons($this->getAdmin(), [], 'list');

        self::assertArrayNotHasKey('import', $result);
    }

    public function testAccessMappingForImportAdmin(): void
    {
        self::assertSame(['import' => ['IMPORT']], $this->extension->getAccessMapping($this->getAdminWithImport()));
    }

    public function testAccessMappingWithCustomPermissions(): void
    {
        $extension = new AdminImportExtension('@SonataBatchEntityImport/button.html.twig', ['CREATE', 'EDIT'], ImportCrudController::class);

        self::assertSame(['import' => ['CREATE', 'EDIT']], $extension->getAccessMapping($this->getAdminWithImport()));
    }

    public function testAccessMappingForNormalAdmin(): void
    {
        self::assertSame([], $this->extension->getAccessMapping($this->getAdmin()));
    }

    /**
     * @return AdminInterface<object>
     */
    private function getAdmin(): AdminInterface
    {
        return new class extends AbstractAdmin {
        };
    }

    /**
     * @return AdminInterface<object>
     */
    private function getAdminWithImport(): AdminInterface
    {
        return new class extends AbstractAdmin implements AdminWithImportInterface {
            public function getImportConfigurationClassName(): string
            {
                return UserImportConfiguration::class;
            }
        };
    }
}
