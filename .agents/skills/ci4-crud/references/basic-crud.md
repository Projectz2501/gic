# Default CRUD template

Use Default as the starting point for an ordinary CRUD. Its views share the same GIC layouts as Users and Roles. Adapt the fields, validation, lookups, and record lifecycle to the target schema.

| Component | File | Pattern to reuse |
| --- | --- | --- |
| Model | [DefaultModel.php](default/DefaultModel.php) | Define table and key metadata, protect write fields, and reuse the scoped query for detail, list, and DataTables reads. |
| Controller | [DefaultController.php](default/DefaultController.php) | Check action resources, prepare view data, validate writes, and report their outcomes. |
| Add | [frmadd.php](default/views/frmadd.php) | Use the shared card, field rows, validation errors, and Save and Cancel actions. |
| Edit | [frmedit.php](default/views/frmedit.php) | Reuse the Add layout with retained values and the selected record's route. |
| View | [frmview.php](default/views/frmview.php) | Show read-only fields and audit details when available. |
| List | [list.php](default/views/list.php) | Keep feedback and Add above the bordered DataTable and group row actions in their own column. |
| Shared fields | [_form_fields.php](default/views/_form_fields.php) | Adapt the example input to the actual schema. Keep labels and controls aligned with the shared form footer. |

Replace the placeholders before installing a module.

- Set `{{TABLE}}`, `{{PRIMARY_KEY}}`, `{{DISPLAY_FIELD}}`, and `{{DISPLAY_FIELD_LENGTH}}` from the schema. Rename the classes and files for the module. Adjust route parameter types for the primary key. Apply the eligible-record scope to both reads and writes.
- Set `{{VIEW_DIRECTORY}}`, `{{LANGUAGE_FILE}}`, `{{VALIDATION_GROUP}}`, `{{ROUTE_NAME_PREFIX}}`, and `{{MODULE_CODE}}` to the project's module names. Add the named routes, language strings, and validation rules. Use the actual authorization guard for the target module. Use a single shared field partial for Add and Edit.
- Register the uppercase `MODULE_METHOD` resources and check the same list resource on the GET data feed. Apply CSRF to every write route. Use the previously agreed deletion policy to implement `removeRecord()`. Apply the table's audit convention and resolve statuses by code. Ask before adding a new status.
- Pass approved text fields and errors back to the form. For forms with secrets, use the protected flash approach in Users. For related writes, such as a role and its grants, use a transaction and check each result.
- Keep shared form, detail, and list layouts under `src/app/Views/gic/crud/`. Use view sections for module-specific content such as Roles' Resources tab. Include the authorized action forms and server-rendered list fallback.

Workspace clients can read the PHP files from `.agents/skills/ci4-crud/references/default/`. MCP clients can call `get_crud_example` with `part` set to `model`, `controller`, `frmadd`, `frmedit`, `frmview`, `list`, or `form_fields`.
