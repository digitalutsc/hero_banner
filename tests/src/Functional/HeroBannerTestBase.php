<?php

namespace Drupal\Tests\hero_banner\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\TestFileCreationTrait;
use Drupal\Tests\hero_banner\Traits\HeroBannerContentTrait;

/**
 * Base class for hero_banner tests: a site set up like the DSU sites.
 *
 * The DSU sites use the bootstrap_barrio theme (a sub-theme of it), whose
 * breakpoints the module's responsive image style uses, and have content
 * translation. The tests install the theme and those modules first, then
 * hero_banner, so all of its configuration is created.
 */
abstract class HeroBannerTestBase extends BrowserTestBase {

  use HeroBannerContentTrait;
  use TestFileCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The minimal profile: the module ships its own body storage and page type.
   *
   * @var string
   */
  protected $profile = 'minimal';

  /**
   * The module's dependencies and the other modules of the DSU sites.
   *
   * @var string[]
   */
  protected static $modules = [
    // Declared in hero_banner.info.yml.
    'image',
    'link',
    'media',
    'options',
    'field_permissions',
    'file',
    'node',
    'crop',
    'responsive_image',
    'user',
    'entity_reference_revisions',
    'text',
    'paragraphs',
    'menu_ui',
    'imce',
    'image_widget_crop',
    'field_group',
    'path',
    'views',
    'media_library',
    // On the DSU sites, not needed by hero_banner.
    'language',
    'content_translation',
    // For the tests.
    'block',
    'help',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->container->get('theme_installer')->install(['bootstrap_barrio']);
    $this->container->get('module_installer')->install(['hero_banner']);
    $this->rebuildContainer();
  }

}
