UPGRADE TO 3.0
=======================

Requirements
--------------
* Bundle uses version 4 of [BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle). Read its [UPGRADE.md](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/UPGRADE.md) too, most of changes in import configurations are described there (e.g. constructor of `AbstractImportConfiguration`, removed `import()` method, named arguments of constraints, new events). The most important ones:
  * `getAllowedColumns()` is required in every import configuration, empty list means that no column can be imported,
  * updating existing entities is disabled by default, return `true` from `allowOverrideEntity()` if your import should update them.
* PHP 8.2 and 8.3 are no longer supported. Minimal required version is PHP 8.4.
* Symfony 5.4, 6.x and versions 7.0 - 7.3 are no longer supported. Supported versions are Symfony 7.4 and 8.
* Minimal required version of `sonata-project/admin-bundle` is 4.39, the first one which doesn't use methods deprecated in Symfony 7.4.
* `symfony/templating` is no longer required, it was not used by the bundle.
* Packages used directly by bundle are now listed in its requirements: `psr/container`, `symfony/config`, `symfony/dependency-injection`, `symfony/http-foundation` and `symfony/http-kernel`. All of them were already installed as dependencies of other required packages, so nothing has to be changed in your project.

Bundle
--------------
* Bundle uses modern directory structure: templates were moved from `src/Resources/views` to `templates`, and translations from `src/Resources/translations` to `translations`. Names of templates (`@SonataBatchEntityImport/...`), translation domain and the way of overriding them in your application (`templates/bundles/SonataBatchEntityImportBundle`) are not changed.
* Classes `DependencyInjection\SonataBatchEntityImportExtension` and `DependencyInjection\Configuration` were removed, configuration and services are defined in `SonataBatchEntityImportBundle` class (which extends `AbstractBundle`). Configuration of bundle (`sonata_batch_entity_import`) and names of services are not changed. File `src/Resources/config/services.yaml` was removed too.
* Parameter `sonata_batch_entity_import.templates` (array of all templates) was removed, it is no longer used. Use parameters of single templates, e.g. `sonata_batch_entity_import.templates.select_file`, which are not changed.
* Classes which are not extension points are final now: `SonataBatchEntityImportBundle` and `AdminImportExtension`. `ImportCrudController` can be still extended.
* `DependencyInjection\Compiler\AutoConfigureCompilerPass` was removed, controllers of admins are no longer replaced (see [Controller](#controller)).
* Constructor of `AdminImportExtension` gets template of button (`string`) instead of array of all templates, list of required permissions (`permissions` option of bundle configuration) and service of controller with import actions (`controller` option of bundle configuration).

Security
--------------
* Import actions check permissions of admin. Previously import was available for every user who could open admin. New `import` action is added to access mapping of admins implementing `AdminWithImportInterface`, and it requires new `IMPORT` permission (the same as export of Sonata requires `EXPORT` permission). If you use role security handler, grant new role to users who should import data, e.g. `ROLE_ADMIN_USER_IMPORT` (users with `ROLE_ADMIN_USER_ALL` or super admin role have access already):

  ```yaml
  security:
      role_hierarchy:
          ROLE_USER_MANAGER:
              - ROLE_ADMIN_USER_IMPORT
  ```

* Required permissions can be changed by new `permissions` option of bundle configuration. ACL security handler doesn't know `IMPORT` permission, so if you use it, set existing permissions, e.g.:

  ```yaml
  sonata_batch_entity_import:
      permissions: ['CREATE', 'EDIT']
  ```
* Button of import is shown only when user has access to import (`admin.hasAccess('import')`). If you override `button.html.twig`, add this condition to your template.
* Button of import is shown only on the list of admin. Previously it was shown also on other pages (e.g. create, edit and show), where import is not related to displayed entity.

Import configuration
--------------
* Import configuration has to be registered as autoconfigured service (default in Symfony application). It is found by controller by new `sonata.batch_entity_import.configuration` tag, which is added automatically to all services implementing `ImportConfigurationInterface`.
* Configuration is selected by admin when controller is used, so only configurations which are really used are created.
* If configuration is not registered (or not autoconfigured), `LogicException` is thrown when import page is opened, instead of `ServiceNotFoundException`.

Controller
--------------
* **Controllers of admins are no longer replaced.** Import routes (`import` and `import_save`) use controller with import actions directly, by default `ImportCrudController`, and other actions of admin use its own controller. Previously default controller of Sonata was replaced by `ImportCrudController` in every admin with import, and custom controller of such admin had to support import.
* If your custom controller of admin supported import only because it was required, you can remove `ImportControllerTrait` from it. Import works with any controller of admin now.
* Tag `sonata.batch_entity_import.admin` is no longer added to admins implementing `AdminWithImportInterface`, it was used only to replace their controllers.
* If you changed import (e.g. templates or encoding of CSV files) in custom controller of admin, move this code to subclass of `ImportCrudController` and set it in configuration of bundle, it is used by all admins:

  ```yaml
  sonata_batch_entity_import:
      controller: App\Controller\ImportController
  ```

  To use other controller only in one admin, define import routes in `configureRoutes()` of this admin, they are not changed by the bundle (see [Controller](docs/controller.md)).
* `ImportConfigurationAutoInjectTrait` was removed, and `ImportCrudController` no longer implements `ImportConfigurationAutoInjectInterface` (it was removed from BatchEntityImportBundle). Controller implements new `JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface` instead. If your controller with import actions does not extend `ImportCrudController`, implement this interface and use `ImportControllerTrait`:

  ```php
  // before
  class UserAdminController extends CRUDController implements ImportConfigurationAutoInjectInterface
  {
      use ImportConfigurationAutoInjectTrait;
      use ImportControllerTrait;
  }

  // after
  use JG\SonataBatchEntityImportBundle\Controller\ImportControllerInterface;
  use JG\SonataBatchEntityImportBundle\Controller\ImportControllerTrait;

  class UserAdminController extends CRUDController implements ImportControllerInterface
  {
      use ImportControllerTrait;
  }
  ```

* Controller has to be registered as autoconfigured service, then container calls its methods `setImportConfigurations()` (locator with all import configurations) and `setImportHandler()`. If your controller is not autoconfigured, add these calls to its service definition.
* `ImportControllerTrait` uses `ImportControllerTrait` of BatchEntityImportBundle instead of removed `BaseImportControllerTrait`. Logic of import is in `ImportHandler` service of BatchEntityImportBundle, so methods `createMatrixForm()`, `setErrorAsFlash()`, `manualSubmitMatrixForm()` and others listed in its UPGRADE.md can not be overridden anymore.
* Method `getSubscribedServices()` was removed from `ImportControllerTrait`, validator is no longer needed by controller.
* Method `getImportConfigurationClassName()` was removed from `ImportControllerTrait`, configuration is taken directly from admin (`AdminWithImportInterface::getImportConfigurationClassName()`). Admin which does not implement `AdminWithImportInterface` throws `LogicException` when import is used.
* Configuration set by `setImportConfiguration()` (e.g. by `#[AsImportController]` attribute of BatchEntityImportBundle) has priority over configuration returned by admin.
* New method `getMatrixSaveActionUrl()` returns URL of `import_save` action of admin. It is used as action of the form in the preview.

Templates
--------------
* Action of form in `edit_matrix.html.twig` is set by the form itself (`getMatrixSaveActionUrl()`). If you override this template, you can remove `'attr': {'action': admin.generateUrl('import_save')}` from `form_start()`.
* `edit_matrix.html.twig` shows help of fields (`form_help()`), e.g. separator of `ArrayTextType`. Add it to your template if you override it.
* Duplicated `form_end()` was removed from `select_file.html.twig`.
* Templates extend `base_template` (layout set by Sonata, `ajax` layout for AJAX requests) instead of `get_admin_template('layout', admin.code)`, the same as templates of Sonata CRUD actions.
* Content of `select_file.html.twig` and `edit_matrix.html.twig` is defined in `form` block instead of `sonata_admin_content` block, because only `form` block is rendered by both layouts of Sonata. Wrapper `<div class="sonata-ba-form">` is added by layout. If you extend these templates and override `sonata_admin_content` block, override `form` block instead.
* Flash messages are rendered by `notice` block of Sonata layout, `notice` block is no longer overridden and removed `@SonataCore` template is no longer used.
* Icon of button uses Font Awesome 5 class (`fas fa-upload`), the same as buttons of Sonata.

UPGRADE TO 2.7.x
=======================

Admin service definition
--------------
* Now only autoconfiguration using tags is allowed. Autoconfiguration using arguments will no longer work.
```yaml
  App\Controller\UserAdmin:
    tags:
      - { name: sonata.admin, manager_type: orm, model_class: App\Entity\User, label: 'User' }
```

UPGRADE TO 2.6.x
=======================

CSV File
--------------
* Now CSV file can contain spaces and dashes as a header name, for example "my column name" or "my-column-name".

Import Configuration class
--------------
* When header name contains spaces we should use underscores instead of spaces when defining fields names in fields definitions and in constraints.

UPGRADE TO 2.4.x
=======================

Import Configuration class
--------------
* Added new validator to check matrix record data uniqueness in database.
```php
use JG\BatchEntityImportBundle\Validator\Constraints\DatabaseEntityUnique;

public function getMatrixConstraints(): array
{
    return [
        new DatabaseEntityUnique(['entityClassName' => $this->getEntityClassName(), 'fields' => ['field_name']]),
    ];
}
```

Admin service definition
--------------
* Now autoconfiguration works if admin is defined in tags
```yaml
  # Previous version:
  JG\SonataBatchEntityImportBundle\Tests\Fixtures\Controller\UserForDeprecatedConfigAdmin:
    arguments:
      - ~
      -  App\Entity\User
      - ~
    tags:
      - { name: sonata.admin, manager_type: orm, label: 'User' }

  # Now:
  App\Controller\UserAdmin:
    tags:
      - { name: sonata.admin, manager_type: orm, model_class: App\Entity\User, label: 'User' }
```

UPGRADE TO 2.3.x
=======================

Import Configuration class
--------------
* Added new validator to check matrix record data uniqueness.
```php
use JG\BatchEntityImportBundle\Validator\Constraints\MatrixRecordUnique;

public function getMatrixConstraints(): array
{
    return [
        new MatrixRecordUnique(['fields' => ['field_name']]),
    ];
}
```

Controller
--------------
* List of options passed to form in `createMatrixForm()` method, should contain new `constraints` element:
  `'constraints' => $importConfiguration->getMatrixConstraints()`

UPGRADE TO 2.2.x
=======================

Import Configuration class
--------------

* Now configuration class should be always registered as a service:
```yaml
services:
    App\Model\ImportConfiguration\UserImportConfiguration: ~
```

Controller
--------------

* Entity Manager is no longer used in controller methods.
* If you use custom controller, to make sure that configuration class will be injected automatically:
  * Interface `JG\BatchEntityImportBundle\Controller\ImportConfigurationAutoInjectInterface` should be implemented.
  * Trait `JG\SonataBatchEntityImportBundle\Controller\ImportConfigurationAutoInjectTrait` should be used to add needed methods.
  * Use method `getImportConfiguration()` from default controller.
