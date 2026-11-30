# Full `canvas_headless` PHPUnit provenance (translation-override follow-up)

| Log                                                  | Finished (UTC)       | Code under test                                                                                                        | Result                                           |
| ---------------------------------------------------- | -------------------- | ---------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------ |
| `phpunit-canvas_headless-pre-typing-corrections.log` | 2026-11-27T12:36:04Z | Working tree with the translation-override fix, **before** the PHPStan-driven test typing corrections                  | 280 tests, 8746 assertions, OK (26 deprecations) |
| `phpunit-canvas_headless-final-37b3643b-content.log` | 2026-11-27T12:51:12Z | Working tree on `44c04170`; `git diff` checked identical to `translation-override-fix.diff` immediately before the run | 280 tests, 8746 assertions, OK (26 deprecations) |

- The final-run working tree was committed unchanged as
  `37b3643b3d9d9c58e11b4dca5b96224dc6088721` (committed 2026-11-27T12:51:23Z).
- `git show 37b3643b` equals `translation-override-fix.diff` (re-verified for
  this note).
- The second log is the evidence for "full suite passes on the final pushed
  code".
- Command: the environment's `phpunit modules/canvas_headless/tests` wrapper
  (Drupal core `phpunit.xml.dist`, sqlite/mysql per preset `SIMPLETEST_DB`).
