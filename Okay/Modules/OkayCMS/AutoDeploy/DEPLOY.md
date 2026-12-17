# AutoDeploy 2.0

Run from an existing dev or production checkout with Git 2.28+, Bash, proc_open and an SSH identity for origin. Set OKAY_DEPLOY_DIR in PHP-FPM to a writable private directory outside all web roots. Default is .okay-deploy next to the project. Keep .git inaccessible over HTTP. Every worker for this checkout must share this directory and support flock.

Grant auto_deploy for logs, additionally auto_deploy_run for settings, migrations and ordinary updates, and additionally auto_deploy_force for replacing tracked changes. Review existing manager grants after upgrade. The webhook never confirms replacement. Resolve obstructing untracked files manually. Stop other file writers during replacement.

Backups are local Git refs, not database snapshots. They expire after 30 days on subsequent successful Git syncs with GNU date. Recover in a separate worktree using the ID from the log.

```bash
git worktree add --detach ../recovery refs/autodeploy/backups/ID/head
# Only when the log lists a worktree snapshot
git -C ../recovery stash apply --index refs/autodeploy/backups/ID/worktree
```

Run bash tests/check.sh /path/to/php separately for PHP 7.4, 8.3 and 8.5. On staging verify all three roles, simultaneous webhook and manual runs, Composer failure, migrations, cache clearing and log rotation. A failed post-update build does not roll back files or database migrations.
