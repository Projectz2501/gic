# Backend patterns

Use the application's working module as the implementation template. The examples below use a small illustrative table, `port_note_type`, with an auto-increment numeric key, a unique `code VARCHAR(16)`, `name VARCHAR(100)`, nullable `notes VARCHAR(255)` and a DB-owned `created_at`. The sample belongs to a global lookup with physical deletion explicitly allowed. Resolve these decisions again for each real table.

## Routes, classes and resources

| Method | Verb and path | Resource for this example |
| --- | --- | --- |
| `index` | GET `port_note_type`, redirect to list | The list endpoint checks `PORT_NOTE_TYPE_LIST` |
| `list` | GET `port_note_type/list` | `PORT_NOTE_TYPE_LIST` |
| `ajax_list` | POST `port_note_type/ajax_list` | `PORT_NOTE_TYPE_LIST` |
| `add` | GET and POST `port_note_type/add` | `PORT_NOTE_TYPE_ADD` |
| `view` | GET `port_note_type/view/(:num)` | `PORT_NOTE_TYPE_VIEW` |
| `edit` | GET and POST `port_note_type/edit/(:num)` | `PORT_NOTE_TYPE_EDIT` |
| `delete` | POST `port_note_type/delete/(:num)` | `PORT_NOTE_TYPE_DELETE` |

Use uppercase `MODULE_CONTROLLER_METHOD` for page and action resources. Keep implementation helpers private. Public endpoints that support a page, such as an AJAX list or a Select2 lookup, check that page's resource. For a lookup used by several pages, bind its allowed page contexts on the server and verify the corresponding resource for each request. Preserve existing grants when renaming a resource. Scope changes to resource definitions unless a grant is requested.

```php
// Add these lines to the matching section or route group in app/Config/Routes.php.
$routes->get('port_note_type', 'Port_note_type::index');
$routes->get('port_note_type/list', 'Port_note_type::list');
$routes->post('port_note_type/ajax_list', 'Port_note_type::ajax_list');
$routes->match(['GET', 'POST'], 'port_note_type/add', 'Port_note_type::add');
$routes->get('port_note_type/view/(:num)', 'Port_note_type::view/$1');
$routes->match(['GET', 'POST'], 'port_note_type/edit/(:num)', 'Port_note_type::edit/$1');
$routes->post('port_note_type/delete/(:num)', 'Port_note_type::delete/$1');
```

Keep the controller under `App\Controllers` and extend the project's `BaseController`. Where peers cache models, declare `protected $port_note_type_model;` and initialize it with `model('PortNoteType')` in `initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)` after calling the parent. Use `$this->template->render(['content' => $content])` to render the selected view. Use a configured module identifier when the host sets one on the router.

## Validation and request handling

Add public properties to the existing `Config\Validation` class. CI 4.7.5 supports `$this->validation->run($values, 'group_name')`. Use separate add/edit groups when their rules differ. The unique index on the sample's `code` justifies both rules below. A normal index does not establish uniqueness.

```php
public $port_note_type_add = [
    'code'  => ['label' => 'PortNoteType.code', 'rules' => 'required|max_length[16]|is_unique[port_note_type.code]'],
    'name'  => ['label' => 'PortNoteType.name', 'rules' => 'required|max_length[100]'],
    'notes' => ['label' => 'PortNoteType.notes', 'rules' => 'permit_empty|max_length[255]'],
];

public $port_note_type_edit = [
    'port_note_type_id' => ['label' => 'PortNoteType.id', 'rules' => 'required|is_natural_no_zero'],
    'code' => ['label' => 'PortNoteType.code', 'rules' => 'required|max_length[16]|is_unique[port_note_type.code,port_note_type_id,{port_note_type_id}]'],
    'name' => ['label' => 'PortNoteType.name', 'rules' => 'required|max_length[100]'],
    'notes' => ['label' => 'PortNoteType.notes', 'rules' => 'permit_empty|max_length[255]'],
];
```

### Add action

Load the validation service in the controller/base controller and load the form helper wherever the render branch calls it. `getErrors()` returns errors from the current service instance; `validation_errors()` retrieves native redirected errors as well. `withInput()` automatically flashes the current validation errors, so do not duplicate them with a custom error key for an ordinary non-sensitive form. The following is a complete illustrative add method using the example model and translation keys.

```php
public function add()
{
    if (!has_resource('PORT_NOTE_TYPE_ADD')) {
        return redirect()->to('/auth/nopermission');
    }

    if ($this->request->getMethod() === 'POST') {
        // Read only permitted form parameters.
        $params = array_intersect_key(
            $this->request->getPost() ?? [],
            array_flip(['code', 'name', 'notes'])
        );

        // Reject malformed scalar controls before database validation.
        foreach ($params as $field => $value) {
            if (!is_string($value)) {
                $this->validation->setError($field, lang('PortNoteType.invalid_input'));
            }
        }

        if ($this->validation->getErrors() !== [] ||
            !$this->validation->run($params, 'port_note_type_add')) {
            return redirect()->to('/port_note_type/add')
                ->withInput()
                ->with('message', [
                    'class'   => 'alert-warning',
                    'message' => lang('PortNoteType.check_fields'),
                ]);
        }

        // Prepare the persisted fields only after validation.
        $fields = $params;
        if (array_key_exists('notes', $fields) && $fields['notes'] === '') {
            $fields['notes'] = null;
        }

        try {
            $saved = $this->port_note_type_model->insert($fields);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException $exception) {
            log_message('error', 'Port note type insert failed.');
            $saved = false;
        }

        if (!$saved) {
            return redirect()->to('/port_note_type/add')
                ->withInput()
                ->with('message', [
                    'class'   => 'alert-danger',
                    'message' => lang('PortNoteType.message_failed_insert'),
                ]);
        }

        return redirect()->to('/port_note_type/list')
            ->with('message', [
                'class'   => 'alert-success',
                'message' => lang('PortNoteType.message_inserted'),
            ]);
    } else {
        // Render the GET branch; retrieve native errors and old input here.
        helper('form');
        $errors = validation_errors();
        $message = session()->getFlashdata('message') ?? [];
        $form_values = ['code' => '', 'name' => '', 'notes' => ''];

        foreach ($form_values as $field => $default) {
            $value = old($field, $default, false);
            $form_values[$field] = is_string($value) ? $value : $default;
        }

        $data = [
            'form_values' => $form_values,
            'errors'      => $errors,
            'message'     => $message,
        ];

        $content = view('port_note_type/frmadd', $data);
        return $this->template->render(['content' => $content]);
    }
}
```

### Edit action

First enforce `has_resource('PORT_NOTE_TYPE_EDIT')` and load the scoped row selected by the route, or return the application's missing-record response. The following method body excerpt uses that already authorized `$row`. For a tenant-scoped table include the trusted scope in the actual mutation, not only the initial lookup.

```php
if ($this->request->getMethod() === 'POST') {
    $form_url = '/port_note_type/edit/' . $row['port_note_type_id'];
    $params = array_intersect_key(
        $this->request->getPost() ?? [],
        array_flip(['code', 'name', 'notes'])
    );

    foreach ($params as $field => $value) {
        if (!is_string($value)) {
            $this->validation->setError($field, lang('PortNoteType.invalid_input'));
        }
    }

    // The validation-only identity comes from the authorized record, not POST.
    $values = $params;
    $values['port_note_type_id'] = (string) $row['port_note_type_id'];

    if ($this->validation->getErrors() !== [] ||
        !$this->validation->run($values, 'port_note_type_edit')) {
        return redirect()->to($form_url)
            ->withInput()
            ->with('message', [
                'class'   => 'alert-warning',
                'message' => lang('PortNoteType.check_fields'),
            ]);
    }

    $fields = $params;
    if (array_key_exists('notes', $fields) && $fields['notes'] === '') {
        $fields['notes'] = null;
    }

    try {
        $saved = $this->port_note_type_model->update($row['port_note_type_id'], $fields);
    } catch (\CodeIgniter\Database\Exceptions\DatabaseException $exception) {
        // A concurrent request can win the unique-key check before the write.
        log_message('error', 'Port note type update failed for ID {id}.', ['id' => $row['port_note_type_id']]);
        $saved = false;
    }

    if (!$saved) {
        return redirect()->to($form_url)
            ->withInput()
            ->with('message', [
                'class'   => 'alert-danger',
                'message' => lang('PortNoteType.message_failed_update'),
            ]);
    }

    return redirect()->to('/port_note_type/list')
        ->with('message', [
            'class'   => 'alert-success',
            'message' => lang('PortNoteType.message_updated'),
        ]);
} else {
    helper('form');
    $errors = validation_errors();
    $message = session()->getFlashdata('message') ?? [];

    // Restore submitted values, otherwise use the existing record.
    $form_values = [
        'code'  => (string) $row['code'],
        'name'  => (string) $row['name'],
        'notes' => (string) ($row['notes'] ?? ''),
    ];

    foreach ($form_values as $field => $default) {
        $value = old($field, $default, false);
        $form_values[$field] = is_string($value) ? $value : $default;
    }

    $data = [
        'record'      => $row,
        'form_values' => $form_values,
        'errors'      => $errors,
        'message'     => $message,
    ];

    $content = view('port_note_type/frmedit', $data);
    return $this->template->render(['content' => $content]);
}
```

Match the model's insert return contract (the example is an auto-increment table with a positive returned key); never claim success on a failed write. Do not assign DB-owned fields. Use explicit GET/POST routes, and redirect to the specific form URL on failure. If the model has its own field errors, flash only safe, translated errors under `errors` when necessary and use `$errors = session()->getFlashdata('errors') ?? validation_errors();` in the render branch for that form. Prepare lookup data, URLs and permission flags in the render branch.

**Sensitive forms:** In CI 4.7.5, `withInput()` stores raw GET and POST. Do not use it for forms containing credentials or other secrets. Instead, flash only allowlisted safe scalar values as `form_values`, and use `->with('errors', $this->validation->getErrors())` for failed validation. In the render branch use `$errors = session()->getFlashdata('errors') ?? validation_errors();` and restore `form_values` in the controller. Password controls remain blank. Keep an existing password if a permitted edit leaves it blank.

**Database outcome messages:** Use the project's `message` flash structure for every insert, update, delete/archive outcome. Check actual return values and transaction outcome before flashing success; on failure, preserve safe inputs for add/edit and show a translated failure message. Retrieve the flash message in the destination controller and pass it to the rendered view. Never put raw database exception text into flashdata.

## Model methods

| Method or setting | Project behavior to preserve |
| --- | --- |
| `$table`, `$primaryKey`, `$returnType` | Set exact schema names, key generation and array rows as in the supplied model. Use the actual base class and installed `App\Models\Traits\Datatables` where appropriate. |
| `get_one($options = [])` | Support the peer's scalar-key or associative-filter contract. An empty scope must never select an arbitrary first row for a write. |
| `get_many($options = [])` | Build the shared query, then apply `_limit` and `_offset` for the data page. Avoid interpreting a requested empty page as an unlimited query. |
| `get_total_records($options = [])` | Rebuild the eligible query with identical scope and relevant filters. Exclude pagination and ordering. Count distinct base keys when a join can multiply rows. |
| `custom_query($options = [])` | Select explicitly. Qualify joined column names. The supplied model has order/search maps and delegates to `order_by` and `search_by`. Strip recognized control options before passing fixed predicates to `where`, and use `whereIn` for validated value lists. Verify the peer's trait signature and option shape. |
| Writes and callbacks | For new ordinary models enable field protection with an explicit `$allowedFields` list compatible with callbacks. Existing legacy models may disable it and rely on a controller allowlist. Preserve callback timing and keep the request allowlist narrower than the model when a trusted service sets other fields. |

Status-aware models may extend `ExtendedModelWithStatus` and populate audit/history using `before_insert_callback`, `before_update_callback` and history callbacks. Inspect the base class and table before choosing them. Keep one owner for each timestamp. Generate an ordinary CI model or reuse the project's plain extended model when the table has no applicable status/history lifecycle.

## Mutation and failure handling

Check the action resource on every entry point. HTML pages in the supplied project use `return redirect()->to('/auth/nopermission');`. For AJAX, match the host's documented denial response and its DataTables handler. Check the HTTP verb inside destructive actions where legacy auto-routing is enabled. CSRF protection requires the application's filter as well as the form field. Use the model's established archive/status operation when present. A DB `ON DELETE` clause describes referential behavior and cannot authorize a UI delete.

When an action writes multiple tables, use the same connection and a transaction that rolls back on a failed write or exception. Model validation can return `false` before issuing SQL, so check both model results and transaction status. For a single statement, preserve the normal model callback lifecycle. For scoped mutations check the row affected or re-read for idempotent semantics. Handle expected duplicate and FK failures with an actionable translation and a log message free of submitted secrets.

The pinned framework implements [validation groups](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/Validation/Validation.php), [uniqueness rules](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/Validation/Rules.php) and [redirect input handling](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/HTTP/RedirectResponse.php) and [the native validation_errors() form helper](https://github.com/codeigniter4/CodeIgniter4/blob/v4.7.5/system/Helpers/form_helper.php).
