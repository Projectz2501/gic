---
name: ci4-crud-review
description: Check a generated or existing CodeIgniter 4.7.5 CRUD against its MySQL schema, per-method resources, form flows, DataTables response and Bootstrap 5 conventions. Use at the end of generation or when reviewing an existing MVC module.
---

# Verify a CRUD module

Read the supplied schema, the target module and its nearest working peer. During generation, fix regressions within scope and rerun affected checks. For a review-only request, return findings with file locations and reproducible expected behavior.

| Exercise | Evidence to collect |
| --- | --- |
| Routes and permissions | Route verbs, key placeholders, controller class/file casing and every action match. Direct requests with a missing resource or out-of-scope record use the host's denial response. Render action links only for allowed resources. A direct GET to the mutation is rejected even with legacy auto-routing. |
| Create | Explicit POST and render-else branches. Valid input saves one record and redirects with a success flash; failed insert (false or exception) redirects to the form with a failure flash and safe prior input. Missing required data and a duplicate return to the form with translated field errors and no write. DB defaults and callbacks populate their own fields. |
| Edit and view | Explicit POST and render-else branches for edit; successful and failed updates have the matching flash and redirect. Edit with an unchanged unique value succeeds. A duplicate on a different row fails. Route identity wins over posted identity. Zero, NULL, an empty form value, a missing field and an unchanged secret exercise distinct paths. Detail view escapes values and has no write submission. |
| Delete/archive | The confirmed policy and its resource agree with the route, server guard, form and success/failure flash message; verify both outcomes. Handle a missing row, a repeated submission, an FK restriction and an attempted cross-scope mutation. Verify any multi-write rollback on a disposable database. |
| Lists and lookups | Page, search and sort operate on the same permitted records. A hit outside the first page is found. The total is before interactive filters, filtered total before pagination, and displayed rows are the requested page. Both counts retain the fixed scope. Ordering uses a fixed map and stable key tie-breaker. |
| Presentation | The layout, per-action flash messages, retained input, accessible labels, CSRF handling, missing/empty list states, translations and DataTables text rendering work for the target Bootstrap/jQuery versions. Verify that ordinary validation failures use native `withInput()`, and the controller retrieves the redirected validation errors into `$errors = validation_errors();` in the render branch and passes that variable with prepared form values to every form and partial. Credential/secret forms flash only approved values and explicitly provided errors, never raw POST; the render branch reads the custom error bag with native fallback. Check first GET has an empty error array. Views have no session/request/validation/model calls or permission decisions; presentation conditionals, loops, translations, CSRF markup and escaping are allowed. Make an invalid submit, correct it and resubmit. |
| Repeat generation | Compare changes against existing work. No duplicate routes, groups, translations or resource entries. Review any actual file or config collision before replacing customized behavior. |

Prefer the project's usual PHP 8.5.12 test command. Lint every changed PHP file with that binary, verify the resolved routes (for example `php spark routes` when the command exists), and run the relevant existing feature tests. Exercise list → add → view → edit → delete/archive in a disposable fixture when one is available. Link any unexecuted check to the missing runtime, table, credential-free fixture or role assignment. State which outcomes you actually observed.
