# Pipeline 1076353 (MR head `66b4a8e8`)

- **Pipeline:** https://git.drupalcode.org/project/canvas/-/pipelines/1076353.
  It ran on the merge result `2bf80929`, which is `1.x` `a5476fb8` merged with
  MR head `66b4a8e83139662446377a63f9dc4ebec2cb29b4`, and finished
  2026-11-30T21:45:42Z with status **success**.
- **Jobs:**
  - All 23 required jobs passed. 12 allowed-to-fail jobs ran: 7 passed (the six
    Playwright shards among them) and 5 failed (below). No job was retried.
  - The 56 manual jobs did not run.
- **Optional failures:** 5 allowed-to-fail jobs failed, all
  `phpunit (11.5 sqlite)`: Kernel 1/4 to 4/4 (14139772–14139775) and Functional
  (14139776).
- **Baseline comparison:** the `1.x` push pipeline 1075977 at the same target
  (`a5476fb895cacfa12960c67577e5cec888663e8f`, overall success) fails the same
  five jobs (14131795–14131799). Its 11.5 sqlite Unit job passes, as the MR's
  does.
  - For each job pair, the failing classes, failing test cases and assertion or
    exception messages were extracted from the logs, with timestamps and
    durations removed. The extracts are **identical**.
  - Failing classes, all outside `canvas_headless`:
    - Kernel 1/4: `JavaScriptComponentValidationTest`,
      `ComponentInputsDependenciesTest` (`SchemaIncompleteException` for
      `field.field.node.alpha.body` settings), `MediaLibrariesBuildTest`.
    - Kernel 2/4: `StagedConfigUpdateTest`,
      `ApiUiContentEntityReferenceControllersTest`.
    - Kernel 3/4: `ClientDataToEntityConverterTest`,
      `JavascriptComponentStorageTest`, `FieldInstanceSupportTest`,
      `JsComponentTest`, and `canvas_ai` `CreateComponentTest` and
      `EditComponentJsTest`.
    - Kernel 4/4: `AddPageControllerTest`, `HostEntityPropSourceMatcherTest`,
      `SingleDirectoryComponentTest`.
    - Functional: `CanvasConfigEntityHttpApiTest`,
      `CanvasContentEntityHttpApiTest`.
  - Conclusion: these optional failures match the `1.x` baseline exactly; the MR
    did not introduce them.
- The logs were only read; no job was retried.
