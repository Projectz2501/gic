---
name: ci4-crud
description: Generate or extend a basic MVC CRUD in an existing CodeIgniter 4.7.5, PHP 8.5.12 and Bootstrap 5 project from MySQL or MariaDB DDL, a .sql file, or an attached table-structure screenshot. Use for the full module including routes, permissions, validation, models, forms, DataTables and language keys.
---

# Generate the module

Run the following workflow in a single request. A schema-only request ends with the field map. A generation request ends with edits in the working project and verification. If the user requests a preview, describe the paths, field mapping and permissions before making edits.

1. Locate the application and read the root `AGENTS.md` and its linked `agent.md` if present. Inspect a comparable controller, its model and base class, views, routes, public groups in `Config\Validation`, language files, resource registration and one DataTables initialization. Match an ordinary maintenance screen. Determine the target's actual RBAC module, authentication scope, delete behavior and supported locales.
2. Apply `$ci4-crud-schema` to the supplied DDL or attachment. When working from the project kit, its instructions are in `.agents/skills/ci4-crud-schema/SKILL.md`. Keep evidence for key fields, defaults, uniqueness, FK targets and null handling. Resolve only material ambiguities with the user.
3. Use the [backend patterns](references/backend.md) and [form and list patterns](references/interface.md). Generate the whole vertical slice. Keep existing shared files intact and integrate new entries exactly once. Use explicit GET/POST route declarations for the actual key type.
4. Implement `list`, `add`, `view`, `edit`, the confirmed delete/archive behavior and `ajax_list` when the list is server-side. Use explicit POST `if` / form-rendering `else` branches in both `add` and `edit`. POST reads permitted parameters, validates with a named public group in `Config\Validation`, prepares the database fields, and checks the write outcome. Redirect validation and database failures to the form with recoverable safe input and an actionable `message` flash; success redirects with an `alert-success` flash. Delete/archive likewise flashes its actual outcome. Use native `withInput()` for ordinary non-sensitive forms. In the render branch, load the form helper and call `$errors = validation_errors();`; pass `errors` explicitly to the form and prepare old values, messages, lookup options, URLs and permission flags in the controller. For secrets, flash only approved non-secret values and explicit errors; read the custom errors with native fallback. Views consume supplied data only; allow presentation logic, translations, CSRF markup and escaping.
5. Name each page or action resource in uppercase as `MODULE_CONTROLLER_METHOD`, such as `USER_ADD` or `USER_DELETE`. Keep controller helpers private. A public support endpoint uses the resource of the page it serves, including AJAX listings and Select2 lookups. Align button visibility, menu visibility and endpoint guards. Keep existing parent/tenant restrictions. Register resource definitions through the project workflow and preserve existing grants.
6. Apply `$ci4-crud-review`. In the project kit its instructions are in `.agents/skills/ci4-crud-review/SKILL.md`. Report the generated paths, list URL, resource codes, actual checks and unresolved decisions. When a project dependency is absent, give the missing class, helper or policy and finish the independent parts.

## Expected files

For a table `port_note_type` in an application with the naming seen in the supplied examples, the controller is `app/Controllers/Port_note_type.php`, the model is `app/Models/PortNoteType.php`, and the view directory is `app/Views/port_note_type/`. Generate `list.php`, `frmadd.php`, `frmedit.php` and `frmview.php`. Some modules name the list view `index.php`. Match the reference and render that exact filename. Merge the module's routes, validation groups, resource definitions and language keys. Reuse an existing shared form partial when available.

The `add()` GET branch must render `frmadd.php` and the `edit()` GET branch must render `frmedit.php` in the module's view directory. Both views can include the same field partial.

When a local MCP guide provider is configured, its `get_crud_guide` tool can supply the same rules by section. If an independent schema provider is configured, use its advertised read-only metadata capability only for an unresolved fact. Pasted DDL and attached images can drive the complete workflow directly.
