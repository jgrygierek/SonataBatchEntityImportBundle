# Overriding templates

Bundle has three templates:

- `select_file` - form with file,
- `edit_matrix` - preview of data, where it can be edited before saving,
- `button` - import button shown on the list of admin.

You have two ways to override templates globally:

- **Configuration** - just change paths to templates in your configuration file.
Values in this example are default ones and will be used if nothing will be changed.

```yaml
sonata_batch_entity_import:
    templates:
        select_file: '@SonataBatchEntityImport/select_file.html.twig'
        edit_matrix: '@SonataBatchEntityImport/edit_matrix.html.twig'
        button: '@SonataBatchEntityImport/button.html.twig'
```

- **Bundle directory** - put your templates in this directory:

```
templates/bundles/SonataBatchEntityImportBundle
```

Templates `select_file` and `edit_matrix` extend layout of Sonata (`base_template`) and define their content in `form` block,
which is rendered by both layouts of Sonata (standard and ajax).
Template `button` should check access to import (`admin.hasAccess('import')`), the same as default one.

Templates can be also changed in single [custom controller](controller.md#custom-controller), by overriding
`getSelectFileTemplateName()` and `getMatrixEditTemplateName()` methods.

[Back to README](../README.md)
