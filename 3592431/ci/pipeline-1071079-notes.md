# Pipeline 1071079 (target project 19391), head `25f19643`, ref `refs/merge-requests/2113/head`

Status as of 2026-11-27 ~12:20 UTC (investigation paused; read-only; no retries
made by me).

- The job checked out `25f19643` as a head-ref pipeline, not a merge result. The
  MR has target conflicts, so the branch lacks `1003ffa8` (#3592158 follow-up).
- `cypress E2E 4/4` job 14048344: failed. `primary-panel.cy.js` "Primary panel
  -- previews components on hover", `expected inline-block to equal block` for
  `sdc.canvas_test_sdc.grid-container`, all 4 in-job attempts.
  - Mechanism at this SHA: `ComponentPreview` `iframeOnLoadHandler` looks up
    `iframe[data-preview-component-id]` document-wide. While the previously
    hovered preview's tooltip animates closed, it can apply the container-query
    wrapper to the wrong iframe. `1003ffa8` fixes exactly this by using
    `event.currentTarget`.
  - The same job passed on `8580d350` (pipeline 1067943, job 13992130). The
    difference is the race.
  - The same signature (`primary-panel.cy.js`, `inline-block` vs `block`, ×4)
    appeared in pipelines for MRs 2116 (3 attempts), 2127, 2122, 2105, 2121 (2
    attempts) and 2116 again, all on 2026-11-26 before `1003ffa8` landed (19:40
    UTC). MR 2121 (pipeline 1069012) recovered on its third attempt.
  - Of the later failed 4/4 runs in the inspected window, none carries this
    signature: 1070752 failed in `navigation.cy.js` and 1071008 in no named
    spec. This holds only within the 60 pipelines inspected.
  - The pushed commit touches only `CanvasContentEntityRenderer` and a PHP
    kernel test. It cannot affect this UI hover code.
  - Recommendation: do not retry the superseded head. The reviewed rebase
    includes `1003ffa8`, so validate on the rebased push's pipeline. If an
    interim signal is wanted, a retry of 4/4 on this head is retry-recoverable
    with low odds (MR 2121 needed 3 attempts; MR 2116 failed 3/3).
- `cypress E2E 3/4` job 14048343: failed (`autocomplete-props.cy.js`,
  link-suggestion label empty). GitLab created replacement job 14048872, still
  running at pause time. Attempts: 1 failed + 1 running. Cross-MR signature
  search for this one was not done (paused).
- Data: the per-pipeline 4/4 job list for the 60 pipelines inspected was saved
  locally in the scratchpad, not here.
