#!/bin/sh
# Copies every package to its own repository: push.sh branch pre-1.0 https://github.com/Predjee
set -eu

type=$1
name=$2
target=$3
clones=$(mktemp -d)
source=$(git rev-parse --short HEAD)

for package in packages/*; do
    repository=$(basename "$package")
    clone="$clones/$repository"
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
