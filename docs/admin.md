# Admin

## Creating admin

Your admin class should implement `AdminWithImportInterface` and return class of its [import configuration](configuration.md).

```php
namespace App\Admin;

use App\Model\ImportConfiguration\UserImportConfiguration;
use JG\SonataBatchEntityImportBundle\Admin\AdminWithImportInterface;
use Sonata\AdminBundle\Admin\AbstractAdmin;

class UserAdmin extends AbstractAdmin implements AdminWithImportInterface
{
    public function getImportConfigurationClassName(): string
    {
        return UserImportConfiguration::class;
    }
}
```

Admin has to be registered as a service with `sonata.admin` tag, the same as other admins of Sonata, for example:

```yaml
services:
  App\Admin\UserAdmin:
    tags:
      - { name: sonata.admin, manager_type: orm, model_class: App\Entity\User, label: 'User' }
```

Admin implementing this interface gets:

- `import` and `import_save` routes,
- import button on the list (see [Overriding templates](templates.md) to change it),
- import routes handled by controller with import actions, independent of controller of admin (see [Controller](controller.md)).

## Permissions

Import requires separate `IMPORT` permission of admin, the same as export of Sonata requires `EXPORT` permission.
So it has to be granted explicitly, permissions to create or edit records are not enough.

When role security handler is used (default in Sonata), it is checked as a role based on code of admin, e.g. `ROLE_ADMIN_USER_IMPORT`.
Users with `ROLE_ADMIN_USER_ALL` role or with super admin role have access to import too.

```yaml
security:
    role_hierarchy:
        ROLE_USER_MANAGER:
            - ROLE_ADMIN_USER_LIST
            - ROLE_ADMIN_USER_CREATE
            - ROLE_ADMIN_USER_IMPORT
```

Access is checked by `import` action of admin, for example in template: `admin.hasAccess('import')`.
Import button is shown only to users who have access to import.

### Changing required permissions

Required permissions can be changed in configuration of bundle, all of them have to be granted. It is needed e.g. for ACL security handler,
because its list of permissions doesn't contain `IMPORT` permission:

```yaml
sonata_batch_entity_import:
    permissions: ['CREATE', 'EDIT']
```

Remember that import creates new records, and it can update existing ones when [updating entities](configuration.md#updating-entities) is enabled.

[Back to README](../README.md)
