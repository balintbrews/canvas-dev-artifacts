<?php
// Read-only: prints a pattern's stored tree, its component's active version, auto-save and French override.
use Drupal\canvas\AutoSave\AutoSaveManager;
use Drupal\canvas\Entity\Component;
use Drupal\canvas\Entity\Pattern;
$id = getenv('PATTERN_ID');
$p = Pattern::load($id);
$fmt = fn(array $tree) => implode('; ', array_map(fn($i) => implode(', ', $i['inputs']['tags'] ?? []) . '  @ ' . substr($i['component_version'], 0, 8), $tree));
print "Stored pattern '$id':   tags " . $fmt(array_values($p->get('component_tree'))) . "\n";
$c = Component::load('js.qa_tag_list');
print "Component js.qa_tag_list: active version " . substr($c->getActiveVersion(), 0, 8) . ", tags cardinality " . $c->getSettings()['prop_field_definitions']['tags']['cardinality'] . " (maxItems)\n";
$a = \Drupal::service(AutoSaveManager::class)->getAutoSaveEntity($p);
print "Pattern auto-save:      " . ($a->isEmpty() ? 'none' : 'tags ' . $fmt(array_values($a->entity->get('component_tree')))) . "\n";
$o = \Drupal::languageManager()->getLanguageConfigOverride('fr', $p->getConfigDependencyName())->get();
print "French config override: " . ($o ? json_encode($o, JSON_UNESCAPED_SLASHES) : 'none') . "\n";
