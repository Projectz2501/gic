# Basic CRUD reference

Use the supplied Transport Type example as the starting point for the structure and layout of an ordinary CRUD. Adapt the fields, lookups, layout variants, and lifecycle to the target schema and module. Read the example as reference source.

| Component | File | Pattern to reuse |
| --- | --- | --- |
| Model | [TransportType.php](basic-crud/TransportType.php) | Define table and key metadata, return array records, and share the scoped query across reads. Map sortable and searchable fields to model-owned columns. |
| Controller | [Transport_type.php](basic-crud/Transport_type.php) | Give each action its own method and permission check. Handle form rendering and submission in separate branches. Prepare flash messages and row actions in the controller. |
| Add | [frmadd.php](basic-crud/views/frmadd.php) | Use a Bootstrap card, label and control rows, retained values, and Save and Cancel actions. |
| Edit | [frmedit.php](basic-crud/views/frmedit.php) | Use the same layout as Add with record defaults and a route for the selected record. |
| View | [frmview.php](basic-crud/views/frmview.php) | Present values read-only. Show status and audit details when the table supplies them. |
| List | [list.php](basic-crud/views/list.php) | Place feedback and the permitted Add action above the table. Keep row actions together in their own column. |

Apply the current GIC contracts when adapting the example.

- Use the target table's exact primary key, column lengths, foreign keys, defaults, and audit fields from its schema. Use the installed base model and keep field protection enabled with an explicit allowlist. Resolve statuses by code and ask before adding a new status.
- Use explicit routes and the route ID for record identity. Check the action resource and enforce POST and CSRF on writes. Use the requested deletion policy and the project's `MODULE_METHOD` resource names. The list and its read-only AJAX endpoint use the same permission.
- Prepare validation errors, retained values, options, URLs, and permission flags in the controller. Check both the write result and the transaction outcome where multiple writes are involved. Escape all dynamic values in the views.
- Use GIC's shared DataTables trait and initializer for lists. Follow Users and Roles for the GET feed, separate counts, and row actions. Use the target project's available status, template, and audit services.

Workspace clients can read the six files from `.agents/skills/ci4-crud/references/basic-crud/`. MCP clients can call `get_crud_example` with `part` set to `model`, `controller`, `frmadd`, `frmedit`, `frmview`, or `list`.
