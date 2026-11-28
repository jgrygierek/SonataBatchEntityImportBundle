# Controller

## Default controller

Import routes of admin (`import` and `import_save`) use `JG\SonataBatchEntityImportBundle\Controller\ImportCrudController`.
Other actions of admin use its own controller, so controller of admin (default or custom one) doesn't have to support import.

One controller is used by all admins, configuration of import is selected by `getImportConfigurationClassName()` method of admin
(see [Admin](admin.md)).

## Custom controller

To change import (e.g. templates or encoding of CSV files), create controller with import actions. It has to be registered
as autoconfigured service, and it should:

- extend `JG\SonataBatchEntityImportBundle\Controller\ImportCrudController`,
- or extend Sonata `CRUDController`, implement `JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface`
  and use `JG\SonataBatchEntityImportBundle\Controller\ImportControllerTrait`.

```php
namespace App\Controller;

use JG\SonataBatchEntityImportBundle\Controller\ImportCrudController;

class ImportController extends ImportCrudController
{
    protected function getCsvFallbackEncoding(): ?string
    {
        return 'CP1250';
    }
}
```

Then set it in configuration of bundle, it will be used by import routes of all admins:

```yaml
sonata_batch_entity_import:
    controller: App\Controller\ImportController
```

To use other controller only in one admin, define import routes in `configureRoutes()` of this admin.
Routes defined by admin are not changed by the bundle:

```php
use App\Controller\UserImportController;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

protected function configureRoutes(RouteCollectionInterface $collection): void
{
    $collection->add('import', null, ['_controller' => UserImportController::class . '::importAction']);
    $collection->add('import_save', null, ['_controller' => UserImportController::class . '::importSaveAction'], [], [], '', [], ['POST']);
}
```

If controller is used only by one admin, configuration can be also set by `#[AsImportController]` attribute
from BatchEntityImportBundle. Then it is used instead of configuration returned by admin.

Methods of controller can be overridden to change templates (see [Overriding templates](templates.md))
or encoding of CSV files (see [Import files](files.md)).

[Back to README](../README.md)
