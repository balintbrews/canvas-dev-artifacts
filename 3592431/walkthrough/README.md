# MR !2113 walkthrough series: patterns in Canvas Headless

> **Status:** the reviewer accepted anomaly **A1** (stale insert after publish)
> as merge-blocking. The A1 fix was pushed as `ea5d3c3b` on top of `37b3643b`,
> byte-identical to the reviewed `../fix/a1-fix.diff`. The series was later
> rebased without changes onto `1.x` `a5476fb8`, so the MR head is now
> `66b4a8e8` and its pipeline 1076353 succeeded (see `../test-report.md`,
> "Current status"). None of these clips were recorded on `66b4a8e8`. Two sets
> of evidence are kept apart:
>
> - **Original evidence (`37b3643b`, no A1 fix):** clips 01, 02, 03a–03e,
>   04a–06d. Clip 02 is kept unchanged as the before-fix record of A1.
> - **A1 patch (`37b3643b` + `a1-fix.diff`, applied uncommitted and UI rebuilt,
>   recorded 2026-11-27; the same content was later pushed as `ea5d3c3b`):**
>   clips `02-after-fix`, `02s-a` and `02s-b`. The other clips were **not**
>   re-recorded on the patched tree.

- **Tested code:** MR head `37b3643b3d9d9c58e11b4dca5b96224dc6088721`, rebased
  on `1.x` `b8193c29`, re-verified against the live MR head before capture and
  again, read-only, for the A1 patch clips (still `37b3643b`, pipeline 1071180
  success). The series was later rebased, with no patch changes, onto `1.x`
  `a5476fb8` (MR head `66b4a8e8`); no clip was recorded on that tree.
- **Contents of the head:** the five original commits, the schema-upgrade fix
  (`44c04170`, "normalize component versions in headless pattern previews") and
  the translation-override follow-up (`37b3643b`).
- **Runtime:** local sandbox. Drupal at `http://127.0.0.1:8080`, built from that
  tree (UI build and `updb` after the rebase). Next.js template at
  `http://localhost:3000`, using SDK and adapter tarballs built from the MR
  packages (byte-identical to `37b3643b`).
- **Browser:** Chrome via agent-browser.
- **Recording:** each clip is a single continuous take, trimmed only at the
  ends, with no speed-ups. Every clip is 1920×1080 at 30 fps with a 1 s final
  hold.
- **Terminal clips:** `termctrl` recordings of real commands.
  `evidence-scripts/` holds the PHP scripts used on camera and runnable wrappers
  for them (the wrappers resolve their own directory; the on-camera copies lived
  in the session scratchpad). All of them are read-only except the fixture,
  override and lifetime setters.
- **Per-clip data:** milestone logs (`*-milestones.txt`,
  `*-termctrl-markers.txt`) and render plans (`*-render-plan.json`) sit next to
  each clip. Times below are positions in the rendered clips.

## Clips

| Clip                                                    | Length | Shows                                                                                                                                                |
| ------------------------------------------------------- | ------ | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| `01-create-pattern-from-frontend-components.mp4`        | 0:32   | Pattern created through the real UI, frontend-only Library, thumbnails                                                                               |
| `02-edit-publish-reuse-pattern.mp4`                     | 1:45   | Edit with auto-save, saved vs auto-saved thumbnail, publish, anomaly A1, reinsert, publish page, public page                                         |
| `03a-schema-upgrade-thumbnail-insert-editor.mp4`        | 0:36   | Fix 1: the stored 3-tag pattern is upgraded to 2 tags in the thumbnail, the insert and the editor                                                    |
| `03b-terminal-stored-data-and-override.mp4`             | 0:23   | Stored config unchanged; French language override added (fixture)                                                                                    |
| `03c-language-override-default-preview.mp4`             | 0:16   | Fix 2: with the override present, default-language previews render; French is unsupported                                                            |
| `03d-terminal-data-unchanged-override-removed.mp4`      | 0:23   | Override and stored config unchanged by the previews; override removed                                                                               |
| `03e-supplement-state-hashes-before-after-previews.mp4` | 0:41   | Supplement: full SHA-256 of stored config, raw auto-save record and French override, before and after two isolated preview requests (no editor load) |
| `04a-ordinary-page-regression.mp4`                      | 0:51   | Components tab and hover, insert, edit, undo, redo, publish, public page                                                                             |
| `04b-non-headless-patterns-unaffected.mp4`              | 0:15   | Editor without headless access: all patterns listed                                                                                                  |
| `05a-admin-disabled-missing-patterns.mp4`               | 0:17   | Enabled pattern renders; disabled and missing patterns do not                                                                                        |
| `05b-unauthorized-preview-subject.mp4`                  | 0:20   | Preview-only user: pattern editor, draft preview and thumbnail all denied                                                                            |
| `05c-terminal-access-log.mp4`                           | 0:12   | Drupal log: 403 "The pattern may not be viewed", 404 for the missing pattern                                                                         |
| `06a-terminal-short-token-lifetime.mp4`                 | 0:15   | Demo setup: token lifetime 900 s to 120 s                                                                                                            |
| `06b-session-renewal-and-expiry-recovery.mp4`           | 3:02   | Renewal keeps the pattern; renewal blocked, then expiry recovers the pattern                                                                         |
| `06c-terminal-token-lifetime-restored.mp4`              | 0:15   | Lifetime restored to 900 s                                                                                                                           |
| `06d-supplement-renewal-recovery-with-request-log.mp4`  | 3:01   | Supplement: a fresh take of 06b with a timestamped blocking-rule log and request log (`06d-request-and-rule-log.md`)                                 |

### A1 patch (`37b3643b` + `../fix/a1-fix.diff`, since pushed as `ea5d3c3b`, now `66b4a8e8` after the rebase)

| Clip                                          | Length | Shows                                                                                                                                                                                                                                                         |
| --------------------------------------------- | ------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `02-after-fix-edit-publish-reuse-pattern.mp4` | 1:23   | Replacement for 02: edit with auto-save, saved thumbnail, publish, updated thumbnail, then Insert copies the published edit with **no reload**; page published; public page. Request log: `02-after-fix-network.txt`                                          |
| `02s-a-after-fix-delayed-listing-refetch.mp4` | 1:08   | Supplement: the test harness delays the listing reply by 6 s after a pattern publish. The Library shows a loading skeleton, not the stale list, then the thumbnail and Insert use the published edit. Logs: `02s-a-events.txt`, `02s-a-network.txt`           |
| `02s-b-after-fix-failed-listing-refetch.mp4`  | 1:18   | Supplement: the harness aborts the listing refetch. An error card replaces the list (no stale insert); "Try again" keeps the error (existing behavior); a reload recovers and Insert copies the published edit. Logs: `02s-b-events.txt`, `02s-b-network.txt` |

The harness pieces are visible only in their effect and are listed in the event
logs: `evidence-scripts/delay-pattern-list.js` delays the in-page listing GET
while a `sessionStorage` flag is set, and an agent-browser
`network route … --abort` aborts it. Both were installed off camera and removed
after use.

## Case matrix

| #   | Assertion                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   | Evidence (clip @ time)                                                        | Result                                                   |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------- | -------------------------------------------------------- |
| 1   | A pattern can be created in the UI from frontend components (Create pattern on a Card Container)                                                                                                                                                                                                                                                                                                                                                                                                                                                            | 01 @ 0:04–0:13                                                                | Pass                                                     |
| 2   | The headless Library lists only patterns built entirely from frontend components; the enabled SDC-root and nested-SDC patterns are hidden. 04b, the non-headless editor, lists all enabled patterns including those two. The disabled fixture pattern is listed in neither                                                                                                                                                                                                                                                                                  | 01 @ 0:18–0:22; 04b @ 0:06–0:14                                               | Pass                                                     |
| 3   | Pattern thumbnail is rendered by the frontend                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               | 01 @ 0:22–0:27                                                                | Pass                                                     |
| 4   | Multi-root pattern thumbnail shows both roots                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               | 01 @ 0:27–0:31                                                                | Pass                                                     |
| 5   | Pattern editor previews through the frontend                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                | 02 @ 0:14–0:21                                                                | Pass                                                     |
| 6   | An edit auto-saves and the frontend preview updates                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         | 02 @ 0:21–0:30                                                                | Pass                                                     |
| 7   | Library thumbnail shows the saved pattern, not the auto-save                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                | 02 @ 0:37–0:42                                                                | Pass                                                     |
| 8   | After publishing the pattern, the thumbnail shows the published edit                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        | 02 @ 0:42–0:57                                                                | Pass                                                     |
| 9   | Insert right after publishing copies the published version                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                  | 02 @ 0:57–1:07 (`37b3643b`)                                                   | **Fails: anomaly A1** (stale Library cache until reload) |
| 9a  | **A1 patch (recorded before the commit):** Insert right after publishing copies the published edit, with no reload. The pattern publish POST is followed by a listing GET (+0.118 s); the page publish triggers none                                                                                                                                                                                                                                                                                                                                        | 02-after-fix @ 0:57–1:08; `02-after-fix-network.txt`                          | Pass                                                     |
| 9b  | **A1 patch, delayed refetch (6 s, harness):** no listed item while the refetch is in flight; afterwards the thumbnail and Insert use the published edit                                                                                                                                                                                                                                                                                                                                                                                                     | 02s-a @ 0:40–1:07; `02s-a-events.txt`                                         | Pass                                                     |
| 9c  | **A1 patch, failed refetch (harness abort):** error card instead of the stale list; "Try again" keeps the error (pre-existing: no refetch on remount, no `onReset`); a reload recovers and Insert copies the published edit                                                                                                                                                                                                                                                                                                                                 | 02s-b @ 0:40–1:16; `02s-b-events.txt`                                         | Pass (safe); recovery needs a reload                     |
| 10  | After a reload, Insert copies the published version; the page publishes and renders publicly (no draft banner)                                                                                                                                                                                                                                                                                                                                                                                                                                              | 02 @ 1:14–1:45                                                                | Pass                                                     |
| 11  | Fix 1: the stored pattern (3 tags, old version) renders 2 tags (`maxItems: 2`) in the thumbnail, the insert and the pattern editor                                                                                                                                                                                                                                                                                                                                                                                                                          | 03a @ 0:09–0:36                                                               | Pass                                                     |
| 12  | Previews do not change the stored pattern (still 3 tags at the old version). In 03b/03d the 2-tag auto-save comes from Canvas's own upgrade when the 03a editor loaded; 03e removes that confound                                                                                                                                                                                                                                                                                                                                                           | 03b @ 0:04–0:10; 03d @ 0:04–0:10; **03e** @ 0:00–0:41                         | Pass                                                     |
| 13  | Fix 2: with a French config override present, the default-language editor entry path and thumbnail route render                                                                                                                                                                                                                                                                                                                                                                                                                                             | 03c @ 0:00–0:10                                                               | Pass                                                     |
| 13a | Isolated previews with distinct saved (Alpha/Beta/Gamma) and auto-saved (Delta/Epsilon/Zeta) values, both on the old version, and the override present: the editor path renders the upgraded auto-save (Delta, Epsilon) and the thumbnail the upgraded saved pattern (Alpha, Beta). Full SHA-256 of config, auto-save record and override are identical before and after (`03e-hashes-before.txt` / `03e-hashes-after.txt`)                                                                                                                                 | 03e @ 0:10–0:41                                                               | Pass                                                     |
| 14  | A French pattern preview is not supported. This is pre-existing: patterns are not translatable in this Canvas model, and there is no translated-pattern support                                                                                                                                                                                                                                                                                                                                                                                             | 03c @ 0:10–0:16                                                               | Documented limitation                                    |
| 15  | The override and stored config are unchanged by the previews; the fixture override was removed                                                                                                                                                                                                                                                                                                                                                                                                                                                              | 03d @ 0:04–0:23                                                               | Pass                                                     |
| 16  | Ordinary page: Components hover thumbnail, insert, edit, in-session undo and redo, publish, public render. Undo persistence across a reload is not covered; see A2                                                                                                                                                                                                                                                                                                                                                                                          | 04a @ 0:00–0:51                                                               | Pass                                                     |
| 17  | Non-headless editor: Components shows Drupal components only; Patterns lists all enabled patterns                                                                                                                                                                                                                                                                                                                                                                                                                                                           | 04b @ 0:04–0:14                                                               | Pass                                                     |
| 18  | Disabled pattern denied (403); missing pattern not found (404)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              | 05a @ 0:06–0:17; 05c @ 0:04–0:07                                              | Pass                                                     |
| 19  | Preview-only user is denied the pattern editor, a pattern via a `/` draft session, and the thumbnail route (Drupal 403 as the token subject)                                                                                                                                                                                                                                                                                                                                                                                                                | 05b @ 0:00–0:20; 05c @ 0:07–0:12                                              | Pass                                                     |
| 20  | Session renewal keeps pattern identity (renewal POST with `renewal=1` and `entity_type=pattern` returns 200)                                                                                                                                                                                                                                                                                                                                                                                                                                                | 06b @ 0:59–1:03; 06d @ 0:59–1:03 with `06d-request-and-rule-log.md` (+58.8 s) | Pass                                                     |
| 21  | Failed renewal shows a warning; on expiry the preview restarts and recovers the same pattern (fresh activation mint with `entity_type=pattern`). In 06d the blocking rule (`**/canvas-headless/assertion?*renewal=1*` → abort) is set at +63.4 s. The next renewal POST (+118.9 s) gets no response and the warning appears at +119.4 s. The recovery mint without the renewal flag returns 200 at +173.9 s. The request log alone does not prove the abort; the rule log does. `06b-network-evidence.txt` is an untimestamped excerpt of the 06b take only | 06b @ 1:59–3:01; 06d @ 1:59–3:00                                              | Pass                                                     |
| 22  | Demo token lifetime set and restored to 900 s                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               | 06a; 06c                                                                      | Pass                                                     |

## Anomalies and observations (not claims of complete bug coverage)

- **A1: stale Library pattern list after publishing.** Fixed in `ea5d3c3b`, now
  `66b4a8e8` after the rebase (see `../test-report.md`, "A1 fix", and rows
  9a–9c). The notes below describe `37b3643b`.
  - `publishAllPendingChanges` (`ui/src/services/pendingChangesApi.ts`) never
    invalidates the `Patterns` list cache. The MR does not touch that file.
  - In headless mode, the MR's live frontend thumbnail shows the published
    version, while Insert copies the cached older copy until a reload.
  - In non-headless mode both use the stale list, so they agree, but both are
    stale.
  - Assessment: a pre-existing cache gap that the MR makes visible as a
    thumbnail/insert mismatch.
- **A2: undo is not persisted.**
  - Undoing back to the state loaded in the editor leaves the previous auto-save
    in place, so a reload brings back the undone change.
  - Reproduced with both a pattern insert and an ordinary Heading insert.
    Deleting the copy instead of undoing is persisted.
  - Assessment: general undo and auto-save behavior in code the MR does not
    change. **Attribution unconfirmed:** not reproduced on a `1.x` baseline.
- **Patterns and translations.**
  - Patterns are not translatable here: `StagedLanguageConfigOverride` supports
    only ContentTemplates, PageRegions and PageVariants, there is no
    config-translation mapper, and the pattern editor has no language selector.
  - A pattern language override can only come from the API or a config import.
    With one present, the baseline Library API and the pattern editor's layout
    request fail with an exception, and the French headless preview fails.
  - Fix 2 only makes the default-language headless previews safe.
  - During capture, a cached Library response hid the baseline failure, so it is
    not shown on video.
- **Earlier observations, attribution unconfirmed:** multi-root insert into an
  empty region reverses root order (clip 02 shows a single-root pattern); the
  hover thumbnail can linger after Insert.
- **Automation-only notes, not product claims:**
  - Accessibility snapshots and pointer moves sometimes stalled while a hover
    thumbnail loaded; the drivers were adjusted.
  - 03a opens the pattern editor by URL to avoid re-hovering the list item.
  - For the `editor` role, some rail clicks right after page load were ignored,
    with intermittent timing. During the A1 work the Library would not open for
    `editor` at all, on both the patched and the base UI build, so the manual
    non-headless publish-then-insert check was replaced by the Cypress spec.
  - agent-browser commands (snapshot, eval, count) sometimes blocked for about
    30 s right after a frontend iframe reloaded. Takes with such a stall were
    discarded, and the A1 drivers avoid snapshots of the preview iframes while
    polling.

## Coverage limits

- Only the Next.js adapter was tested end to end. Astro, Nuxt, TanStack Start
  and Angular are covered by the CI unit tests and type-checks only, with no
  browser parity claimed.
- Chrome only. The clips show the local sandbox, not Daytona preview URLs.
- The fixtures (patterns, pages, the `qa_tag_list` test component and the French
  override) were created locally for this test.
  `headless-templates/nextjs/components/qa_tag_list/` is an untracked local
  fixture.
- The A1 patch clips ran on the UI rebuilt from `37b3643b` plus
  `../fix/a1-fix.diff`. Its checks are listed in `../test-report.md`, "A1 fix":
  focused fail-before/pass-after logs, the full UI vitest suite, type, lint,
  format and spelling checks, and the non-headless Cypress `pattern.cy.js`.
  PHPUnit and PHPStan were not rerun, because the patch touches only UI files.
- For the original clips, the automated suites were not rerun, because the code
  is unchanged since `37b3643b`. Recorded evidence:
  - Full `canvas_headless` PHPUnit on the final code: 280 tests / 8746
    assertions OK, finished 12:51:12Z on a working tree identical to `37b3643b`
    (committed 12:51:23Z). An earlier run, before the test typing corrections,
    also passed 280. Logs and details: `../fix/phpunit-provenance.md`.
  - MR pipeline 1071180 at `37b3643b` (merge result `6348c9b5`) ended
    **success** after targeted retries of infrastructure failures and the known
    `multivalue-form-design-link.cy.js` flake (see `../ci/`).
  - Full PHPStan still reports the 4 pre-existing errors outside the MR's files.
