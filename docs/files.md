# Import files

Supported formats: **CSV, XLS, XLSX, ODS**. Files are read by BatchEntityImportBundle, so all its rules apply,
see [import files in BatchEntityImportBundle](https://github.com/jgrygierek/BatchEntityImportBundle/blob/master/docs/files.md)
for details (header, CSV delimiter, size of file, changing the way of reading files).

## Header

First row of file is a header with names of columns.

- Names are required. Column without name is removed from loaded data.
- Spaces in names are replaced with underscores. So in configuration class (fields definitions, constraints) use `first_name` for column `first name`.
- Names have to be unique. File with duplicated names is rejected.
- Names `entity` and `entity_id` are reserved, see [Updating entities](configuration.md#updating-entities).
- Column is imported when it is on the list of [allowed columns](configuration.md#allowed-columns),
  and entity has public setter or public property with the same name. Other columns are marked in preview and skipped during import.

## Encoding of CSV files

Encoding of CSV file is never guessed. File encoded in Unicode (with BOM or with valid UTF-8 content) is always read correctly.
Other files are rejected with error message.

If your files use other encoding (for example `CP1250` for Central European languages), set it in configuration of BatchEntityImportBundle:

```yaml
batch_entity_import:
    csv_fallback_encoding: CP1250
```

or override this method in [custom controller](controller.md#custom-controller):

```php
protected function getCsvFallbackEncoding(): ?string
{
    return 'CP1250';
}
```

## Translatable columns

This bundle supports KnpLabs Translatable behavior.

To use this feature, every column with translatable values should be suffixed with locale, for example:
* `name:en`
* `description:pl`
* `title:ru`

If suffix will be added to non-translatable entity, field will be skipped.

If suffix will be added to translatable entity, but field will not be found in translation class, field will be skipped.

## Full example of CSV file

```csv
user_name,age,email,roles,country:en,name:pl
user_1,21,user_1@test.com,USER&ADMIN&SUPER_ADMIN,Poland,Polska
user_2,34,user_2@test.com,USER,England,Anglia
user_3,56,user_3@test.com,SUPER_ADMIN,Germany,Niemcy
```

[Back to README](../README.md)
