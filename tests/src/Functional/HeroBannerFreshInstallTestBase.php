<?php

namespace Drupal\Tests\hero_banner\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\TestFileCreationTrait;
use Drupal\Tests\hero_banner\Traits\HeroBannerContentTrait;

/**
 * Base class for installing hero_banner on a new site.
 *
 * The site has an installation profile's modules plus hero_banner and the
 * modules it declares, nothing else: no bootstrap_barrio theme (whose
 * breakpoints the responsive image style uses), no content_translation or
 * media_library_edit, no field_exhibit_name field. Subclasses pick the
 * profile.
 */
abstract class HeroBannerFreshInstallTestBase extends BrowserTestBase {

  use HeroBannerContentTrait;
  use TestFileCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['hero_banner'];

  /**
   * The responsive image style, which needs bootstrap_barrio.
   */
  protected const RESPONSIVE_STYLE = 'responsive_image.styles.16_5_and_16_9_mixed_aspect_ratio';

  /**
   * Tests that the module installs its configuration.
   */
  public function testShippedConfig() {
    $module_handler = $this->container->get('module_handler');
    foreach (['path', 'views', 'media_library'] as $module) {
      $this->assertTrue($module_handler->moduleExists($module), $module);
    }
    foreach (['content_translation', 'media_library_edit'] as $module) {
      $this->assertFalse($module_handler->moduleExists($module), $module);
    }
    $this->assertFalse($this->container->get('theme_handler')->themeExists('bootstrap_barrio'));

    // Everything but the responsive image style is created.
    $active = $this->container->get('config.storage');
    $missing = array_values(array_filter($this->shippedConfigNames(), fn($name) => !$active->exists($name)));
    $this->assertSame([static::RESPONSIVE_STYLE], $missing);

    $view = $active->read('views.view.hero_banner_image');
    $this->assertNotContains(static::RESPONSIVE_STYLE, $view['dependencies']['config']);
    $form_display = $active->read('core.entity_form_display.node.landing_page.default');
    $this->assertSame('media_library_widget', $form_display['content']['field_media_banner_']['type']);
  }

  /**
   * Tests the banner without the responsive image style.
   *
   * Core's responsive image formatter falls back to the original image when
   * its responsive image style doesn't exist.
   */
  public function testBannerWithoutResponsiveImageStyle() {
    $node = $this->placeBlockAndCreateLandingPage();

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $block = '#block-hero-banner';
    $link = "$block a[href=\"https://example.com/collection\"]";
    $image = $this->assertSession()->elementExists('css', "$link img");
    $this->assertSame('Banner image alt', $image->getAttribute('alt'));
    $this->assertStringEndsWith('/files/image-test.png', $image->getAttribute('src'));
    $this->assertSession()->elementNotExists('css', "$block picture");
    $this->assertSession()->elementTextContains('css', "$block .hero-banner h2.title", 'Rare books');
    $this->assertSession()->elementTextContains('css', "$block .hero-banner .description", 'Explore the collection.');

    // Responsive image didn't log "Failed to load responsive image style".
    $logged = $this->container->get('database')->select('watchdog')
      ->condition('type', 'responsive_image')
      ->countQuery()->execute()->fetchField();
    $this->assertEquals(0, $logged);
  }

  /**
   * Tests the banner once bootstrap_barrio is installed.
   */
  public function testBannerAfterInstallingTheTheme() {
    $node = $this->placeBlockAndCreateLandingPage();

    $this->container->get('theme_installer')->install(['bootstrap_barrio']);
    $this->assertTrue($this->container->get('config.storage')->exists(static::RESPONSIVE_STYLE));

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $link = '#block-hero-banner a[href="https://example.com/collection"]';
    $image = $this->assertSession()->elementExists('css', "$link picture img");
    $this->assertStringContainsString('/styles/16_9_hero_image_1x_small/', $image->getAttribute('src'));
    $this->assertSession()->elementExists('css', "$link picture source");
  }

  /**
   * Tests the landing page and banner image forms.
   */
  public function testEditorForms() {
    $this->drupalLogin($this->drupalCreateUser([
      'create landing_page content',
      'create banner_image media',
      'access media overview',
    ]));
    $this->drupalGet('node/add/landing_page');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('title[0][value]');
    $this->assertSession()->elementExists('css', '#field_media_banner_-media-library-wrapper');

    $this->drupalGet('media/add/banner_image');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('field_hero_title[0][value]');
    $this->assertSession()->fieldExists('files[field_media_image_0]');
  }

  /**
   * Places the banner block and creates a landing page with a banner.
   *
   * @return \Drupal\node\NodeInterface
   *   The landing page.
   */
  protected function placeBlockAndCreateLandingPage() {
    $this->drupalPlaceBlock('views_block:hero_banner_image-block_1', [
      'region' => 'content',
      'id' => 'hero_banner',
    ]);
    return $this->createLandingPage($this->createBanner([
      'field_hero_title' => 'Rare books',
      'field_description' => [
        'value' => 'Explore the collection.',
        'format' => 'plain_text',
      ],
      'field_hero_link' => ['uri' => 'https://example.com/collection'],
    ]));
  }

}
