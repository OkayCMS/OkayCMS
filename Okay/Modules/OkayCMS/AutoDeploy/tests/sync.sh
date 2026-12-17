#!/usr/bin/env bash
set -euo pipefail
sync=$(cd "$(dirname "$0")/.." && pwd)/cli/sync.sh
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
cd "$tmp"
git init -q -b dev
git config user.name Test
git config user.email test@example.org
echo base > 'a file'
git add .
git commit -qm base
git clone -q --bare . origin.git
git remote add origin "$tmp/origin.git"
git switch -qc incoming
echo remote > 'a file'
git commit -qam fix
git push -q origin HEAD:dev
git switch -q dev
id=$(date -u +%Y%m%d%H%M%S)-1111111111111111
run() { bash "$sync" dev "$id" "$@"; }
conflict() {
    local rc=0
    run "$@" > result || rc=$?
    [[ $rc == 42 ]]
    token=$(awk '/^CONFIRM /{print $2}' result)
    [[ -n $token ]]
}
echo local > 'a file'
git commit -qam fix
echo staged > 'a file'
git add 'a file'
conflict
echo edited > 'a file'
conflict "$token"
[[ $(cat 'a file') == edited ]]
run "$token"
[[ $(cat 'a file') == remote ]]
git switch -qc recovery "refs/autodeploy/backups/$id/head"
git stash apply --index "refs/autodeploy/backups/$id/worktree"
[[ $(cat 'a file') == edited && $(git show ':a file') == staged ]]
git restore --staged --worktree -- .
git switch -q dev
run
git remote set-url origin "$tmp/missing"
if run; then exit 1; fi
echo PASS
