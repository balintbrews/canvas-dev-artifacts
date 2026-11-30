<?php
// Read-only: canonical SHA-256 of a pattern's stored config, its raw auto-save record and its French override.
$id = getenv('PATTERN_ID');
$canon = function ($v) use (&$canon) { if (is_array($v)) { if (!array_is_list($v)) { ksort($v); } return array_map($canon, $v); } return $v; };
$h = fn($v) => $v === NULL || $v === [] ? 'absent' : hash('sha256', json_encode($canon($v), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$tags = fn($tree) => implode(',', array_map(fn($i) => implode('/', $i['inputs']['tags'] ?? []) . '@' . substr($i['component_version'], 0, 8), array_values($tree ?? [])));
$config = \Drupal::service('config.storage')->read("canvas.pattern.$id") ?: NULL;
$records = array_filter(\Drupal::keyValue('canvas.auto_save')->getAll(), fn($k) => str_contains($k, $id), ARRAY_FILTER_USE_KEY);
$auto = $records ? reset($records) : NULL;
$override = \Drupal::service('config.storage')->createCollection('language.fr')->read("canvas.pattern.$id") ?: NULL;
printf("stored config    sha256:%s  %s\n", $h($config), $tags($config['component_tree'] ?? []));
printf("auto-save record sha256:%s  %s\n", $h($auto), $auto ? $tags($auto['data']['component_tree'] ?? []) : '-');
printf("fr override      sha256:%s  %s\n", $h($override), $override ? implode('/', reset($override['component_tree'])['inputs']['tags'] ?? []) : '-');
