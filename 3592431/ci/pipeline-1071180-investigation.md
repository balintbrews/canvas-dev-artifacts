# Pipeline 1071180 (project 19391): merged result `6348c9b5` = `b8193c29` (1.x) + MR head `37b3643b`

Read-only investigation at 2026-11-27 ~13:05 UTC. I made no retries or edits.
The job list was fetched with `include_retried=true` and all pages.

## Classification of every failed job record (28)

**Setup / infrastructure: 27 records, tests never started.**

- Composer `Failed to download drupal/recommended-project from dist` and
  `Failed to download league/commonmark from dist`: 10× each.
- `curl: (28) Failed to connect to github.com port 443 after ~135 s` (job exit
  28 or 100).
- `prepare environment … pulling image "ghcr.io/drupal-canvas/drupal-testing/canvas:nightly" … DeadlineExceeded`:
  cypress 4/4 first attempt, playwright 1/6, 5/6, 6/6, test (packages).

**Test assertions: 1 record**,
`phpunit (11.5 sqlite): [PHPUnit-Functional, 20, 14]` 14050113 (allow_failure).

- `CanvasContentEntityHttpApiTest`: 7 failures. The CSRF-missing error is
  expected, but the permission error comes first.
- `CanvasConfigEntityHttpApiTest::testComponent`: extra broken SDC
  `sdc.canvas_test_sdc.color-valid`.
- This is identical (same tests and counts) to `1.x` `b8193c29` pipeline 1071039
  job 14047824. On `1.x` all four 11.5 sqlite kernel shards and 11.5 Functional
  also fail. This is a pre-existing Drupal 11.5 (`11.5.0-beta1`)
  incompatibility, not related to the MR.

## Attempts per logical job (initial + retries)

| Job                                              | Attempts                                                  | Outcome                                                  |
| ------------------------------------------------ | --------------------------------------------------------- | -------------------------------------------------------- |
| cypress E2E 3/4 (required)                       | 14050135, 14050222, 14050259 = 3 (2 retries)              | all setup failures                                       |
| cypress E2E 4/4 (required)                       | 14050136 (image pull), 14050257, 14050320 = 3 (2 retries) | all setup failures; **no Cypress test ran on this head** |
| phpunit 11.3 Kernel 4/4 (required)               | 14050064, 14050197, 14050255 = 3 (2 retries)              | setup                                                    |
| phpunit 11.3 Functional (required)               | 14050065, 14050198 = 2 (1 retry)                          | setup                                                    |
| phpunit 11.5 Kernel 2/4 (allow_failure)          | 14050110, 14050218, 14050252, 14050319 = 4 (3 retries)    | setup                                                    |
| phpunit 11.5 Kernel 4/4 (allow_failure)          | 14050112, 14050220, 14050253, 14050318 = 4 (3 retries)    | setup                                                    |
| phpunit 11.5 Kernel 3/4 (allow_failure)          | 14050111 failed (setup), 14050219 running                 |                                                          |
| phpunit 11.4 Kernel 2/4                          | 14050086 failed (setup), 14050216 running                 |                                                          |
| playwright 1/6, 5/6, 6/6                         | 1 setup failure each, retries running                     |                                                          |
| cypress unit, phpunit 11.5 Unit, test (packages) | 1 setup failure each, **recovered on retry**              |                                                          |

## Cross-MR and baseline evidence (bounded)

- Only one other target pipeline ran in the window: MR 1924 pipeline 1071161,
  started 12:43. None of its 6 sampled failed jobs has these setup signatures;
  its jobs reached tests.
- `1.x` pipeline 1071039 (`b8193c29`) had the same class of setup exit 100 on
  11.3 Kernel 4/4 (14047555) and 11.4 Unit (14047575). Both recovered on retry
  (14047823, 14047822).
- Our pipeline's jobs that started 12:53–12:56 passed setup and are executing
  tests. The latest setup failures were at ~13:00, so the outage is intermittent
  and may still be ongoing.

## Relation to the MR

There is no relation for the 27 setup failures: they fail before any Canvas code
runs. The 11.5 Functional assertions match the `1.x` baseline exactly. The MR's
Cypress behavior on this head is **unknown**, not passed: 3/4 and 4/4 never
reached tests, so the old hover signature can be neither confirmed nor excluded.

## Recommendation

1. Let the running jobs finish. That shows whether required test suites pass on
   this head.
2. Then run targeted retries only of the **required** setup-failed jobs: cypress
   3/4, cypress 4/4, 11.3 Kernel 4/4 and 11.3 Functional (each at 1–2 of 10
   retries used). Prefer waiting until github.com/ghcr.io connectivity looks
   restored, for example when the next job's composer step succeeds. Evidence
   that retries recover: the same setup class recovered on `1.x` 1071039 and on
   3 jobs in this pipeline.
3. Do not spend more retries on the 11.5 kernel/functional allow_failure jobs.
   They are red on `1.x` as well, and a successful setup would only show the
   baseline 11.5 failures.
4. If github.com connections keep timing out after a wait, treat it as an
   infrastructure outage blocker and report it rather than retrying in a loop.

## Update ~13:26 UTC: Cypress 2/4 assertion failure and later attempts

### `cypress E2E 2/4` job 14050134 (required; 1 attempt, 0 retries)

- `entity-form-field-types-test.cy.js`, "Entity form field types -- Can interact
  with entity form fields": failed in all 4 in-job attempts at the same
  assertion.
  - Sequence: the `Canvas Integer` input (`#edit-field-cvt-int-0-value`) has
    `'0'`, the test runs `clear()` and types `42`, then expects `'42'` and gets
    **`'042'`**.
- Relation to the MR: none found.
  - MR 2113 changes no entity-form, page-data-form or input-widget code
    (`git diff --name-only b8193c29 37b3643b`).
  - The spec passed 3/3 on `1.x` `b8193c29` (pipeline 1071039, job 14047625,
    11:24), and earlier 2/4 runs at 09:28, 10:59 and 11:03 passed.
  - **Local reproduction on the exact MR head `37b3643b`** (Cypress 15.21.1,
    Electron, local core 11.3.10 vs CI 11.3.22): the spec **passed 3/3**. Local
    run needed two environment adjustments, both described under Environment
    notes below.
- Exact-signature cross-MR evidence:
  - MR 1924 merged-result pipeline 1071161: job 14049767 (12:49) failed with the
    identical `'42'` vs `'042'` assertion ×4.
  - Its **targeted retry 14050434 (13:08) passed**.
  - CI versions are identical between the passing and failing runs: Cypress
    15.21.1, Electron 138, Node 24.22.3, drupal/core 11.3.22, and the same 252
    Composer packages. The image digest of `canvas:nightly` is not visible in
    traces.
- Conclusion: a retry-recoverable CI flake that began around 12:43–12:49 and
  affected two unrelated MRs. **Recommend one targeted retry of
  `cypress E2E 2/4`** (retry 1 of 10). If it fails again with the same
  signature, stop and report it as an infrastructure or test-stability blocker;
  do not change code.

### Other required jobs

- `cypress E2E 4/4`: attempts 14050136, 14050257, 14050320 and 14050468 = 4 (3
  retries).
  - 14050468 reached tests. `multivalue-form-design-link.cy.js` logged its known
    in-spec retried assertion, and the job then died with
    `system failure … Pod was terminated in response to imminent node shutdown`
    before reaching `primary-panel.cy.js`. That is infrastructure, not an
    assertion verdict.
  - **Recommend retry 4 of 10.** The hover signature is still unverified on this
    head.
- `cypress E2E 3/4`: attempts 14050135, 14050222, 14050259 (setup), 14050469
  running = 4.
- `phpunit 11.3 Kernel 4/4`: attempts 14050064, 14050197, 14050255 (setup),
  14050470 running = 4.
- `phpunit 11.3 Functional`: 14050065, 14050198 (setup), **14050471 passed**.
- `cypress E2E 1/4`: passed. All six Playwright shards: passed.

### Environment notes (local Hazelnut sandbox, not CI)

- The image provides Cypress 13.17.0, but Canvas needs 15.21.1. I installed
  15.21.1 into the user-owned `/opt/cypress-cache`. This is an environment gap:
  `canvas-hazelnut` `.hazelnut/image/Dockerfile` should provision it.
- Cypress test-site setup fails with `Cannot detect the modules directory` from
  this checkout. The supported `DRUPAL_PROJECT_FOLDER` variable (read in
  `CiModulePathTrait`) was set to the symlinked module path for that one process
  only. No code was changed.

## Update ~13:50 UTC: `cypress E2E 4/4` retry 4 (job 14050779): real assertion failure

- The run reached all 8 specs. `primary-panel.cy.js` **passed 2/2, including the
  Library hover preview** (the old `inline-block`/`block` signature does not
  recur on this head). Totals: 94 tests, 81 passing, 1 failing, 12 pending.
- Failed spec: `multivalue-form-design-link.cy.js`, test "… Four Multiple Links
  component fields on the layout". Across its 4 in-spec attempts it alternates
  between two assertions on the multivalue list item text
  (`DrupalInputMultivalueForm`, class `itemText`):
  - expected `first-path`, actual `invalid>value` (×2);
  - expected `Canvas With a block in the layout (node/3)`, actual `apple test`
    (×2).
- Relation to the MR: none found. MR 2113 changes no multivalue, link or form
  files. `itemText` is rendered by
  `ui/src/components/form/components/drupal/DrupalInputMultivalueForm.tsx`, not
  by the MR's Library `ListItem`.
- Baseline and cross-MR evidence, from traces already collected in this session
  (`cypress E2E 4/4`):
  - The same `invalid>value` assertion appears on a first attempt **in 15
    jobs**, including the `1.x` `b8193c29` baseline (job 14047625, ✔), and also
    on 2113's own earlier head `25f19643` (14048344, ✔).
  - The spec ended **passing in 12 of the 14 jobs where it completed**, because
    Cypress's in-spec retries recover it.
  - A full spec failure with the **same signature** (`invalid>value` ×2 plus
    `apple test` ×2) occurred only in MR 2126 pipeline 1069433 (job 14020159,
    2026-11-26), which was never retried, so there is no direct retry-recovery
    datapoint for the full-failure case.
  - This is a pre-existing intermittent test on the target, independent of the
    MR.
- Attempts: 5 total (14050136, 14050257, 14050320, 14050468, 14050779), that is
  4 retries. Earlier ones were infrastructure (image pull, downloads, node
  shutdown).
- **Recommendation:** one targeted retry of `cypress E2E 4/4` (retry 5 of 10).
  The evidence:
  - the same assertion is recovered in-spec in about 12/14 jobs and on `1.x`
    itself;
  - it is unrelated code;
  - `primary-panel` (the MR-adjacent hover risk) already passed on this head.

  If retry 5 fails with this same signature, stop retrying. Report it as a
  pre-existing flaky test (`multivalue-form-design-link.cy.js`) blocking a green
  pipeline, and leave the decision to maintainers. No product or test change for
  this MR.
