#!/usr/bin/env bash
set -euo pipefail
export GIT_TERMINAL_PROMPT=0
branch=$1
id=$2
confirm=${3:-}
[[ $branch == dev || $branch == production ]]
[[ $id =~ ^[0-9]{14}-[a-f0-9]{16}$ ]]
[[ $(git symbolic-ref --short HEAD) == "$branch" ]] || { echo "Unexpected branch"; exit 1; }
for marker in MERGE_HEAD CHERRY_PICK_HEAD REVERT_HEAD rebase-merge rebase-apply; do
    [[ ! -e $(git rev-parse --git-path "$marker") ]] || exit 1
done
git fetch --no-tags origin "refs/heads/$branch"
target=$(git rev-parse --verify 'FETCH_HEAD^{commit}')
head=$(git rev-parse HEAD)
printf 'HEAD %s -> %s\n' "$head" "$target"
counts=$(git rev-list --left-right --count "$head...$target")
read -r ahead behind <<< "$counts"
printf 'Local: %s, incoming: %s\n' "$ahead" "$behind"
dirty=$(git status --porcelain=v1 --untracked-files=no)
if [[ -n $dirty || $ahead != 0 ]]; then
    printf '%s\n' "$dirty"
    git cherry -v "$target" "$head"
    git diff --stat "$head" "$target"
    # Bind confirmation to the exact tracked changes and both tips.
    token=$( { echo "$head $target"; git diff --binary; git diff --cached --binary; } | git hash-object --stdin)
    if [[ $confirm != "$token" ]]; then
        echo "CONFIRM $token"
        exit 42
    fi
    # Reject ignored and untracked paths that the replacement would touch.
    list=$(mktemp)
    trap 'rm -f "$list"' EXIT
    git diff --no-renames --diff-filter=A --name-only -z "$head" "$target" > "$list"
    while IFS= read -r -d '' path; do
        [[ ! -e $path && ! -L $path ]] || { echo "Preserve: $path"; exit 1; }
    done < "$list"
    ref=refs/autodeploy/backups/$id
    git update-ref "$ref/head" "$head" ""
    echo "Backup: $ref/head"
    if [[ -n $dirty ]]; then
        snapshot=$(git stash create "AutoDeploy $id")
        [[ -n $snapshot ]]
        git update-ref "$ref/worktree" "$snapshot" ""
        git rev-parse --verify "$ref/worktree^{commit}"
        echo "Backup: $ref/worktree"
        git restore --source=HEAD --staged --worktree -- .
    fi
    # --keep refuses to overwrite obstructing untracked files.
    git reset --keep "$target"
else
    git merge --ff-only --no-overwrite-ignore "$target"
fi
[[ $(git rev-parse HEAD) == "$target" ]]
echo "Commit: $target"
# Prune only this module's timestamped refs after 30 days.
cutoff=$(date -u -d '30 days ago' +%Y%m%d%H%M%S) || exit 0
git for-each-ref --format='%(refname) %(objectname)' refs/autodeploy/backups/ |
while read -r name oid; do
    if [[ $name =~ ^refs/autodeploy/backups/([0-9]{14})-[a-f0-9]{16}/(head|worktree)$ && ${BASH_REMATCH[1]} < $cutoff ]]; then
        git update-ref -d "$name" "$oid"
    fi
done
