# Default CRUD template

Use Default as the starting point for an ordinary CRUD. Its views follow Users and extend the GIC application layout. Adapt the fields, validation, lookups, and record lifecycle to the target schema.

| Component | File | Pattern to reuse |
| --- | --- | --- |
| Model | [DefaultModel.php](default/DefaultModel.php) | Define table and key metadata, protect write fields, and reuse the scoped query for detail, list, and DataTables reads. |
| Controller | [DefaultController.php](default/DefaultController.php) | Check action resources, prepare view data, validate writes, and report their outcomes. |
| Add | [frmadd.php](default/views/frmadd.php) | Define the add card, field rows, validation errors, and Save and Cancel actions. |
| Edit | [frmedit.php](default/views/frmedit.php) | Define the edit card and controls with retained values and the selected record's route. |
| View | [frmview.php](default/views/frmview.php) | Show read-only fields and audit details when available. |
| List | [list.php](default/views/list.php) | Keep feedback and Add above the bordered DataTable and group row actions in their own column. |

Replace the placeholders before installing a module.

- Set `{{TABLE}}`, `{{PRIMARY_KEY}}`, `{{DISPLAY_FIELD}}`, and `{{DISPLAY_FIELD_LENGTH}}` from the schema. Rename the classes and files for the module. Adjust route parameter types for the primary key. Apply the eligible-record scope to both reads and writes.
- Set `{{VIEW_DIRECTORY}}`, `{{LANGUAGE_FILE}}`, `{{VALIDATION_GROUP}}`, `{{ROUTE_NAME_PREFIX}}`, and `{{MODULE_CODE}}` to the project's module names. Add the named routes, language strings, and validation rules. Use the actual authorization guard for the target module.
- Register the uppercase `MODULE_METHOD` resources and check the same list resource on the GET data feed. Apply CSRF to every write route. Use the previously agreed deletion policy to implement `removeRecord()`. Apply the table's audit convention and resolve statuses by code. Ask before adding a new status.
- Pass approved text fields and errors back to the form. For forms with secrets, use the protected flash approach in Users. For related writes, such as a role and its grants, use a transaction and check each result.
- Keep form, detail and list markup in the four module views and extend `gic/layout`. Render authorized actions in the detail view and server-rendered list fallback. Use `gic/crud/actions` to render action HTML for the DataTables AJAX response.

Workspace clients can read the PHP files from `.agents/skills/ci4-crud/references/default/`. MCP clients can call `get_crud_example` with `part` set to `model`, `controller`, `frmadd`, `frmedit`, `frmview`, or `list`.
