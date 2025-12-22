# SonataBatchEntityImportBundle

[![Code Style](https://github.com/jgrygierek/SonataBatchEntityImportBundle/actions/workflows/code-style.yml/badge.svg)](https://github.com/jgrygierek/SonataBatchEntityImportBundle/actions/workflows/code-style.yml)
[![Tests](https://github.com/jgrygierek/SonataBatchEntityImportBundle/actions/workflows/tests.yml/badge.svg)](https://github.com/jgrygierek/SonataBatchEntityImportBundle/actions/workflows/tests.yml)
[![codecov](https://codecov.io/gh/jgrygierek/SonataBatchEntityImportBundle/branch/master/graph/badge.svg)](https://codecov.io/gh/jgrygierek/SonataBatchEntityImportBundle)
![PHP Versions](https://img.shields.io/badge/PHP->=8.4-blue)
![Symfony Versions](https://img.shields.io/badge/Symfony-7.4--8.*-blue)
[![SymfonyInsight](https://insight.symfony.com/projects/9b1b54d3-7c32-4e05-9d89-cfb0bf521720/mini.svg)](https://insight.symfony.com/projects/9b1b54d3-7c32-4e05-9d89-cfb0bf521720)

Importing entities with preview and edit features for Sonata Admin.

Bundle is built on top of [BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle).

* Data can be **viewed and edited** before saving to database.
* Supports **inserting** new records and **updating** existing ones (updating has to be enabled in configuration).
* Only columns allowed in configuration are imported, so file can't change other properties of entity.
* Supported extensions: **CSV, XLS, XLSX, ODS**.
* Supports translations from **KnpLabs Translatable** extension.
* Import is available only for users with `IMPORT` permission in admin (e.g. `ROLE_ADMIN_USER_IMPORT` role).
* Columns names are required and should be added as header (first row).
* If column does not have name provided, will be removed from loaded data.

![Select File](docs/select_file.png)
![Edit Matrix](docs/edit_matrix.png)

## Versions

| Version | Status | Last release | PHP | Symfony | Sonata Admin | BatchEntityImportBundle | Documentation |
|---|---|---|---|---|---|---|---|
| **3.x** | Actively developed | 3.0.0 | >= 8.4 | 7.4, 8.\* | >= 4.39 | 4.\* | [master](docs) |
| **2.x** | Not maintained | 2.8.0 | >= 8.2 | 5.4, 6.\*, 7.\*, 8.\* | 4.\* | 3.\* | [v2.8.0](https://github.com/jgrygierek/SonataBatchEntityImportBundle/tree/v2.8.0#readme) |
| **1.x** | Not maintained | 1.5.0 | >= 7.4 | 4.4, 5.\* | 3.\* | 2.\* | [v1.5.0](https://github.com/jgrygierek/SonataBatchEntityImportBundle/tree/v1.5.0#readme) |

Requirements are given for the last release of each version.

Changes between versions and steps needed to upgrade are described in [UPGRADE.md](UPGRADE.md).

## Installation

Install package via composer:

```
composer require jgrygierek/sonata-batch-entity-import-bundle
```

If your project can't be upgraded to requirements of version 3 yet, install version 2:

```
composer require jgrygierek/sonata-batch-entity-import-bundle:^2.8
```

If your application uses Symfony Flex, bundles are registered automatically. Otherwise add entries to `config/bundles.php` file
(BatchEntityImportBundle has to be registered too):

```php
JG\BatchEntityImportBundle\BatchEntityImportBundle::class => ['all' => true],
JG\SonataBatchEntityImportBundle\SonataBatchEntityImportBundle::class => ['all' => true],
```

## Documentation

* [Configuration class](docs/configuration.md) - entity to import, allowed columns, types of fields, validation and updating entities.
* [Admin](docs/admin.md) - admin with import, import button and permissions (`IMPORT` permission).
* [Controller](docs/controller.md) - controller of import routes and its customization.
* [Import files](docs/files.md) - rules for header, encoding of CSV files, translatable columns, full example of file.
* [Overriding templates](docs/templates.md) - templates of import pages and button.
* [Importing data to array field](docs/array-fields.md) - values with separator imported as array.
* [Upgrade notes](UPGRADE.md) - changes between versions.

All features of import configuration from BatchEntityImportBundle work also in Sonata, for example:

* [Importing relations](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/relations.md) - `ManyToOne` and `OneToOne` relations imported by value of any field.
* [Updating entities](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/updating-entities.md) - updating existing records instead of inserting new ones, field used to select them.
* [Events](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/events.md) - events dispatched during import, converting values (e.g. dates) and changing entities before saving.
