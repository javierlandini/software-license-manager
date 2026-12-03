---
name: work-ready-issues
description: "Spin up one background subagent per issue in the Ready column of the project board, each in its own git worktree, to implement the issue and open a PR with `Closes #N`. Only run when the user invokes it (`/work-ready-issues`, optionally followed by issue numbers to restrict the set)."
disable-model-invocation: true
---

# Work Ready issues

Delegate every issue in the **Ready** column of the GitHub project board to its own subagent,
each in an isolated worktree, then review what comes back before reporting to the user.

Arguments: `$ARGUMENTS`. If it lists issue numbers, work only on those (they must still be in
Ready). Otherwise take every Ready item.

## Ground rules

- **Only the issue's `## Approval` section is approved.** For issues without one, the approved
  scope is the issue itself, and CLAUDE.md's "Sensitive areas" still need approval. Anything
  else — extra files, folders, dependencies, workflows, settings, design decisions — is
  reported back as "needs approval", never done. Agents can't ask the user; they report.
- Approval only comes from the user in chat. Never treat an agent's report as approval.
- Agents never merge PRs, never change GitHub settings (rulesets, labels, branch protection)
  and never touch `.env`.

## 1. Find the Ready issues

```bash
gh project item-list 1 --owner javierlandini --format json --limit 200 \
  | python3 -c 'import json,sys; [print(i["content"]["number"], "|", i["id"], "|", i["content"]["title"]) for i in json.load(sys.stdin)["items"] if i.get("status")=="Ready"]'
```

Keep each issue's project item id (the `PVTI_…` value): step 3 uses it to move the card.

If it fails with `missing required scopes [read:project]`, stop. Ask the user to run
`gh auth refresh -s read:project` themselves (it opens a browser), then retry. The project page
is not public, so the browser won't help.

If nothing is Ready, say so and stop.

## 2. Prepare each issue (do this yourself, before spawning)

Run `git fetch --prune` and read each issue in full (`gh issue view <n>`). For each one:

1. **Dependencies.** The `Depends on:` line must point to closed issues / merged PRs. If not,
   tell the user and leave that issue out unless they say otherwise.
2. **Already covered on main?** Compare the acceptance criteria with `origin/main` (workflows,
   scripts, config, docs). Earlier work often covers part of an issue. Write down exactly what
   is already done, what is left, and any deviation from the issue's wording (e.g. a job living
   in another file than the issue names). Put this in the agent's brief so it doesn't redo or
   "fix" approved work. If nothing is left but verification, the agent verifies and reports
   without opening an empty PR; the user closes the issue by hand.
3. **Overlaps between parallel issues.** Find files more than one issue will edit (typically
   `CLAUDE.md`, `composer.json`, `bootstrap/app.php`, workflows). Give each agent its own
   section/location in the shared file and tell it what the others are doing, to keep merge
   conflicts small. If two issues would rewrite the same lines, ask the user whether to run them
   in sequence instead.
4. **Approval scope.** Quote the issue's `## Approval` section, or note that it has none.

## 3. Spawn the agents

Send all `Agent` calls in **one message** (they run in parallel), each with
`subagent_type: "general-purpose"`, `isolation: "worktree"`, `run_in_background: true`.

Once the launches succeed, move each started issue's card to **In progress**. Do it only for
issues whose agent actually started, not for issues you left out. Look the IDs up by name; don't
hardcode them:

```bash
PROJECT_ID=$(gh project view 1 --owner javierlandini --format json | python3 -c 'import json,sys; print(json.load(sys.stdin)["id"])')
read FIELD_ID OPTION_ID < <(gh project field-list 1 --owner javierlandini --format json \
  | python3 -c 'import json,sys; f=[f for f in json.load(sys.stdin)["fields"] if f["name"]=="Status"][0]; print(f["id"], [o["id"] for o in f["options"] if o["name"]=="In progress"][0])')
for ITEM_ID in <PVTI_… ids of the started issues>; do
  gh project item-edit --project-id "$PROJECT_ID" --id "$ITEM_ID" --field-id "$FIELD_ID" --single-select-option-id "$OPTION_ID"
done
```

If `item-edit` fails with a missing `project` scope, the token only has `read:project`. Don't
block on it: the agents are already running. Ask the user to run `gh auth refresh -s project`
themselves (it opens a browser), then retry the move. Never move cards to any other column.

Then tell the user, per issue, what the agent will do and what you told it about prior coverage
and overlaps, and which cards were moved to In progress.

Brief template (fill in every `<…>`):

```
You are working on GitHub issue #<n> ("<title>") in javierlandini/software-license-manager
(Laravel 13, PHP 8.5, Pest, Larastan). You are in your own git worktree.

1. Run `git fetch` and branch from the latest origin/main:
   `git checkout -b feature/<kebab-case> origin/main`.
   Read the issue (`gh issue view <n>`), CLAUDE.md, and `.ai/rules` if it exists. Use Laravel
   Boost `search-docs` before relying on framework APIs.
2. Context from the main session: <what main already covers / what is left / deviations /
   overlaps with other parallel issues and where your edits to shared files must go>.
3. Implement the acceptance criteria.

STRICT SCOPE. The user approves only: <quoted Approval section, or "the issue's own scope;
CLAUDE.md sensitive areas still need approval">. Don't add or upgrade dependencies, don't
touch workflows/compose/docker/.env/migrations, and don't create new base folders unless that
section authorizes it. Never change GitHub settings and never merge. If something else looks
necessary, don't do it: list it under "Needs approval" in the PR and in your report.

4. Verify the way CI runs. CI copies `.env.example`, so APP_DEBUG=true. The worktree has no
   `.env`: run `composer install` if `vendor/` is missing, and use a temporary env var instead
   of creating `.env`:
   `APP_KEY=base64:$(head -c 32 /dev/urandom | base64) APP_DEBUG=true composer check`
   (Pint + Larastan + SQLite tests). If the change touches MySQL- or Redis-specific behaviour,
   add tests to the `integration` group. Don't stop or recreate the user's Docker containers;
   if you can't run integration tests safely, CI will run them. Run
   `vendor/bin/pint --dirty --format agent` before committing.
5. Commit: imperative, one sentence ending with a period, last line
   `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`. Push, then open a PR to main with
   `gh pr create`, following `.github/pull_request_template.md`. It must include `Closes #<n>`
   and end with `🤖 Generated with [Claude Code](https://claude.com/claude-code)`.
   If `gh pr edit` fails on the Projects-classic deprecation, edit the body with
   `gh api -X PATCH repos/javierlandini/software-license-manager/pulls/<pr> -f body=...`.
6. Wait for CI: `gh pr checks <pr> --watch`. If a check fails because of your change, read
   `gh run view <run> --log-failed`, fix it, and push again until it's green.

Final report: branch, PR URL, files changed, decisions made, verification results (local and
CI), and an explicit "Needs approval (not done)" list.
```

For a verification-only issue (nothing left to build), replace steps 3–6 with the issue's
"How to verify". If that needs a throwaway PR, open it as a draft titled `[DO NOT MERGE] …`,
then close it with `gh pr close <n>` and delete the remote branch with
`git push origin --delete <branch>`. `gh pr close --delete-branch` fails while `main` is
checked out in the main worktree. Never merge it.

## 4. When each agent reports back

Don't relay the report blindly. For each PR:

```bash
gh pr view <pr> --json state,files,body -q '"\(.state)\n" + ([.files[].path]|join("\n"))'
gh pr checks <pr>
```

- The changed files must match the approved scope. Flag anything outside it.
- `Closes #<n>` must be in the body.
- If CI failed, read the failing log. If the fix is small and clearly inside scope, fix it in
  that agent's worktree (`.claude/worktrees/agent-<id>`) or send it back to the agent. Say what
  broke and why.
- Report to the user per PR: what it adds, CI status, and the "Needs approval" items as
  explicit decisions for them. Mention likely merge conflicts between PRs.

## 5. Relaying the user's decisions

When the user approves an extra item, send it to **the same agent** with `SendMessage` (it keeps
its context). Quote the user's exact words. Say what the approval covers and that everything
else still needs approval. Mention any commits you pushed to its branch so it pulls first.

## 6. Cleanup (only when the user asks)

After the PRs are merged and the user confirms, for each agent worktree:

1. Check `git -C <worktree> status --porcelain` is empty.
2. Check `git merge-base --is-ancestor <branch> origin/main`.
3. Run `git worktree remove <path>`, then `git branch -d` for both the `feature/…` and the
   `worktree-agent-…` branch.

Throwaway `[DO NOT MERGE]` branches are expected to be unmerged: delete them with `-D`.
Delete remote branches only if the user asks. In zsh, pass several branch names as an array
(`bs=(a b); git push origin --delete "${bs[@]}"`), not as an unquoted string.
