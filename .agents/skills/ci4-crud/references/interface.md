# Forms, DataTables and language files

## Add, edit and view

Use the Bootstrap 5 card and row layout in the Default `frmadd.php`, `frmedit.php` and `frmview.php` examples. Define each page's markup in its own view and extend `gic/layout`. Keep their routes and headings distinct. The controller supplies `$errors`, `$form_values`, `$message`, lookup options, URLs and permission flags. In the explicit form-rendering `else` branch the controller loads the form helper and calls `$errors = validation_errors();` to recover native redirected validation errors. For forms with secrets, it may use `$errors = session()->getFlashdata('errors') ?? validation_errors();` after flashing only approved values and explicitly provided errors. The renderer passes the resulting array as `errors`. Never read flashdata, call `old()`, invoke validation, check resources, or fetch records in a view. Use only simple presentation conditionals, loops, translations, CSRF markup and escaping. The add view receives controller-prepared defaults.

The following field belongs inside a POST form containing `csrf_field()`. It illustrates the same control on create and edit, using a raw form value already prepared by the controller and escaping it at the output boundary.

```php
<div class="row mb-2">
    <label class="col-md-4 col-form-label" for="port-note-code">
        <?= esc(lang('PortNoteType.code')) ?>
    </label>
    <div class="col-md-6">
        <input id="port-note-code" name="code" type="text" maxlength="16" required
               class="form-control<?= isset($errors['code']) ? ' is-invalid' : '' ?>"
               value="<?= esc($form_values['code'], 'attr') ?>"
               <?php if (isset($errors['code'])): ?>aria-invalid="true" aria-describedby="port-note-code-error"<?php endif; ?>>
        <?php if (isset($errors['code'])): ?>
            <div class="invalid-feedback" id="port-note-code-error"><?= esc($errors['code']) ?></div>
        <?php endif; ?>
    </div>
</div>
```

- Escape dynamic text with `esc()`, and URL and input attributes with `esc($value, 'attr')`. Render flash messages from the existing `['class', 'message', 'icon']` structure, with known classes/icons and escaped message text. Where a translated link is needed, render it separately.
- Render read-only details as text or disabled controls, in the same card layout. Expose a translated return action. Display a delete/archive button only when the supplied permission flag allows it. It submits a CSRF-protected POST to its specific route; the controller enforces the resource check independently.
- For a checkbox with explicit true/false semantics, ensure unchecked submits a defined zero and failed validation restores its state. Keep missing, false and NULL distinct for a tri-state field. Use labels supplied by the existing FK selector and verify the submitted key also belongs to the allowed scope.
- Supply URLs and script data from the controller. For URLs or translated text embedded in a script tag, serialize with `json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)`. Load the project's existing scripts and styles once.

## Server-side DataTables

Data lists use the model trait `App\Models\Traits\Datatables` and the shared browser initializer in `src/public/assets/js/data-lists.js` by default. Use the Users and Roles list views, controllers, and models as references.

1. In the model, use the trait and pass `dataTablePage($query, $request, $columns, $uniqueKey)` a fresh query builder. Apply the authorized scope before calling it. The query must return one row per record. Pass an ordered list of trusted SQL columns that matches the displayed data columns. Supply a unique key for stable sorting.
2. Declare a read-only GET `ajax_list` route. Check the same resource as the list page before querying. Return JSON with `draw`, `recordsTotal`, `recordsFiltered`, and `data`. Select the public row fields explicitly. Derive action URLs from named routes and permissions. Return 401 for a missing session and 403 for denied access.
3. Render the list through `gic/layout` with `dataTableUrl` and `dataTableStart`. Use the `data-datatable-list` wrapper, the `data-datatable-url` table, and `data-field` headers. Mark the plain-text record name header with `data-record-name`. Render the `data-field="actions"` column with `gic/crud/actions` in both the server-rendered list and the AJAX response. Pass permitted actions to the partial so it can render translated labels for View, Edit, other actions, and Delete in that order. Keep CSRF fields in action forms. Keep server-rendered rows and pagination under the same authorization for browsing without JavaScript.
4. Verify search, sorting, a second page, empty results, action permissions, and denied AJAX access. Both counts must use the same fixed scope. The total is measured before search and the filtered count after search. Pagination applies only to the returned rows.

The trait accepts `draw`, `start`, `length`, `search.value`, and `order`. It bounds the page length to 100 and treats `length = -1` as that maximum. Use the model's column map for sorting and its scoped builder for searches.

## Language keys

Use the application's actual `app/Language/<locale>/` directories. The worked example uses `PortNoteType.php` and common `Application.*` actions already defined in the project. Its English entries include `id`, `code`, `name`, `notes`, `invalid_input`, `check_fields`, `message_inserted`, `message_updated`, `message_deleted` and each failure message used by the generated code. Add the page titles, empty state and remaining actual keys. When the target requires English and Portuguese, keep the locale key sets aligned. An explicit English-only request takes precedence. Retain the application's own locale names, accents and terminology.

When the controller uses `old()` for non-sensitive forms, see [the CodeIgniter 4.7.5 helper](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/Common.php). The DataTables documentation covers [server-side processing](https://datatables.net/manual/server-side) and [text rendering](https://datatables.net/manual/data/renderers).
