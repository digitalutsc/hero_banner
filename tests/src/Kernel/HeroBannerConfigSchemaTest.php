<?php

namespace Drupal\Tests\hero_banner\Kernel;

use Drupal\Core\Config\FileStorage;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Core\Config\Schema\SchemaCheckTrait;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that the configuration the module ships matches its schema.
 *
 * @group hero_banner
 */
#[RunTestsInSeparateProcesses]
class HeroBannerConfigSchemaTest extends KernelTestBase {

  use SchemaCheckTrait;

  /**
   * The modules whose schema the shipped configuration uses.
   *
   * @var string[]
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'file',
    'image',
    'link',
    'options',
    'text',
    'media',
    'media_library',
    'menu_ui',
    'path',
    'views',
    'breakpoint',
    'responsive_image',
    'crop',
    'image_widget_crop',
    'field_group',
    'field_permissions',
    'entity_reference_revisions',
    'paragraphs',
  ];

  /**
   * Tests every file in config/install and config/optional.
   */
  public function testShippedConfigSchema() {
    $typed_config = $this->container->get('config.typed');
    $path = $this->container->get('extension.list.module')->getPath('hero_banner');
    $errors = [];
    foreach (['install', 'optional'] as $directory) {
      $storage = new FileStorage($path . '/config/' . $directory);
      foreach ($storage->listAll() as $name) {
        $result = $this->checkConfigSchema($typed_config, $name, $storage->read($name));
        if ($result === FALSE) {
          $errors[$name] = 'No schema exists.';
        }
        elseif (is_array($result)) {
          $errors[$name] = $result;
        }
      }
    }
    $this->assertSame([], $errors, print_r($errors, TRUE));
  }

}
