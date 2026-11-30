<?php
// Shows, or sets, the canvas_headless OAuth consumer's access token lifetime (seconds). Sandbox demo only.
$c = current(\Drupal::entityTypeManager()->getStorage('consumer')->loadByProperties(['client_id' => 'canvas_headless']));
$new = getenv('NEW_TTL');
if ($new !== FALSE && $new !== '') { $c->set('access_token_expiration', (int) $new)->save(); }
print "canvas_headless preview token lifetime: " . $c->get('access_token_expiration')->value . " s\n";
