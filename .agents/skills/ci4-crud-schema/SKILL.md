---
name: ci4-crud-schema
description: Read a MySQL or MariaDB table definition, SQL file, or Workbench/phpMyAdmin structure screenshot for a CodeIgniter 4 CRUD. Extract a field map and identify missing facts that affect routes, writes, validation, or relations.
---

# Read the table

1. Identify the target table. Read pasted DDL or a file as text. Include inline constraints, named indexes and any subsequent `ALTER TABLE` statements for this table. In a multi-table export, use the named table and consult other definitions only for its relations. Skip DML. Never execute a dump to inspect it.
2. For an image, read the table header and every visible column. In Workbench inspect PK, NN, UQ, UN and AI, the type, and the default. In phpMyAdmin inspect Null, Key, Default and Extra. A key icon can denote an index. Preserve exact identifiers, including underscores. Classify anything cropped, unreadable or implied by an icon with an unknown meaning as unknown. A Browse/results screenshot usually identifies names and sample values only.
3. Resolve missing facts from a checked-in migration, matching model, or an already configured read-only metadata connection for the named table. Prefer `SHOW CREATE TABLE` for indexes and FKs when available. Ask for the Structure view, DDL, or a specific missing fact only when it changes the generated behavior. If supplied DDL conflicts with the target schema for a material field, show the conflict and resolve the affected operation. Keep working on independent pieces.
4. Record the table name, PK columns in order, key generation, exact type and size, unsigned flag, nullability, defaults, generated expressions, unique key groups, and declared FK columns, targets and referential actions. Preserve the difference between an omitted value, SQL NULL, an empty string, zero and a database-generated default.
5. Produce one row per field with `column | database definition | source on create | source on edit | control/display | validation`. A value source can be user, DB default, application callback, existing record or unknown. Record index groups and unresolved decisions below the table. Give the map to the generator in the same run. Only persist a separate schema report when requested.

## Map fields to behavior

| Schema or domain evidence | Implement |
| --- | --- |
| Generated/auto-increment key, generated expression or DB-maintained timestamp | Omit from write input. Use the route key and existing display convention. |
| Caller-assigned key or string/UUID primary key | Follow the actual format and uniqueness policy. A natural key may be required on create and immutable on edit. Choose a matching route constraint and preserve leading zeros. |
| Composite key or no PK | Look for the application's existing composite-key or relationship editor. Use all key parts for scoped reads and writes. If identity is ambiguous, ask which row identity or workflow applies before generating write routes. CI4's ordinary `$primaryKey` takes one column. |
| `CHAR` / `VARCHAR(n)`, `TEXT` | Input or textarea with a matching length where one exists. Require a value only when the create/edit contract calls for it. Apply uniqueness only for a declared index or explicit business rule. |
| Integer, decimal, boolean | Honor range and signedness. Keep `DECIMAL(p,s)` values as decimal strings and validate both precision and scale. Confirm a boolean convention before treating `TINYINT(1)` as a checkbox. Preserve zero. |
| Date, datetime, time | Validate the actual SQL format and convert to/from the project's input format. Use the existing timezone convention. |
| Nullable field or insert default | Convert blanks to NULL only for fields whose contract permits it. Omit a defaulted value on insert when the DB owns it. Preserve an omitted edit field and accept an explicit clear only where permitted. |
| Declared FK, enum or finite status | Use the established lookup or literal options and validate submitted values on the server. Keep an existing inactive FK displayable during edit and follow the project's reassignment policy. An `_id` suffix alone does not identify a target or its label. |
| Audit fields, password, token, blob or JSON | Resolve the project's owner, dedicated field workflow and visibility. Use existing credential/upload handling. Exclude secrets from forms' old-input storage, lists, detail output and logs. |
| Unique index over several columns | Validate the tuple in its actual scope and exclude the edited record by its verified identity. Preserve the database constraint as the final check. |

## Two cases from the existing Workbench model

The `report_type` definition contains `code VARCHAR(45)`. Its listed indexes do not establish uniqueness for `code`. An uppercase, unique resource-code rule from a different module does not apply here. The `role_resource` table uses the pair `role_role_id` and `resource_id` as its primary key. Preserve the unusual first name exactly. A role-to-resource assignment screen is an appropriate starting point if the host already uses one.
