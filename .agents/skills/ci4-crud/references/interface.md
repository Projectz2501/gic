# Forms, DataTables and language files

## Add, edit and view

Use the same Bootstrap 5 card and row layout as `frmadd.php`, `frmedit.php` and `frmview.php`. Keep their routes and headings distinct. The controller supplies `$errors`, `$form_values`, `$message`, lookup options, URLs and permission flags; every shared form partial receives the applicable values explicitly. In the explicit form-rendering `else` branch the controller loads the form helper and calls `$errors = validation_errors();` to recover native redirected validation errors. For forms with secrets, it may use `$errors = session()->getFlashdata('errors') ?? validation_errors();` after flashing only approved values and explicitly provided errors. The renderer passes the resulting array as `errors`. Never read flashdata, call `old()`, invoke validation, check resources, or fetch records in a view. Use only simple presentation conditionals, loops, translations, CSRF markup and escaping. The add view receives controller-prepared defaults.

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

Confirm the peer's initialization, request verb, CSRF transport and version of the jQuery plugin. Use the list and the AJAX endpoint together. Report-only screens in this project sometimes disable paging or return `data` only. Ordinary server-side CRUD lists need the complete response below.

| Stage | Contract |
| --- | --- |
| Read | Accept `draw`, `start`, `length`, `search.value`, `columns` and `order`. Enable SearchBuilder only when installed and used by the target list. Validate shapes, clamp the offset, and bound the page size using the project's configured limit. Offer the `All` choice only if the backend supports it. When enabled, handle `length = -1` as all eligible results. Otherwise use the peer's bounded response to unsupported lengths. |
| Scope | Build immutable options from the authenticated scope and fixed lifecycle filters. Exclude records the user cannot read from the rows and both counts. |
| Filter | Map allowed DataTables keys to server-owned model columns. The model's existing contract may take `_search`, `_columns`, `_order` and `_search_builder`. Match the exact shapes from its trait. Treat search values as bound data and identifiers/operators as allowlisted choices. |
| Count | `recordsTotal` uses fixed scope only. `recordsFiltered` adds interactive filters and search. Neither count includes `_limit`, `_offset` or ordering. |
| Page | Add validated ordering, a stable PK tie-breaker, `_limit` and `_offset` only to the data query. Fetch the page via `get_many()` and return the JSON keys used in the view. |
| Render | Use `$.fn.dataTable.render.text()` for untrusted text in DataTables 1.x. Build action URLs from trusted route definitions and encoded keys. If returning a project-rendered action partial, only that column should render trusted action markup and it must be non-searchable and non-orderable. |

```php
// $scope, $filters and $paging contain only server-approved options.
$total = $model->get_total_records($scope);
$filtered_options = $scope + $filters;
$filtered = $model->get_total_records($filtered_options);
$rows = $model->get_many($filtered_options + $paging);

return $this->response->setJSON([
    'draw'            => (int) $draw,
    'recordsTotal'    => (int) $total,
    'recordsFiltered' => (int) $filtered,
    'data'            => $rows,
]);
```

Use distinct keys for scope and normalized filter options. On the PHP array union the left-hand values win. Use a model method that explicitly combines predicates when the same column participates in several constraints. Separate ordering from filtering even if the project's trait normally accepts both. If the CSRF filter rotates tokens, use the existing AJAX utility to send and refresh the token on each draw. Check a second request after search or pagination.

For a lookup that uses the standard CI CSRF filter and has no shared AJAX wrapper, the server can add `'csrfHash' => csrf_hash()` to its successful JSON response. Prepare `$ajax_url = site_url('port_note_type/ajax_list');`, `$csrf_token_name = csrf_token();` and `$csrf_token_hash = csrf_hash();` in the list controller, pass them to the view, and render them in escaped `data-*` attributes. The following fragment shows the matching client for the sample's two text columns. Generate the action column and authorized action partial when wiring the full list.

```php
<table id="portNoteTypeList" class="table table-bordered align-middle w-100"
       data-url="<?= esc($ajax_url, 'attr') ?>"
       data-token-name="<?= esc($csrf_token_name, 'attr') ?>"
       data-token-hash="<?= esc($csrf_token_hash, 'attr') ?>">
    <thead><tr>
        <th scope="col"><?= esc(lang('PortNoteType.code')) ?></th>
        <th scope="col"><?= esc(lang('PortNoteType.name')) ?></th>
    </tr></thead>
    <tbody></tbody>
</table>
```

```javascript
$(function () {
    const table = document.getElementById('portNoteTypeList');
    const textCell = $.fn.dataTable.render.text();

    $(table).DataTable({
        serverSide: true,
        processing: true,
        ajax: {
            url: table.dataset.url,
            type: 'POST',
            data: function (request) {
                request[table.dataset.tokenName] = table.dataset.tokenHash;
            },
            dataSrc: function (response) {
                table.dataset.tokenHash = response.csrfHash;
                return response.data;
            }
        },
        columns: [
            { data: 'code', render: textCell },
            { data: 'name', render: textCell }
        ]
    });
});
```

If a page performs several simultaneous POSTs or has additional forms, use its existing shared token rotation and failure recovery for every form and table. Preserve a safe empty state when an AJAX error, expired session or denied permission interrupts a draw.

## Language keys

Use the application's actual `app/Language/<locale>/` directories. The worked example uses `PortNoteType.php` and common `Application.*` actions already defined in the project. Its English entries include `id`, `code`, `name`, `notes`, `invalid_input`, `check_fields`, `message_inserted`, `message_updated`, `message_deleted` and each failure message used by the generated code. Add the page titles, empty state and remaining actual keys. When the target requires English and Portuguese, keep the locale key sets aligned. An explicit English-only request takes precedence. Retain the application's own locale names, accents and terminology.

When the controller uses `old()` for non-sensitive forms, see [the CodeIgniter 4.7.5 helper](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/Common.php). The DataTables documentation covers [server-side processing](https://datatables.net/manual/server-side) and [text rendering](https://datatables.net/manual/data/renderers).
