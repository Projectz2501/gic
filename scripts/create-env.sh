#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

target="${1:-.env}"
template="${2:-.env.example}"

if [[ -e "$target" ]]; then
    echo "$target already exists; keeping its settings."
    exit 0
fi
command -v openssl >/dev/null || { echo 'Install openssl first.' >&2; exit 1; }
umask 077
cp "$template" "$target"
sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 24)/" "$target"
sed -i "s/^DB_ROOT_PASSWORD=.*/DB_ROOT_PASSWORD=$(openssl rand -hex 24)/" "$target"
sed -i "s/^LOCAL_UID=.*/LOCAL_UID=$(id -u)/" "$target"
sed -i "s/^LOCAL_GID=.*/LOCAL_GID=$(id -g)/" "$target"
echo "Created $target with generated database passwords."
