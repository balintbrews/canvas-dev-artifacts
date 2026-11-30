<?php
// Adds or removes a French LanguageConfigOverride on a pattern's config (test fixture only).
$id = getenv('PATTERN_ID'); $op = getenv('OVERRIDE_OP');
$o = \Drupal::languageManager()->getLanguageConfigOverride('fr', "canvas.pattern.$id");
if ($op === 'add') { $o->set('component_tree.88888888-8888-4888-8888-888888888888.inputs.tags', ['Un', 'Deux', 'Trois'])->save(); print "Added French override on canvas.pattern.$id\n"; }
else { $o->delete(); print "Removed French override on canvas.pattern.$id\n"; }
\Drupal::service('cache_tags.invalidator')->invalidateTags(["config:canvas.pattern.$id"]);
