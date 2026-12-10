#!/usr/bin/env python3
"""Expose the versioned project rules to local MCP clients over stdio."""

from pathlib import Path
from typing import Literal

from mcp.server.fastmcp import FastMCP
from mcp.server.fastmcp.prompts.base import UserMessage
from mcp.types import ToolAnnotations


PROJECT = Path(__file__).resolve().parents[2]
SKILLS = PROJECT / ".agents" / "skills"
SECTIONS = {
    "agent": PROJECT / "agent.md",
    "schema": SKILLS / "ci4-crud-schema" / "SKILL.md",
    "generate": SKILLS / "ci4-crud" / "SKILL.md",
    "backend": SKILLS / "ci4-crud" / "references" / "backend.md",
    "interface": SKILLS / "ci4-crud" / "references" / "interface.md",
    "review": SKILLS / "ci4-crud-review" / "SKILL.md",
}
Section = Literal["agent", "schema", "generate", "backend", "interface", "review"]
server = FastMCP("ci4-crud", instructions="Project-specific CRUD guidance for CodeIgniter 4.7.5.")


def read_section(section: Section) -> str:
    # Each public name maps to a checked-in guide. The client cannot supply a file path.
    return SECTIONS[section].read_text(encoding="utf-8")


@server.tool(annotations=ToolAnnotations(
    readOnlyHint=True, destructiveHint=False, idempotentHint=True, openWorldHint=False,
))
def get_crud_guide(section: Section) -> str:
    """Read one section of the project's CRUD template."""
    return read_section(section)


@server.prompt()
def generate_ci4_crud(ddl: str = "") -> list[UserMessage]:
    """Start a project-style CRUD from DDL, or attach a schema image in the client."""
    # Send the actual guides so clients that cannot follow local Markdown links can use them.
    guides = "\n\n".join(read_section(section) for section in SECTIONS)
    messages = [UserMessage(guides)]
    if ddl.strip():
        messages.append(UserMessage("Generate the CRUD for the following schema data.\n\n" + ddl))
    else:
        messages.append(UserMessage("Generate the CRUD for the table-structure image attached to this request. If no schema is visible, request the image or DDL."))
    return messages


if __name__ == "__main__":
    server.run(transport="stdio")
