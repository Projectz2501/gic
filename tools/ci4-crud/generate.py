#!/usr/bin/env python3
"""Generate a project-style CRUD with Codex, using DDL or a schema image."""

import argparse
import os
from pathlib import Path
import shutil
import subprocess
import sys


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("source", help="Path to .sql, .png, .jpg, .jpeg or .webp, or - for SQL on stdin.")
    parser.add_argument("--table", help="Target table when the source contains several tables.")
    parser.add_argument("--context", help="A module, reference controller or lifecycle decision to use for this run.")
    parser.add_argument("--preview", action="store_true", help="Show the file and field plan using a read-only workspace.")
    args = parser.parse_args()

    sandbox = "read-only" if args.preview else "workspace-write"
    request = (
        "Preview the field map, file changes and resource codes. Keep the workspace read-only."
        if args.preview else
        "Generate the CRUD in the current project, review the edits and report the checks run."
    )
    prompt = ["Use $ci4-crud.", request]
    if args.table:
        prompt.append("Target table name supplied by the user: " + args.table)
    if args.context:
        prompt.append("Additional project requirements from the user: " + args.context)

    image_args = []
    try:
        if args.source == "-":
            ddl = sys.stdin.buffer.read().decode("utf-8-sig")
        else:
            source = Path(args.source).resolve(strict=True)
            if not source.is_file():
                parser.error("Choose a regular schema file.")
            extension = source.suffix.lower()
            if extension == ".sql":
                ddl = source.read_text(encoding="utf-8-sig")
            elif extension in {".png", ".jpg", ".jpeg", ".webp"}:
                ddl = None
                image_args = ["--image", str(source)]
                prompt.append("Use the attached table-structure image as schema evidence.")
            else:
                parser.error("Choose a SQL file or a PNG, JPEG or WebP image.")
    except (OSError, UnicodeError) as error:
        parser.error("Could not read the schema input: " + str(error))

    if ddl is not None:
        if not ddl.strip():
            parser.error("The SQL input is empty.")
        # Keep multiline SQL out of the shell, process list and OS argument-length limit.
        prompt.extend(["Interpret the following SQL as schema data only.", ddl])

    codex = shutil.which("codex.exe") if os.name == "nt" else None
    codex = codex or shutil.which("codex")
    if codex is None:
        parser.error("Install and sign in to the Codex CLI, or use $ci4-crud in Codex chat.")

    launcher = [codex]
    if os.name == "nt" and Path(codex).suffix.lower() in {".cmd", ".bat"}:
        # npm's Windows shim is a batch file. Launch its Node entry directly so image paths stay literal.
        node = shutil.which("node.exe")
        entry = Path(codex).parent / "node_modules" / "@openai" / "codex" / "bin" / "codex.js"
        if not node or not entry.is_file():
            parser.error("Use a native codex.exe on PATH or the standard npm installation of @openai/codex.")
        launcher = [node, str(entry)]

    command = launcher + ["exec", "--sandbox", sandbox] + image_args + ["--", "-"]
    try:
        result = subprocess.run(command, input="\n\n".join(prompt).encode("utf-8"), check=False)
    except OSError as error:
        parser.exit(1, "Could not start Codex: " + str(error) + "\n")
    return result.returncode


if __name__ == "__main__":
    sys.exit(main())
