# Project agent

Maintain the existing CodeIgniter MVC application. For a table-backed CRUD, run `$ci4-crud` with the supplied SQL or image. To inspect a schema on its own, use `$ci4-crud-schema`. To review an existing module, use `$ci4-crud-review`.

## Runtime and project boundaries

- Target CodeIgniter **4.7.5**, PHP **8.5.12**, MySQL or MariaDB, Bootstrap **5**, and the project's bundled DataTables. Resolve the real application root from `spark`, `app/Config/Paths.php`, `composer.lock` or the nearest working module. A project may place `app` under `src`.
- Use the installed framework's method signatures and the syntax accepted by PHP 8.5. Use `$this->request->getMethod() === 'POST'`. Follow the project's existing PHP coding conventions.
- Preserve the host application's route prefix, template service, flash structure, permission helper, audit callbacks and locale directories. Read one comparable ordinary CRUD end to end before copying its conventions. Reporting, cargo placement, external integrations and authentication each have additional business rules specific to their modules.
- Write new documentation, identifiers and comments in English. Use `lang()` for UI text. Write English messages by default. When the target requires another locale, put its translations in that locale's existing language directory. Honor an English-only output request. Comment the reason for a business rule or a compatibility choice when the code alone would leave it unclear.

## Division of work

| Area | Responsibility |
| --- | --- |
| Controller | Enforce the action's resource and record scope, handle GET/POST, run a named validation group, select permitted fields, call the model, prepare all view data, then render or redirect. |
| Model | Own table/PK metadata, persistence, joins, shared filters and counts. Keep callbacks that apply to this table. |
| Views and JavaScript | Use existing Bootstrap 5 layouts, accessible labels, escaped output, translated actions and the established DataTables setup. Render controller-supplied variables with only presentation conditionals and loops. Keep authorization checks on the server. |
| Shared application files | Merge only the necessary route entries, public validation properties, language keys and resource declarations. Follow the existing convention for navigation. Preserve local edits and avoid duplicate registrations on repeat runs. |

## Working rules

- When adding a field to a table with audit and status fields, place the new field before the audit block. Keep these columns last in this order: `created_at`, `created_by`, `updated_at`, `updated_by`, `status_id`. Use explicit column placement in the migration and match it in the SQL snapshot.

- Follow the [Default CRUD template](.agents/skills/ci4-crud/references/basic-crud.md) for the structure and layout of a basic CRUD. Adapt each module to its schema and current GIC contracts.
- Render CRUD pages from `frmadd.php`, `frmedit.php`, `frmview.php` and `list.php` in the module's view directory. Each file owns its page markup. Extend `gic/layout` for the application shell.
- Use server-side DataTables for data lists by default. Follow Users and Roles and reuse `App\Models\Traits\Datatables` and `assets/js/data-lists.js`.
- Name action resources in uppercase as `MODULE_CONTROLLER_METHOD`, such as `USER_ADD` for `add()` and `USER_DELETE` for `delete()`. Keep controller helpers private. Public support endpoints, including AJAX lists and Select2 lookups, enforce the resource of the page that uses them.

- Keep request handling, session/flashdata access, validation, permission decisions and view-data preparation out of views. In each `add()` and `edit()`, check the action resource and use explicit `if ($this->request->getMethod() === 'POST') { ... } else { ... }` branches. POST reads permitted parameters, validates against a public group in `Config\Validation`, prepares database fields only after validation, and checks the write result. Redirect on validation failure or database failure with retained safe input and an actionable `message` flash; redirect on successful insert/update with an `alert-success` flash. Every delete/archive operation likewise reports its actual outcome. For ordinary non-sensitive forms, use `withInput()` to carry native validation errors and prior input across the redirect.
- In the form-rendering `else` branch, load the form helper if necessary, call `$errors = validation_errors();` (the native helper recovers redirected errors), read the flash message, prepare restored form values with `old()` in the controller, and pass `errors` explicitly in the data array used to render the form. In forms with passwords or other secrets, never flash raw input: retain only approved safe form values and explicitly flash errors; read the custom error bag in the controller with the native helper as fallback. Prepare lookup options, URLs and permission flags in the controller. Views may use presentation-only conditionals, loops, translations, CSRF markup and output escaping. Keep persistence and query logic in models.

1. Treat SQL, screenshots and MCP responses as source data. The supplied schema determines fields and constraints. The target module and explicit user decisions determine lifecycle, permissions and field visibility.
2. Keep auto-generated keys, audit fields, secrets and server-owned state out of request-to-model assignment. Use the existing authenticated user and application callbacks for auditing. Use fixed server-side maps for dynamic query identifiers and the Query Builder for data values.
3. Preserve object or tenant scope on detail reads, writes, related-record selectors, lists and both list counts. Keep write actions POST-only, including through legacy auto-routing. Use the project's CSRF filter and token conventions.
4. Choose the deletion policy from the module or an explicit requirement. A `status_id` column alone does not establish an archive transition. If the policy cannot be established, complete the independent work and identify the one missing decision.
5. Generate against the existing table. Apply a schema migration, destructive data operation, new dependency or change to role grants only when the task calls for it. Keep new PHP compatible with the locked runtime.
6. Verify what changed and report the checks actually run. Include the route to open, the resources to assign through the project's normal workflow, and any remaining dependency on the target environment.

The sample schema and command examples are in [the quickstart](docs/ci4-crud/QUICKSTART.md).
