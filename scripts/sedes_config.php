<?php

/**
 * @file
 * Crea la configuración de Sedes (establecimientos con varias direcciones).
 *
 * Uso: drush scr web/themes/custom/visit-theme-next/scripts/sedes_config.php
 *
 * Requiere el módulo Paragraphs (composer require drupal/paragraphs). Es
 * idempotente: lo que ya existe no se toca. No va en config/deploy/ porque
 * pull-theme.sh importa esa carpeta completa y fallaría en un servidor sin
 * Paragraphs; además así no se pisan los formularios que el servidor ya tenga.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\paragraphs\Entity\ParagraphsType;

if (!\Drupal::moduleHandler()->moduleExists('paragraphs')) {
  throw new \RuntimeException('Falta el módulo Paragraphs: composer require drupal/paragraphs && drush en paragraphs');
}

$campo = static function (string $entity, string $bundle, string $name, string $type, string $label, array $storage = [], array $field = []): void {
  if (!FieldStorageConfig::loadByName($entity, $name)) {
    FieldStorageConfig::create([
      'entity_type' => $entity,
      'field_name' => $name,
      'type' => $type,
      'langcode' => 'es',
    ] + $storage)->save();
  }
  if (!FieldConfig::loadByName($entity, $bundle, $name)) {
    FieldConfig::create([
      'entity_type' => $entity,
      'bundle' => $bundle,
      'field_name' => $name,
      'label' => $label,
      'langcode' => 'es',
    ] + $field)->save();
    echo "  + $entity.$bundle.$name\n";
  }
};

$widget = static function (string $entity, string $bundle, string $name, array $options): void {
  $display = EntityFormDisplay::load("$entity.$bundle.default")
    ?: EntityFormDisplay::create(['targetEntityType' => $entity, 'bundle' => $bundle, 'mode' => 'default', 'status' => TRUE]);
  if (!$display->getComponent($name)) {
    $display->setComponent($name, $options)->save();
  }
};

// ── Sedes ───────────────────────────────────────────────────────────────────
echo "Sedes\n";
if (!ParagraphsType::load('sede')) {
  ParagraphsType::create([
    'id' => 'sede',
    'label' => 'Sede',
    'description' => 'Dirección adicional de un establecimiento.',
    'langcode' => 'es',
  ])->save();
  echo "  + párrafo sede\n";
}
$campo('paragraph', 'sede', 'field_sede_nombre', 'string', 'Nombre de la sede', [], [
  'translatable' => FALSE,
  'description' => 'Ej.: Usaquén, Centro Comercial Andino.',
]);
$campo('paragraph', 'sede', 'field_sede_direccion', 'string', 'Dirección', [], ['translatable' => FALSE, 'required' => TRUE]);
// El rango cubre Bogotá y alrededores: detecta latitud y longitud invertidas.
$decimal = ['settings' => ['precision' => 10, 'scale' => 7]];
$campo('paragraph', 'sede', 'field_sede_latitud', 'decimal', 'Latitud', $decimal, [
  'translatable' => FALSE,
  'description' => 'Ej.: 4.6951. Sin coordenadas, la sede sale en la lista pero no en el mapa.',
  'settings' => ['min' => 3, 'max' => 6],
]);
$campo('paragraph', 'sede', 'field_sede_longitud', 'decimal', 'Longitud', $decimal, [
  'translatable' => FALSE,
  'description' => 'Ej.: -74.0308 (siempre negativa).',
  'settings' => ['min' => -76, 'max' => -72],
]);
$widget('paragraph', 'sede', 'field_sede_nombre', ['type' => 'string_textfield', 'weight' => 0]);
$widget('paragraph', 'sede', 'field_sede_direccion', ['type' => 'string_textfield', 'weight' => 1]);
$widget('paragraph', 'sede', 'field_sede_latitud', ['type' => 'number', 'weight' => 2]);
$widget('paragraph', 'sede', 'field_sede_longitud', ['type' => 'number', 'weight' => 3]);

$campo('node', 'establecimientos', 'field_sedes', 'entity_reference_revisions', 'Otras sedes', [
  'cardinality' => -1,
  'settings' => ['target_type' => 'paragraph'],
], [
  'translatable' => FALSE,
  'description' => 'La sede principal va en "Dirección" y "Latitud/Longitud". Añada aquí las demás, y marque todas sus zonas en "Zona gastronómica relacionada".',
  'settings' => [
    'handler' => 'default:paragraph',
    'handler_settings' => ['target_bundles' => ['sede' => 'sede'], 'negate' => 0],
  ],
]);
$widget('node', 'establecimientos', 'field_sedes', [
  'type' => 'paragraphs',
  'weight' => 16,
  'settings' => [
    'title' => 'Sede',
    'title_plural' => 'Sedes',
    'edit_mode' => 'closed',
    'closed_mode' => 'summary',
    'autocollapse' => 'none',
    'add_mode' => 'button',
    'form_display_mode' => 'default',
    'default_paragraph_type' => '_none',
  ],
]);
echo "Listo\n";
