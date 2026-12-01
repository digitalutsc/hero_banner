<?php

namespace Drupal\Tests\hero_banner\Functional;

use Drupal\Core\Config\FileStorage;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the module's configuration, help page, library and media form.
 *
 * @group hero_banner
 */
#[RunTestsInSeparateProcesses]
class HeroBannerInstallTest extends HeroBannerTestBase {

  /**
   * Tests that the shipped configuration is created under its own names.
   *
   * Strict config schema checking is on, so creating it also checks it
   * against the schema.
   */
  public function testShippedConfig() {
    $path = $this->container->get('extension.list.module')->getPath('hero_banner');
    $active = $this->container->get('config.storage');
    $missing = [];
    foreach (['install', 'optional'] as $directory) {
      $storage = new FileStorage($path . '/config/' . $directory);
      foreach ($storage->listAll() as $name) {
        if (!isset(static::NOT_INSTALLABLE[$name]) && !$active->exists($name)) {
          $missing[] = $name;
        }
      }
    }
    $this->assertSame([], $missing);

    // The main pieces.
    $this->assertNotNull($active->read('media.type.banner_image'));
    $this->assertNotNull($active->read('node.type.landing_page'));
    $this->assertNotNull($active->read('field.field.node.landing_page.field_media_banner_'));
    $this->assertNotNull($active->read('responsive_image.styles.16_5_and_16_9_mixed_aspect_ratio'));
    $view = $active->read('views.view.hero_banner_image');
    $this->assertArrayHasKey('block_1', $view['display']);
  }

  /**
   * Tests the help page and the CSS added to every page.
   */
  public function testHelpAndLibrary() {
    $this->drupalLogin($this->drupalCreateUser(['access help pages']));
    $this->drupalGet('admin/help/hero_banner');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('About');
    $this->assertSession()->responseContains('hero_banner/css/hero_banner.css');

    $this->drupalLogout();
    $this->drupalGet('user/login');
    $this->assertSession()->responseContains('hero_banner/css/hero_banner.css');
  }

  /**
   * Tests the banner image add form with the shipped form display.
   */
  public function testMediaForm() {
    $this->drupalLogin($this->drupalCreateUser([
      'create banner_image media',
      'access media overview',
    ]));
    $this->drupalGet('media/add/banner_image');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('field_hero_title[0][value]');
    $this->assertSession()->fieldExists('field_hero_link[0][uri]');
    $this->assertSession()->fieldExists('field_description[0][value]');
    $this->assertSession()->fieldExists('field_colour_themes');
    $this->assertSession()->fieldExists('field_description_positioning');
    $this->assertSession()->fieldExists('files[field_media_image_0]');
  }

}
