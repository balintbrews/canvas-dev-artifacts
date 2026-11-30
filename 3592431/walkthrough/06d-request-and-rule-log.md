# 06d supplement: renewal-block rule and timestamp-correlated requests

All times are offsets from the start of the 06d recording (`recording started`,
17:03:22.276Z), so they line up with the raw clip timeline (the rendered clip
trims 0.2 s from the start). Assertion values in URLs are redacted. Response
bodies (which contain assertions) were never captured.

Demo token lifetime was set to 120 s off camera at 17:03:14.605Z and restored to
900 s at 17:06:23.045Z. The commands are the same as in clips 06a and 06c.

## Driver event log (blocking rule)

| Offset     | Event                                                                                                                                        |
| ---------- | -------------------------------------------------------------------------------------------------------------------------------------------- |
| +0.000 s   | recording started                                                                                                                            |
| +0.014 s   | status: Draft session active — renews automatically around 5:05:20 PM                                                                        |
| +59.402 s  | status: Draft session active — renews automatically around 5:06:21 PM                                                                        |
| +63.425 s  | route rule set: agent-browser network route "**/canvas-headless/assertion?_renewal=1_" --abort (aborts only renewal-lane assertion requests) |
| +63.430 s  | route rule active                                                                                                                            |
| +119.374 s | status: The draft session could not be renewed. Are you still logged into Drupal?                                                            |
| +174.195 s | status:                                                                                                                                      |
| +174.278 s | status: Draft session active — renews automatically around 5:08:16 PM                                                                        |
| +180.284 s | route rule removed (network unroute)                                                                                                         |
| +180.381 s | recording stopped                                                                                                                            |

## Milestones (driver monotonic clock)

| Offset    | Milestone       |
| --------- | --------------- |
| +0.00 s   | START           |
| +0.01 s   | ACTIVE          |
| +59.40 s  | RENEWED         |
| +63.44 s  | RENEWAL_BLOCKED |
| +174.19 s | EXPIRED         |
| +174.27 s | RECOVERED       |
| +180.29 s | END             |

## Browser request log (agent-browser `network requests --json`, filtered)

| Offset     | Method | Status | Type     | URL                                                                                                                                                           |
| ---------- | ------ | ------ | -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| -1.475 s   | POST   | 200    | Fetch    | `http://127.0.0.1:8080/canvas-headless/assertion?entity_type=pattern&entity=frontend_feature_set`                                                             |
| -1.029 s   | GET    | (none) | Document | `http://localhost:3000/api/draft?assertion=<redacted>`                                                                                                        |
| -1.029 s   | GET    | 200    | Document | `http://localhost:3000/?_canvas_pattern=frontend_feature_set`                                                                                                 |
| +58.795 s  | POST   | 200    | Fetch    | `http://127.0.0.1:8080/canvas-headless/assertion?path=%2F%3F_canvas_pattern%3Dfrontend_feature_set&entity_type=pattern&entity=frontend_feature_set&renewal=1` |
| +58.795 s  | POST   | 200    | Fetch    | `http://localhost:3000/api/draft/renew`                                                                                                                       |
| +58.895 s  | GET    | 200    | Fetch    | `http://localhost:3000/?_canvas_pattern=frontend_feature_set&_rsc=4q59KpXATIw2om8n`                                                                           |
| +118.895 s | POST   | (none) | Fetch    | `http://127.0.0.1:8080/canvas-headless/assertion?path=%2F%3F_canvas_pattern%3Dfrontend_feature_set&entity_type=pattern&entity=frontend_feature_set&renewal=1` |
| +173.895 s | POST   | 200    | Fetch    | `http://127.0.0.1:8080/canvas-headless/assertion?path=%2F%3F_canvas_pattern%3Dfrontend_feature_set&entity_type=pattern&entity=frontend_feature_set`           |
| +173.895 s | GET    | (none) | Document | `http://localhost:3000/api/draft?assertion=<redacted>`                                                                                                        |
| +173.995 s | GET    | 200    | Document | `http://localhost:3000/?_canvas_pattern=frontend_feature_set`                                                                                                 |

## Reading

- **Before the block:** the renewal POST (`...&renewal=1`) gets 200 and
  `/api/draft/renew` gets 200. The editor shows a new renewal time, and the
  pattern stays in the preview.
- **The block:** the rule is set at about +63.4 s and matches only renewal-lane
  assertion requests (`*renewal=1*`).
- **After the block:** the next renewal POST is logged at about +118.9 s with
  **no status**, and the UI shows "The draft session could not be renewed" about
  0.5 s later.
  - The request log by itself shows only that no response was recorded. The
    abort is established by the active rule (driver log), the missing response
    and the UI warning together.
  - agent-browser's request log has no explicit "aborted" field. Its timestamps
    appear to be coarse, around 100 ms.
- **Recovery:** at about +173.9 s, a recovery activation mint **without** the
  renewal flag (so not matched by the rule) returns 200. The frontend then
  reloads `/?_canvas_pattern=frontend_feature_set` (200), and the editor is
  active again with a new renewal time.
- **`/api/draft?assertion=` entries:** these are document redirects.
  agent-browser records no status for them.

- **Blank status at +174.195 s:** the "Draft session expired — restarting the
  preview…" text had already been replaced by the time the log line read the
  page; it lasts under 0.5 s. The EXPIRED milestone is when the driver first saw
  it, and the rendered 06d frames show it.
