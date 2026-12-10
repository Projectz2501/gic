# Generate a CodeIgniter CRUD from a table

Use this kit in a CodeIgniter **4.7.5** project running PHP **8.5.12**, MySQL/MariaDB and Bootstrap **5**. The project keeps its own PHP dependencies. Codex reads the schema, inspects a neighboring CRUD, writes the module, then checks the result.

## Install the project files

Save `ci4-crud-project.patch` locally. From the root of the target Git working tree, run the following commands. Adjust the path to your downloaded patch as needed. The first command checks for conflicts without modifying any files.

```sh
git apply --check ci4-crud-project.patch
git apply ci4-crud-project.patch
```

If the project already has a root `AGENTS.md`, apply the patch with `--exclude=AGENTS.md` in **both** commands, then add the following sentence to the existing file. `For table-backed CRUD work, read and apply agent.md.` If it also has an `agent.md`, exclude that file too, and merge its rules with the accompanying `agent.md`. Review any other collision individually to preserve existing customizations. For projects with `src/app`, install these instructions at the repository root and leave the application under `src`.

| File | Purpose |
| --- | --- |
| `AGENTS.md` and `agent.md` | Codex discovery and shared project responsibilities, restrictions and stack. |
| `.agents/skills/ci4-crud/SKILL.md` | The single entry point that implements the full MVC module. |
| `.agents/skills/ci4-crud-schema/SKILL.md` | Schema extraction and field mapping for DDL and screenshots. |
| `.agents/skills/ci4-crud-review/SKILL.md` | Acceptance checks for routes, writes, permissions, forms and list counts. |
| `.agents/skills/ci4-crud/references/backend.md` and `interface.md` | Adaptable PHP examples, model contracts, routes, Bootstrap controls and the DataTables response. |
| [Default CRUD template](../../.agents/skills/ci4-crud/references/basic-crud.md) | The schema-neutral model, controller, and `frmadd.php`, `frmedit.php`, `frmview.php`, and `list.php` views with their own page markup. |
| `tools/ci4-crud/generate.py` | Optional terminal entry point for SQL files, SQL on stdin and images. |
| `tools/ci4-crud/mcp_server.py` and `requirements.txt` | Optional local MCP provider for clients that consume prompts or tools. |

Standard data lists use the server-side `App\Models\Traits\Datatables` trait and the shared `assets/js/data-lists.js` initializer. The bundled assets are from the npm packages `datatables.net@3.1.7` and `datatables.net-bs5@3.1.7`. Users and Roles are the working examples.

## Run it in Codex

Open the target project. Type the skill name, then paste the DDL or attach an image showing the table's structure. These are complete example prompts.

```text
$ci4-crud Generate the CRUD for the attached Workbench structure screenshot.
Use the same module and permissions as the neighboring lookup tables.
```

```text
$ci4-crud Generate the CRUD for port_note_type. It is a global lookup in OPERATIONS.
Use a server-side DataTable. Physical deletion is allowed for this example.

CREATE TABLE port_note_type (
    port_note_type_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(16) NOT NULL,
    name VARCHAR(100) NOT NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (port_note_type_id),
    UNIQUE KEY uq_port_note_type_code (code)
);
```

For the SQL example, the expected entry point is `/port_note_type/list`. The form edits `code`, `name` and `notes`. The model omits the generated ID and timestamp on insert. Saving an unchanged code on edit succeeds, and another row's code is rejected. Clearing `notes` writes NULL. The list page and its AJAX endpoint both require `PORT_NOTE_TYPE_LIST`. Deletion uses a CSRF-protected POST and requires `PORT_NOTE_TYPE_DELETE`.

Validation groups are public properties in `app/Config/Validation.php`. Add and edit use a POST branch for validation and persistence, and an explicit else branch for rendering. For ordinary forms, `withInput()` preserves input and native validation errors on a failed POST; the controller calls `validation_errors()` when preparing `$errors` in the render branch. It passes `errors`, prepared form values, messages and lookup data to the view. Secret-bearing forms retain approved values and explicit errors only. Successful and failed database writes always set an appropriate flash message. The view only renders the supplied data; it does not read session flashdata, requests or validation services.

For a real screenshot, include the table name, column names, data types, PK, nullability and defaults. Include the Indexes or Foreign Keys pane if it governs uniqueness or a selector. A cropped picture can still be used for the visible parts. The generator requests only missing information that changes the result. Add a module, reference controller or deletion policy in the same prompt when the schema cannot express it.

## Run it from a terminal

Launch from the target Git project. The optional launcher uses Python 3 and an authenticated Codex CLI on PATH. It sends DDL on standard input and attaches an image directly to the model. The same command accepts either input type. In Windows PowerShell, `py -3` can replace `python3`.

```sh
python3 tools/ci4-crud/generate.py database/port_note_type.sql --context "Use OPERATIONS. Allow physical deletion for this lookup."
python3 tools/ci4-crud/generate.py docs/table-structure.png
python3 tools/ci4-crud/generate.py database/schema.sql --table port_note_type --preview
```

Use `-` as the source for UTF-8 SQL on standard input. Pass a module, reference screen or deletion policy with `--context`. The default runs Codex with workspace write access. `--preview` uses a read-only sandbox and produces a field and file plan. The launcher waits for Codex and propagates its exit status. When a noninteractive run reports a missing decision, answer it in the project conversation or supply it in a new run with `--context`.

To work interactively with the Codex CLI, these commands also accept a follow-up clarification. The single quotes keep the shell from expanding the skill name. The image example uses `--` to end option parsing.

```sh
codex '$ci4-crud Generate the CRUD from database/port_note_type.sql.'
codex --image docs/table-structure.png -- '$ci4-crud Generate the CRUD for this table.'
```

## Use with an MCP client

The optional development server exposes the read-only `get_crud_guide` and `get_crud_example` tools and the `generate_ci4_crud` prompt, which accepts optional DDL. Fetch the baseline instructions with `get_crud_guide` and `{"section":"basic_crud"}`. Fetch an example file with `get_crud_example` and a part such as `{"part":"frmadd"}`. For an image-based schema, select the prompt and attach the structure screenshot in a client that supports image attachments. The host agent reads or edits the target application using its own workspace access. For live table metadata, the schema skill can use an independently configured read-only DB provider.

Install the pinned SDK in a development environment with Python 3.10 or later. These example commands register the provider for the current checkout using absolute paths. On Windows, `.crud-venv/Scripts/python.exe` replaces `.crud-venv/bin/python`. Registration is optional for both Codex commands above.

```sh
python3 -m venv .crud-venv
.crud-venv/bin/python -m pip install -r tools/ci4-crud/requirements.txt
codex mcp add ci4-crud -- "$PWD/.crud-venv/bin/python" "$PWD/tools/ci4-crud/mcp_server.py"
codex mcp list
```

In a generic MCP inspector, initialize the connection, call `tools/list`, then call `get_crud_guide` with `{"section":"schema"}`. Under `prompts/list`, select `generate_ci4_crud` and supply DDL. The prompt returns the current guides followed by the schema request. A client that exposes only tools can fetch the named sections and run the same workflow.

See the guides for [Codex project instructions](https://developers.openai.com/codex/guides/agents-md/), [repository skills](https://developers.openai.com/codex/skills/), [MCP configuration](https://developers.openai.com/codex/mcp/), [MCP prompts](https://modelcontextprotocol.io/specification/2025-11-25/server/prompts) and the [official Python SDK](https://github.com/modelcontextprotocol/python-sdk).
