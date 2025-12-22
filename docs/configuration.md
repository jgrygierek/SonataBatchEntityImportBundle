# Configuration class

To define how the import function should work, you need to create a configuration class.
Configuration classes are provided by [BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle),
so all their options work the same way in Sonata. Only the most important ones are described here,
see [configuration of BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/configuration.md) for all of them.

## Basic configuration class

In the simplest case it will contain only class of used entity and list of columns which can be imported
(see [Allowed columns](#allowed-columns)). There is no default value for them.

```php
namespace App\Model\ImportConfiguration;

use App\Entity\User;
use JG\BatchEntityImportBundle\Model\Configuration\AbstractImportConfiguration;

class UserImportConfiguration extends AbstractImportConfiguration
{
    public function getEntityClassName(): string
    {
        return User::class;
    }

    public function getAllowedColumns(): array
    {
        return ['user_name', 'age', 'email'];
    }
}
```

Then register it as an autoconfigured service. With default `config/services.yaml` of Symfony application
(all classes from `src/` are registered and autoconfigured) nothing has to be done. Otherwise register it manually:

```yaml
services:
  _defaults:
    autowire: true
    autoconfigure: true

  App\Model\ImportConfiguration\UserImportConfiguration: ~
```

Configuration has to be autoconfigured, because only then it can be found by controller.
Name of its service has to be the same as its class (default in Symfony), because admin returns class of configuration.

Configuration is used by admin, see [Admin](admin.md).

## Allowed columns

List of columns which can be imported is required, so user who prepares the file can't set properties
which should not be changed by import (e.g. roles or password of user).
Other columns are marked in preview and skipped during import. File without any column which can be imported is rejected.

```php
public function getAllowedColumns(): array
{
    return ['user_name', 'age', 'email'];
}
```

## Fields definitions

If you want to change types of rendered fields, instead of using default ones,
you have to override method in your import configuration. If name of field contains spaces, you should use underscores instead.

To avoid errors during data import, you can add here validation rules.

```php
use JG\BatchEntityImportBundle\Model\Form\FormFieldDefinition;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Length;

public function getFieldsDefinitions(): array
{
    return [
        'age' => new FormFieldDefinition(
            IntegerType::class,
            [
                'attr' => [
                    'min' => 0,
                    'max' => 999,
                ],
            ]
        ),
        'name' => new FormFieldDefinition(TextType::class),
        'description' => new FormFieldDefinition(
            TextareaType::class,
            [
                'attr' => [
                    'rows' => 2,
                ],
                'constraints' => [new Length(max: 255)],
            ]
        ),
    ];
}
```

## Matrix validation

BatchEntityImportBundle provides two validators of all records.

1) **DatabaseEntityUnique** validator can be used to check if record data does not exist yet in database.
2) **MatrixRecordUnique** validator can be used to check duplication without checking database, just only matrix records values.

Names of fields should be the same as names of columns in your uploaded file. With one exception! If name contains spaces, you should use underscores instead.

```php
use JG\BatchEntityImportBundle\Validator\Constraints\DatabaseEntityUnique;
use JG\BatchEntityImportBundle\Validator\Constraints\MatrixRecordUnique;

public function getMatrixConstraints(): array
{
    return [
        new MatrixRecordUnique(fields: ['field_name']),
        new DatabaseEntityUnique(entityClassName: $this->getEntityClassName(), fields: ['field_name']),
    ];
}
```

## Passing services to configuration class

If you want to pass some additional services to your configuration, just add constructor. Configuration is autowired.

```php
public function __construct(private readonly TestService $service)
{
}
```

## Updating entities

By default records are always imported as new entities. If your import should also update existing entities
(selected in the preview or by `entity_id` column of file), enable it in your import configuration.
When it is disabled, file with values in `entity_id` column is rejected.

```php
public function allowOverrideEntity(): bool
{
    return true;
}
```

See [updating entities in BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/updating-entities.md) for details.

## Optimizing queries

If you use **KnpLabs Translatable** extension for your entity, probably you will notice increased number of queries, because of Lazy Loading.

To optimize this, you can use `getEntityTranslationRelationName()` method to pass the relation name to the translation.

```php
public function getEntityTranslationRelationName(): ?string
{
    return 'translations';
}
```

[Back to README](../README.md)
