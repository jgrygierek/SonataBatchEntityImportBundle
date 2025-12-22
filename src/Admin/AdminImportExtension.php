<?php

declare(strict_types=1);

namespace JG\SonataBatchEntityImportBundle\Admin;

use Sonata\AdminBundle\Admin\AbstractAdminExtension;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

/**
 * Adds import routes, button and access mapping to admins implementing AdminWithImportInterface.
 *
 * @extends AbstractAdminExtension<object>
 */
final class AdminImportExtension extends AbstractAdminExtension
{
    public const string ACCESS_ACTION = 'import';
    public const string PERMISSION_IMPORT = 'IMPORT';
    private const string LIST_ACTION = 'list';

    /**
     * @param list<string> $permissions permissions of admin required to use import, all of them have to be granted
     * @param string $controller service of controller with import actions, used by import routes of all admins
     */
    public function __construct(
        private readonly string $buttonTemplate,
        private readonly array $permissions,
        private readonly string $controller,
    ) {
    }

    /**
     * Import routes use controller with import actions directly, so controller of admin doesn't have to support import.
     * Routes already defined by admin (e.g. with its own controller) are not changed.
     */
    public function configureRoutes(AdminInterface $admin, RouteCollectionInterface $collection): void
    {
        if (!$admin instanceof AdminWithImportInterface) {
            return;
        }

        if (!$collection->has('import')) {
            $collection->add('import', null, ['_controller' => $this->controller . '::importAction']);
        }

        if (!$collection->has('import_save')) {
            $collection->add('import_save', null, ['_controller' => $this->controller . '::importSaveAction'], [], [], '', [], ['POST']);
        }
    }

    /**
     * Import is a separate permission (by default IMPORT, e.g. ROLE_ADMIN_USER_IMPORT role), the same as EXPORT in Sonata,
     * so it has to be granted explicitly. It can be changed in configuration of bundle.
     */
    public function getAccessMapping(AdminInterface $admin): array
    {
        if (!$admin instanceof AdminWithImportInterface) {
            return [];
        }

        return [self::ACCESS_ACTION => $this->permissions];
    }

    /**
     * Button is shown only on the list, import is not related to single entity shown on other pages.
     */
    public function configureActionButtons(AdminInterface $admin, array $list, string $action, ?object $object = null): array
    {
        if ($admin instanceof AdminWithImportInterface && self::LIST_ACTION === $action) {
            $list['import']['template'] = $this->buttonTemplate;
        }

        return parent::configureActionButtons($admin, $list, $action, $object);
    }
}
