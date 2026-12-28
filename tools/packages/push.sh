#!/bin/sh
# Copies every package to its own repository: push.sh branch main https://github.com/Predjee
# With PACKAGES_KEYS, a directory with a key per repository, it signs in with those.
set -eu

type=$1
name=$2
target=$3
clones=$(mktemp -d)
source=$(git rev-parse --short HEAD)

for package in packages/*; do
    repository=$(basename "$package")
    clone="$clones/$repository"
    if [ -n "${PACKAGES_KEYS:-}" ] && [ ! -f "$PACKAGES_KEYS/$repository" ]; then
        echo "::warning::$repository has no repository yet: make it and run tools/packages/keys.sh, see CONTRIBUTING.md."
        continue
    fi
    if [ -n "${PACKAGES_KEYS:-}" ]; then
        export GIT_SSH_COMMAND="ssh -i $PACKAGES_KEYS/$repository -o IdentitiesOnly=yes"
    fi
    git clone --quiet "$target/$repository.git" "$clone"
    if [ "$type" = branch ]; then
        git -C "$clone" checkout --quiet "$name" 2>/dev/null || git -C "$clone" checkout --quiet -B "$name"
    fi
    git -C "$clone" rm -rq --ignore-unmatch .
    git archive "HEAD:$package" | tar -x -C "$clone"
    git -C "$clone" add -A
    if [ "$type" = tag ]; then
        git -C "$clone" commit --quiet --allow-empty -m "$name"
        git -C "$clone" tag "$name"
        git -C "$clone" push --quiet --atomic origin HEAD "$name"
    elif ! git -C "$clone" diff --cached --quiet; then
        git -C "$clone" commit --quiet -m "Predjee/hive-bundle@$source"
        git -C "$clone" push --quiet origin "HEAD:$name"
    fi
    echo "$repository"
done
rm -rf "$clones"
