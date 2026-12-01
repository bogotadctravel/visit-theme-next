<?php

/**
 * @file
 * Texto alternativo del banner del home en inglés (WCAG 1.1.1 y 3.1.2).
 *
 * Revisión 2026-12 de SANDI: field_imagen_campana (slider del home, nodo 1223)
 * no era traducible, así que en /en el lector de pantalla leía en inglés un
 * alt escrito en español. Este script:
 *   1. Vuelve traducible el campo, sincronizando solo la imagen entre idiomas
 *      (content_translation translation_sync = file): cada idioma tiene su
 *      propio alt/título, y cambiar una imagen en español la cambia en inglés.
 *   2. Pone en la traducción inglesa del nodo 1223 el alt en inglés de cada
 *      imagen cuyo alt en español esté en $alts_en (si la traducción aún tiene
 *      el texto en español). Los alt que no estén en la tabla se reportan.
 *
 * Idempotente. Ejecutar desde el docroot:
 *   drush php:script themes/custom/visit-theme-next/scripts/a11y_hero_alt_en.php
 */

// Solo por drush: la carpeta del tema es accesible por web.
if (PHP_SAPI !== 'cli') {
  exit;
}

use Drupal\field\Entity\FieldConfig;
use Drupal\node\Entity\Node;

const HERO_NID = 1223;
const HERO_FIELD = 'field_imagen_campana';

$alts_en = [
  'Panorámica del Parque Simón Bolívar, con su lago, amplias zonas verdes y el paisaje urbano de Bogotá al fondo.'
    => 'Panoramic view of Simón Bolívar Park, with its lake, wide green areas and the Bogotá cityscape in the background.',
  'Cabinas de TransMiCable sobre Ciudad Bolívar, con sus coloridos barrios extendiéndose por las montañas'
    => 'TransMiCable cable cars over Ciudad Bolívar, with its colorful neighborhoods spreading across the mountains.',
  'Vista aérea de Monserrate y Bogotá, donde el santuario sobresale entre la vegetación y el paisaje urbano.'
    => 'Aerial view of Monserrate and Bogotá, with the sanctuary standing out among the vegetation and the cityscape.',
  'Bogotá iluminada de noche, con modernos edificios y avenidas que destacan entre las luces de la ciudad.'
    => 'Bogotá lit up at night, with modern buildings and avenues standing out among the city lights.',
  'Vista aérea de Bogotá entre edificios y barrios, con las montañas y el cielo nublado como telón de fondo.'
    => 'Aerial view of Bogotá’s buildings and neighborhoods, with the mountains and a cloudy sky as a backdrop.',
];

$node = Node::load(HERO_NID);
if (!$node) {
  echo "No existe el nodo " . HERO_NID . "\n";
  return;
}

// 1. Campo traducible (solo alt/título; la imagen se sincroniza).
$field = FieldConfig::loadByName('node', $node->bundle(), HERO_FIELD);
if (!$field) {
  echo "No existe " . HERO_FIELD . " en " . $node->bundle() . "\n";
  return;
}
$sync = ['file' => 'file', 'alt' => '0', 'title' => '0'];
if (!$field->isTranslatable() || $field->getThirdPartySetting('content_translation', 'translation_sync') != $sync) {
  $field->setTranslatable(TRUE);
  $field->setThirdPartySetting('content_translation', 'translation_sync', $sync);
  $field->save();
  echo "Campo " . HERO_FIELD . ": traducible (alt/título por idioma, imagen sincronizada).\n";
}
else {
  echo "Campo " . HERO_FIELD . ": ya era traducible.\n";
}

// 2. Alt en inglés en la traducción del nodo.
if (!$node->hasTranslation('en')) {
  echo "El nodo " . HERO_NID . " no tiene traducción al inglés.\n";
  return;
}
// Recargar sin caché: el cambio de traducibilidad afecta cómo se cargan los valores.
\Drupal::entityTypeManager()->getStorage('node')->resetCache([HERO_NID]);
$node = Node::load(HERO_NID);
$es = $node->getUntranslated();
$en = $node->getTranslation('en');

$values = [];
$changed = FALSE;
foreach ($es->get(HERO_FIELD) as $delta => $item) {
  $value = $item->getValue();
  $alt_es = trim((string) $item->alt);
  $en_item = $en->get(HERO_FIELD)->get($delta);
  $alt_current = $en_item ? trim((string) $en_item->alt) : '';
  // Conserva el alt inglés ya escrito por un editor.
  if ($alt_current !== '' && $alt_current !== $alt_es) {
    $value['alt'] = $alt_current;
  }
  elseif (isset($alts_en[$alt_es])) {
    $value['alt'] = $alts_en[$alt_es];
  }
  else {
    echo "  [$delta] sin traducción en la tabla: \"$alt_es\" (queda en español, marcado lang=\"es\" por la plantilla)\n";
  }
  if ($value['alt'] !== $alt_current) {
    $changed = TRUE;
  }
  $values[] = $value;
}

if ($changed) {
  $en->set(HERO_FIELD, $values);
  $en->setNewRevision(FALSE);
  $en->save();
  echo "Traducción inglesa del nodo " . HERO_NID . " actualizada.\n";
}
else {
  echo "Traducción inglesa del nodo " . HERO_NID . ": sin cambios.\n";
}
foreach ($en->get(HERO_FIELD) as $delta => $item) {
  echo "  en[$delta]: " . $item->alt . "\n";
}
foreach ($es->get(HERO_FIELD) as $delta => $item) {
  echo "  es[$delta]: " . $item->alt . "\n";
}
