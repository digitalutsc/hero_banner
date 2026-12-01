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
    'language',
    'content_translation',
    'crop',
    'image_widget_crop',
    'field_group',
    'field_permissions',
    'entity_reference_revisions',
    'paragraphs',
  ];

  /**
   * Schema errors expected because a module isn't available in CI.
   *
   * The landing page form display has third-party settings of
   * media_library_edit, which the module neither declares nor requires.
   *
   * @var string[]
   */
  protected const KNOWN_GAPS = [
    'core.entity_form_display.node.landing_page.default:content.field_media_banner_.third_party_settings.media_library_edit',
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
          $result = array_diff_key($result, array_flip(static::KNOWN_GAPS));
          if ($result) {
            $errors[$name] = $result;
          }
        }
      }
    }
    $this->assertSame([], $errors, print_r($errors, TRUE));
  }

}
