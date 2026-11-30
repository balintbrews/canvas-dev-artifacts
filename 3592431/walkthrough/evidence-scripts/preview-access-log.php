<?php
// Read-only: lists Drupal log entries for headless pattern preview requests since an epoch.
$since = (int) getenv('SINCE');
$rows = \Drupal::database()->query("SELECT w.timestamp, w.type, w.message, w.variables, u.name FROM {watchdog} w LEFT JOIN {users_field_data} u ON u.uid = w.uid WHERE w.timestamp >= :s AND w.type IN ('access denied', 'page not found') ORDER BY w.wid", [':s' => $since])->fetchAll();
foreach ($rows as $r) {
  $vars = @unserialize($r->variables, ['allowed_classes' => FALSE]) ?: [];
  $text = strip_tags((string) t($r->message, is_array($vars) ? $vars : []));
  if (!preg_match('/pattern%5D=([a-z_]+)/', $text, $m)) { continue; }
  $why = preg_match('/(The pattern may not be viewed|The pattern does not exist)/', $text, $w) ? $w[1] : ($r->type === 'page not found' ? 'not found' : '');
  printf("%s  %-15s %-10s pattern=%-22s %s\n", date('H:i:s', $r->timestamp), $r->type === 'access denied' ? '403 denied' : '404 not found', $r->name ?? 'anonymous', $m[1], $why);
}
