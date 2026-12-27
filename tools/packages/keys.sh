#!/bin/sh
# Lets the Packages workflow write to the repository of every package, with a key per repository that opens nothing else. Run it again after adding a
# package: it makes new keys for all of them. Needs `gh`, signed in as somebody who may change the repositories.
set -eu

owner=$(gh repo view --json owner --jq .owner.login)
bundle=$(gh repo view --json nameWithOwner --jq .nameWithOwner)
keys=$(mktemp -d)
trap 'rm -rf "$keys"' EXIT
title='Packages workflow of hive-bundle'

for package in packages/*; do
    repository=$(basename "$package")
    ssh-keygen -q -t ed25519 -N '' -C "$title" -f "$keys/$repository"
    gh api "repos/$owner/$repository/keys" --jq ".[] | select(.title == \"$title\") | .id" | while read -r old; do
        gh api --method DELETE "repos/$owner/$repository/keys/$old" >/dev/null
    done
    gh repo deploy-key add "$keys/$repository.pub" --repo "$owner/$repository" --title "$title" --allow-write >/dev/null
    rm "$keys/$repository.pub"
    echo "$repository"
done
tar -C "$keys" -cz . | base64 | gh secret set PACKAGES_KEYS --repo "$bundle"
