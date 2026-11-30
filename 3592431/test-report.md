# MR !2113 hands-on test report (#3592431, "Enable patterns in Canvas Headless")

> **Current status (2026-11-30):**
>
> - MR !2113 head is `66b4a8e83139662446377a63f9dc4ebec2cb29b4`: eight commits
>   (the five original ones, the P2 fix, the translation-override follow-up and
>   the A1 fix), rebased without conflicts onto `1.x` `a5476fb8`. Every patch is
>   identical to the series before the rebase
>   (`rebase/range-diff-ea5d3c3b-vs-66b4a8e8.txt`).
> - Merge-result pipeline 1076353 **succeeded**: all required jobs and all six
>   Playwright shards passed, with no retries. The five optional
>   `phpunit (11.5 sqlite)` failures match the `1.x` baseline exactly
>   (`ci/pipeline-1076353-notes.md`).
> - The hands-on evidence below comes from the earlier trees named in each
>   section. The A1 clips ran on `37b3643b` plus the same A1 patch, applied
>   uncommitted. Nothing was re-recorded on `66b4a8e8`, whose rebase changed the
>   base but no patch content.

- Tested SHA: `8580d350a95c250243f1d5ce7856fb7b52d740be` (MR head, re-verified
  at the end; no divergence).
- Source: `issue/canvas-3592431` branch `3592431-enable-patterns-in-canvas`;
  base `1ed8ea74`.
- Target `1.x` is 5 commits ahead (`1003ffa8`); GitLab reports conflicts. The MR
  head was tested as-is, without merging or resolving the target.
- Date: 2026-11-27. Environment: local Hazelnut sandbox. Drupal ran at
  `http://127.0.0.1:8080` (Humanify recipe) and the Next.js template at
  `http://localhost:3000`. Both were used directly from the in-sandbox browser,
  so no Daytona preview-proxy workaround was needed.

## Frontend under test

The frontend was `headless-templates/nextjs`, installed from its lockfile. On
top of that, `npm install --no-save` added tarballs packed from the MR checkout:
`@drupal-canvas/headless`, `headless-next`, `headless-react`, `drupal-canvas`,
`json-render` and `json-render-react`. Each installed `dist/` matches its MR
tarball byte for byte. The MR keeps the published version numbers, so the
published 0.13.1 packages would have left out the MR code. The template's own
`component-preview` route re-exports `ComponentPreviewPage`, so the MR adapter
code ran without template source edits. 18 frontend components synced.

## Test matrix

| Area                                                                                                                                                                                                                                                           | Result                                                                                              | Evidence                                                 |
| -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- | -------------------------------------------------------- |
| Library Patterns tab in headless mode                                                                                                                                                                                                                          | PASS                                                                                                | `evidence/03`, video 01                                  |
| Only patterns built from active-frontend components are listed (an SDC root pattern and a nested-SDC pattern are hidden)                                                                                                                                       | PASS                                                                                                | `evidence/03` lists only "Feature set (frontend only)"   |
| Non-headless editor (no `access canvas headless preview`) still lists all enabled patterns                                                                                                                                                                     | PASS                                                                                                | `evidence/10`                                            |
| Multi-root pattern thumbnail rendered by the frontend (`/api/canvas/component-preview?patternId=…`, 200), cropped to both roots                                                                                                                                | PASS                                                                                                | `evidence/03`, iframe src and Next log                   |
| Thumbnail uses the saved pattern, not the auto-save                                                                                                                                                                                                            | PASS                                                                                                | `evidence/06`, video 01                                  |
| Pattern editor previews through the frontend; signed path `/?_canvas_pattern=frontend_feature_set`                                                                                                                                                             | PASS                                                                                                | `evidence/04`, decoded assertion claim                   |
| Overlay selection and edit → auto-save → frontend preview update; saved config unchanged                                                                                                                                                                       | PASS                                                                                                | `evidence/05`, DB check, video 01                        |
| Component hover thumbnails inside the pattern editor                                                                                                                                                                                                           | PASS                                                                                                | `evidence/11`                                            |
| Session renewal in the pattern editor keeps pattern identity (`entity_type=pattern&entity=…&renewal=1` → 200, `/api/draft/renew` 200, still renders the pattern)                                                                                               | PASS                                                                                                | network log                                              |
| Insert into a page copies the saved pattern; publish; public frontend page renders it                                                                                                                                                                          | PASS                                                                                                | `evidence/07`, video 01, curl                            |
| Headless Components tab regression (18 frontend components, frontend thumbnails)                                                                                                                                                                               | PASS                                                                                                | `evidence/09`                                            |
| Missing pattern → Drupal 404; disabled pattern → Drupal 403 "The pattern may not be viewed."; frontend shows not-found                                                                                                                                         | PASS                                                                                                | watchdog                                                 |
| Unauthorized subject: a `previewer` with only `access canvas headless preview` cannot mint for the pattern (403). Minting for `path=/` and then adding `?_canvas_pattern=…` or `?patternId=…` on the frontend is denied by Drupal (403 as the token's subject) | PASS                                                                                                | `evidence/08`, watchdog                                  |
| `_canvas_pattern` / `patternId` with no draft session is inert (anonymous page renders normally; thumbnail empty)                                                                                                                                              | PASS                                                                                                | curl                                                     |
| **Reviewer P2:** stored pattern instances are not upgraded for headless thumbnails                                                                                                                                                                             | **CONFIRMED (FAIL)** at `8580d350`; **fixed** (first locally, then pushed as `25f19643`; see below) | `evidence/12–14`, video 02; fix: `evidence/15`, video 03 |

### P2 details (confirmed at runtime)

1. I saved pattern `qa_three_tags` with tags `[Alpha, Beta, Gamma]`. It uses
   `js.qa_tag_list`, a temporary local test component (`maxItems: 3`).
2. I then tightened the component to `maxItems: 2` and re-synced. Canvas created
   version `8a4e7083…`, kept `7186d284…`, and set cardinality to 2. The update
   counts as compatible: `updateComponentInstances()` returns TRUE and truncates
   the instance to `[Alpha, Beta]`.
3. `GET /canvas/api/v0/config/pattern`, the Library data that Insert copies,
   serves `js.qa_tag_list@8a4e7083…` with `[Alpha, Beta]`.
4. The headless thumbnail (`excludeAutoSave`) still renders **Alpha, Beta,
   Gamma**. Its accessibility tree confirms all three tags.
5. Insert puts **Alpha, Beta** into the page at the new version, as the page
   auto-save confirms.

So the thumbnail no longer matches what Insert copies once a compatible schema
update changes the inputs. The cause is
`CanvasContentEntityRenderer::buildPatternPreview()`, which renders the stored
tree. `ApiConfigControllers::normalize()` upgrades the tree first. I did not
attempt a fix.

## P2 fix (written locally; later pushed, see the next section)

Patch: `fix/p2-fix.diff`. The working tree is on top of `8580d350`; the MR
source tip was re-checked read-only and is unchanged.

- `CanvasContentEntityRenderer::buildPatternPreview()` now renders an in-memory
  clone of the selected pattern (saved or auto-save). Before rendering, the
  exact tree being rendered (default or translated) goes through
  `ComponentSourceManager::updateComponentInstances()`. This is the same call
  `ApiConfigControllers::normalize()` makes for the Library/Insert, and
  `ApiLayoutController::buildRegion()` makes for the editor.
- Nothing is saved. The patch never calls `set()`/`setComponentTree()` on the
  entity, so the stored pattern and its auto-save are untouched. Unlike
  `buildRegion()`, it creates no auto-save.
- When an update is not allowed (`canUpdate()` FALSE), the stored instance
  renders unchanged, which is also what Insert copies. Access checks run before
  rendering and are unchanged.
- `ComponentSourceManager` is autowired into the renderer, so
  `canvas_headless.services.yml` needs no change.

New regression test:
`CanvasContentControllerTest::testPatternPreviewRendersUpgradedComponentInstances`.

- Setup: saved `[Alpha, Beta, Gamma]`, auto-save `[Delta, Epsilon, Zeta]`, then
  `maxItems` 3 → 2.
- It asserts that Insert's upgrade gives `[Alpha, Beta]`.
- It asserts the thumbnail (`excludeAutoSave`) renders `[Alpha, Beta]` and the
  editor (auto-save) renders `[Delta, Epsilon]`.
- It asserts the component cache tag is present, and that the stored pattern and
  its auto-save tree are identical afterwards.
- With only the renderer change reverted it fails (`Gamma` rendered,
  `fix/regression-before-fix.txt`). With the change it passes (59 assertions,
  `fix/regression-after-fix.txt`).

Browser check after `drush cr`, using the old fixture `qa_three_tags` (still
stored at `7186d284…` with 3 tags):

- The thumbnail renders Alpha, Beta, and Insert copies Alpha, Beta
  (`evidence/15`, video 03).
- The stored config is byte-identical before and after, and no pattern auto-save
  was created.
- `/?_canvas_pattern=qa_three_tags` also renders Alpha, Beta.
- Disabled and missing patterns still return 403/404.
- The video 01 flow passes all its checks again: thumbnail shows the saved
  pattern, the editor shows the auto-save, and Insert copies the saved pattern.

Checks with the patch:

- PHPUnit: `CanvasContentControllerTest` 59/59 OK, `AssertionControllerTest`
  19/19, `CanvasContentApiRequestTest` 43/43 (deprecations only).
- PHPCS and cspell on the changed files: clean.
- Full PHPStan: **still fails with the same 4 pre-existing errors** listed
  below. The new code adds none; 4 issues found in the new test were fixed.
- JS/UI suites were not rerun because the patch touches PHP only.

## Pushed fix commit and its CI

- Pushed as a normal fast-forward: `8580d350..25f19643` on
  `issue/canvas-3592431` branch `3592431-enable-patterns-in-canvas`. MR head is
  now `25f19643e80bc6803e49d6826e76238867d418b0`. No comment was posted.
- Pipeline 1071079: 26 jobs passed. `cypress E2E 4/4` failed
  (`primary-panel.cy.js`, `expected inline-block to equal block` on the Library
  hover preview, all 4 attempts). `cypress E2E 3/4` failed
  (`autocomplete-props.cy.js`, link autocomplete label empty); GitLab is
  retrying it, and I made no retry.
- Both jobs passed on `8580d350` (pipeline 1067943). The pushed commit changes
  only the headless pattern preview renderer and a kernel test. `1.x` also had
  intermittent Cypress failures (pipeline 1070140 at `1003ffa8`). Whether these
  failures relate to the commit is not established.

## Rebase onto `1.x` `b8193c29` (reviewed locally, then pushed; head `37b3643b`)

- Target `1.x`: `b8193c29fdfcf37294da6d2a42e2e5f6d3aa8f8d`. Lease (current
  source tip): `25f19643e80bc6803e49d6826e76238867d418b0`.
- Rebased branch `rebase/mr-2113-onto-1x`: HEAD
  `44c0417013b60c1d9f7dd9ed78980366cef89806`, tree
  `b3e398da61ab9bf8d956cb9fe34d41be25760572`. All 6 commits keep their authors
  and messages: 5 by Alexei Gorobet plus the fix commit
  (`rebase/rebased-commits.txt`).
- `rebase/range-diff-published-vs-rebased.txt`: commits 1, 3, 4 and 6 are
  content-identical.
  - Commit 2 (textual conflict in `ComponentList.tsx`): I kept the MR's move of
    the lookup into `useActiveFrontendComponentIds`, and adapted the hook to the
    target's new `FrontendsResponse` shape
    (`configuredFrontends?.frontends.find`, introduced by `0a9c9d3d`).
  - Commit 5 (semantic conflict, no textual conflict): the new
    `PatternList.test.tsx` mocked the old array response, which failed with
    `Cannot read properties of undefined (reading 'find')`. I updated the mock
    to `{ frontends: [...] }` and folded it into that commit.
  - Net change against the published head, excluding target commits:
    `rebase/conflict-resolution-vs-published.diff`.
- The SDK packages are byte-identical between `25f19643` and the rebase, so the
  frontend overlay still matches.

### Post-rebase checks (at `44c04170`)

- PHPUnit: the whole `modules/canvas_headless/tests` suite passes, 279 tests
  (deprecations only).
- Vitest and type-checks:
  - Packages: `headless` 349, `headless-host` 25, `headless-next` 25,
    `headless-astro` 10, `headless-nuxt` 10, `headless-tanstack-start` 15,
    `headless-angular` 3 and `cli` 757 (18 skipped).
  - UI: 1032/1032. One run reported 3 unhandled teardown errors, from
    `FrontendSelect.test.tsx` and `ColorFormPopover.test.tsx`. Two full reruns
    were clean. Intermittent; relation to the MR not established.
- PHPCS, Prettier, ESLint and cspell on the changed files: clean.
- Full PHPStan: **still fails** with the same 4 errors outside MR files.

### Post-rebase hands-on testing (runtime rebuilt from the rebased tree: `updb`, UI build, `cr`)

| Scenario                                                                                                                                                                                                                                    | Result               |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------- |
| Real UI "Create pattern" from a selected Card Container → listed → frontend thumbnail → edit → auto-save preview → publish → thumbnail shows the newly saved version → insert into a page → publish → public frontend render                | PASS (`evidence/16`) |
| Active-frontend filtering: SDC root, nested SDC and disabled patterns hidden; non-headless editor lists all enabled patterns                                                                                                                | PASS                 |
| Schema-upgrade fix (P2): `qa_three_tags` thumbnail shows Alpha, Beta                                                                                                                                                                        | PASS                 |
| Ordinary page: insert a component from the Components tab, edit, preview, publish, public render                                                                                                                                            | PASS                 |
| Previewer subject: pattern mint 403; `path=/` session plus `_canvas_pattern` / `patternId` → Drupal 403                                                                                                                                     | PASS                 |
| Renewal (temporary 120 s token lifetime): `renewal=1` with `entity_type=pattern` → 200, `/api/draft/renew` 200, pattern kept                                                                                                                | PASS                 |
| Expiry recovery (renewal requests aborted in the browser): "Draft session expired — restarting the preview…", then a fresh activation mint with `entity_type=pattern&entity=…` → 200, preview reloads the pattern; repeated across 3 cycles | PASS                 |
| Language: `_canvas_language=fr` for patterns without overrides renders the default tree with upgraded instances (editor and thumbnail); unknown language → 404                                                                              | PASS                 |
| French page translation: the selector opens the read-only page preview (`?language=fr`), which renders the pattern-inserted content                                                                                                         | PASS                 |

Language and translation limitations:

- Patterns are not translatable in this Canvas model.
  `StagedLanguageConfigOverride` is limited to ContentTemplates, PageRegions and
  PageVariants, there is no config-translation mapper or route for patterns, and
  the pattern editor has no language selector (also on `1.x`). The UI passes no
  language to the pattern editor, Library thumbnails or the editor preview, so
  the language path is reachable only through the SDK (`_canvas_language`).
- With a `LanguageConfigOverride` on a pattern (created through the API for this
  test, then deleted), several paths already return 500 `OutOfRangeException`:
  - Baseline: the Library API `/canvas/api/v0/config/pattern` (all patterns) and
    the pattern editor's layout request.
  - MR code: the French headless preview.
  - My fix: the default-language headless preview as well. Without the fix it
    rendered; I confirmed this by temporarily reverting only the renderer
    change. The cause is that `updateComponentInstances()` also touches the
    host's translations.
  - Not reachable through the Canvas UI. The reviewer may decide whether to
    guard it.
- Selecting French in the editor opens a read-only preview. The Library and
  insert are not available there; this behavior predates the MR.

### Translation-override fix (reviewed locally on `44c04170`, then committed and pushed as `37b3643b`; diff `fix/translation-override-fix.diff`)

- Reviewer-accepted P2: with a pattern language override present, my first fix
  made default-language headless previews fail with 500.
- Fix: `buildPatternPreview()` detaches the freshly built render tree
  (`$tree->setContext(NULL, NULL)`) before `updateComponentInstances()`, and no
  longer clones the pattern.
  - The updater upgrades the rendered instances as a standalone tree, the way
    insertion's upgrade does, but never walks the host's unsupported translation
    staging.
  - Normalization is not skipped and no exceptions are caught.
- Regression: `testPatternPreviewRendersUpgradedComponentInstances` now has a
  data provider with no override and with a French `LanguageConfigOverride`
  present.
  - It covers default-language saved (thumbnail) and auto-saved (editor)
    previews, which render `[Alpha, Beta]` and `[Delta, Epsilon]`.
  - It asserts the stored pattern, its auto-save and the override are unchanged.
  - Results per renderer:
    - Original MR renderer: both cases fail (`Gamma` rendered).
    - Previous local fix: the override case throws `OutOfRangeException`.
    - New fix: both pass (121 assertions).
- Checks:
  - Full `canvas_headless` PHPUnit, two runs, both 280 tests / 8746 assertions
    OK. The first finished 12:36Z, before the test typing corrections. The
    second finished 12:51Z on the final code, whose diff equals commit
    `37b3643b`. Logs and details: `fix/phpunit-provenance.md`.
  - PHPCS, cspell and `git diff --check`: clean.
  - Full PHPStan: back to the same 4 known errors, after fixing 2 new ones in
    the test.
- Runtime, after `drush cr`, with a French override added temporarily to
  `uicreatedcards`:
  - The default-language editor entry (`/?_canvas_pattern=uicreatedcards`) and
    the thumbnail route render (`evidence/18`).
  - The pattern config and the override are byte-identical before and after, and
    no auto-save was created.
  - French pattern preview: still 404/500. This is the pre-existing restriction,
    not addressed.
  - `qa_three_tags` thumbnail and editor entry still render Alpha, Beta.
  - The saved/auto-save editor flow passes all checks again on a fresh page
    (thumbnail saved, editor auto-save, insert copies saved).
  - The override was removed afterwards.
- CI investigation of pipeline 1071079 is paused; the notes are in
  `ci/pipeline-1071079-notes.md`.

Test-data note: setting page 2's langcode from `und` to `en` through the API
orphaned its stored component rows. This was caused by my own setup step, not
the MR. I restored the content through the UI insert.

## A1 fix: refetch the Library pattern listing after publishing a pattern

- **Pushed (2026-11-30):** commit `ea5d3c3b8b9bbb72d4da82e865baa0d30fe38a5c`,
  "fix: refresh the pattern list after publishing a pattern". It is one normal
  commit on `37b3643b`, pushed as a fast-forward (`37b3643b..ea5d3c3b`) to
  `issue/canvas-3592431` branch `3592431-enable-patterns-in-canvas`, and became
  the MR !2113 head before the rebase.
  - Its contents are byte-identical to the reviewed `fix/a1-fix.diff`.
  - Before the commit, the focused tests (13/13) and `tsc`, ESLint, Prettier and
    cspell were rerun and passed.
  - Pipeline 1076345 on `ea5d3c3b` was superseded by the rebase; the same patch,
    rebased onto `1.x` `a5476fb8`, is commit `66b4a8e8`, and its pipeline
    1076353 succeeded (see "Current status").
  - No comment was posted.
- **Provenance of the clips:** the A1 clips (`02-after-fix`, `02s-a`, `02s-b`)
  and the logs below were recorded on 2026-11-27 with the same reviewed patch
  applied, uncommitted, on top of `37b3643b`. They were not re-recorded after
  the commit.

- **Base when tested:** `rebase/mr-2113-onto-1x` at `37b3643b`, then the live MR
  head (MR open, no conflicts, pipeline 1071180 success). Diff:
  `fix/a1-fix.diff`. It changes only UI files (2 source, 2 test).
- **Root cause:** `publishAllPendingChanges` never invalidated the separate
  `patternApi` (`Patterns`/`LIST`) cache. Insert copies `layoutModel` from that
  cached listing, while the MR's headless thumbnail renders the published
  pattern live, so the two disagreed until a reload.
- **Change:**
  1. `ui/src/services/pendingChangesApi.ts`: after `await queryFulfilled`, so
     only after a successful publish, invalidate `Patterns`/`LIST` when any
     published change has `entity_type === 'pattern'`. This mirrors the existing
     `content_template` branch. A failed publish (catch path, including 409
     conflicts and 5xx) does not invalidate. A publish without a pattern does
     not invalidate.
  2. `ui/src/components/list/PatternList.tsx`: `isFetching` now counts as
     loading. While the listing is fetched again, the Library shows the existing
     loading skeleton instead of the previous items, so no thumbnail, Insert or
     drag is offered from the old copy. A failed refetch goes through the
     existing `showBoundary` path (error card) instead of listing the previous
     data.
- **Fail before / pass after** (same final tests, source files swapped):
  - `fix/a1-regression-before-fix.log`: 2 of 13 fail. "fetches the pattern
    listing again after publishing a pattern" received
    `{ listingFetches: 0, name: 'Cards A' }`. "hides listed patterns while the
    listing is fetched again" also fails.
  - `fix/a1-regression-after-fix.log`: 13/13 pass.
  - The new cases are a subscribed listing A, then a pattern publish, then a
    refetch to B; a publish of a non-pattern entity, with no refetch; a failed
    pattern publish (500), with no refetch and A kept; a refetch in flight,
    where the list is hidden; and a refetch error, which reaches the error
    boundary.
- **Other checks:**
  - `fix/a1-static-checks.log`: `tsc --noEmit`, ESLint, Prettier and cspell are
    clean.
  - `fix/a1-ui-full-suite.log`, full UI vitest: patched 97 files / 1037 tests
    pass in 4 runs; base 1032 pass in 5 runs.
  - An intermittent unhandled `document is not defined` timer error attributed
    to `FrontendSelect.test.tsx` appears in 2 of 4 patched and 2 of 5 base runs.
    It is pre-existing and comes from `componentInstanceForm`'s
    `popCanvasLayoutRequest` timer, which the patch does not reach.
  - Patched run 0 predates a test variable rename made for cspell (`refetches`
    to `listingFetches`); runs 1–3 use the final code.
- **Non-headless regression:**
  - `fix/a1-cypress-pattern.log`: `ui/tests/e2e/pattern.cy.js` passes 1/1
    against the patched UI build ("Can create and add pattern": save a pattern,
    which refetches the listing through the new gate, then insert it).
  - The first run failed before any test ran, in the test-site install: "Cannot
    detect the modules directory". The checkout is outside `modules/`. The run
    passed with `DRUPAL_PROJECT_FOLDER=<drupal>/web/modules/contrib/canvas` set
    for the process; this is an environment gap. The leftover test site from the
    failed run (`test14640594`) was torn down.
  - A manual non-headless publish-then-insert check as `editor` could not be
    done. The Library panel would not open for `editor` in this session (mouse,
    locator and keyboard activation), and the same happens with the UI built
    from the base tree, so the patch is not the cause. Not investigated further.
- **Browser evidence:** clips `walkthrough/02-after-fix-*` and
  `walkthrough/02s-{a,b}-*`, each with milestone logs, render plans and request
  logs. In 02-after-fix, the pattern publish POST is followed by a listing GET
  0.118 s later, and the page publish by none.
- **Delayed and failed refetch:**
  - Delayed: the test harness delays the listing GET by 6 s in the page
    (`walkthrough/evidence-scripts/delay-pattern-list.js`). Every 0.25 s sample
    during the delay shows the skeleton with no listed item. Afterwards the
    thumbnail and Insert both show the published edit.
  - Failed: an agent-browser route aborts the listing GET. The Library shows the
    error card ("An unexpected error has occurred while fetching patterns.",
    `FETCH_ERROR`) and no stale items. "Try again" keeps the error card.
  - That last behavior is **pre-existing**: the query still holds data from the
    earlier success, so RTK Query does not refetch when the list remounts, and
    the `Library.tsx` boundary has no `onReset`. Failed refetches after save,
    rename or delete already behaved this way. A reload recovers and Insert then
    copies the published edit.
  - A possible follow-up, not done to keep the fix minimal: an `onReset` on the
    Patterns boundary that invalidates `Patterns`/`LIST`.
- **Tradeoffs:**
  - The skeleton briefly replaces the list on every listing refetch (pattern
    publish, save as pattern, rename, delete); locally this takes about 0.1 s.
  - A drag that starts before the refetch begins could still carry the old
    layout. This was not tested.
  - `PageInfo` also reads the listing, only for the pattern name, and is not
    gated.
  - Publishes from another tab or user are not detected; this is unchanged.
- **Not retested:** clips 01, 03–06 and supplements 03e/06d are evidence of
  `37b3643b` without the A1 patch; they were not re-recorded on the patched
  tree.

## Automated checks (at the tested SHA)

- PHPUnit: `CanvasContentControllerTest` 58/58 OK (includes
  `testPatternPreview`), `AssertionControllerTest` 19/19 OK (includes
  `testMintForPattern`), `CanvasContentApiRequestTest` 43/43 OK. These runs
  report deprecations only.
- Vitest: `headless` 349, `headless-host` 25, `headless-next` 25,
  `headless-astro` 10, `headless-nuxt` 10, `headless-tanstack-start` 15 and
  `headless-angular` 3 all pass. Type-checks pass for all of them.
- UI: 97 files / 1028 tests pass. One full run exited non-zero on an unhandled
  teardown error (`document is not defined` from a 10 ms timer in `baseQuery.ts`
  while `FrontendSelect.test.tsx` ran). The test file then passed 3/3 in
  isolation and the next full run was clean. So an intermittent teardown error
  was observed and a repeat run was clean. Whether it relates to the MR is not
  established.
- PHPCS, Prettier and ESLint on the MR's changed files: clean.
- Full PHPStan: **failed with 4 errors**, so PHPStan validation is not clean.
  The errors are reported in `canvas_ai`, `LanguageConfigOverrideSchemaChecker`
  and `PropShapeRepositoryTest`, which are not files changed by the MR. Their
  cause, and any relation to the MR or this environment, was not investigated.
- Template `tsc --noEmit` against the MR SDK: clean.

## Other observations (attribution unconfirmed)

- Inserting a multi-root pattern into an empty region reverses root order: the
  heading lands after the card container. A plausible mechanism is in code the
  MR does not change: `ListItem.handleInsertClick` targets index 1 of an empty
  region, and `insertNodes` loops over the roots in reverse. No baseline run on
  `1.x` was done, so whether this predates the MR is unconfirmed.
- The hover thumbnail sometimes stays visible after choosing Insert from the
  context menu (video 02). The cause is unknown, and whether it relates to the
  MR is unconfirmed.
- Nested `fetchPage()` calls inherit `pattern`. The MR README documents this as
  the open policy question, so it is not reported as an accidental bug.

## Coverage gaps

- Only the Next.js adapter ran end-to-end. Astro, Nuxt, TanStack Start and
  Angular were covered only by their unit tests and type-checks.
- Not tested: language-specific pattern previews, and patterns built in the UI
  with "Save as pattern". The test patterns were created through the Drupal
  entity API and validated.
- Known Drupal Playwright fixture limitation (#3592007): Playwright tests were
  not run, and no workaround was attempted.

## Local environment changes (sandbox only)

- `~/workspace/canvas`: started on local branch `review/mr-2113` at the original
  MR head. All later Canvas changes were pushed to the MR (`25f19643`,
  `37b3643b`, `ea5d3c3b`, now rebased to `66b4a8e8`).
- `~/workspace/canvas`: the A1 diff was committed and pushed as `ea5d3c3b` (see
  "A1 fix"). `ui/dist` was built from the same patch.
- `~/workspace/drupal` (provisioned copy): `drupal/custom_elements` went from
  `^3.4`/3.4.1 to `^3.5`/3.5.0 in `composer.json`/`composer.lock`. Without it,
  `site-install` fails with `RenderConverterInterface not found`, because
  `canvas_headless` requires ≥3.5.0. The `canvas-hazelnut` image source still
  pins 3.4.1. Originals are backed up in the session scratchpad.
- `headless-templates/nextjs`: `.env` (gitignored), the `node_modules` overlay,
  and the untracked `components/qa_tag_list/`. The QA component is a temporary
  P2 fixture and should be removed when no longer needed.
- Drupal test data: patterns `frontend_feature_set`, `olivero_teaser_root`,
  `cards_nested_teaser`, `disabled_feature_set` and `qa_three_tags`; pages 1–3;
  users `previewer` and `editor` with roles of the same purpose; the frontend
  `http://localhost:3000`.
- The `phpunit` wrapper prefixes every non-dash argument with
  `modules/contrib/canvas/`, including the value after `--filter`. Use
  `--filter=name`.
