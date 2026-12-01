<?php

namespace Drupal\Tests\hero_banner\Functional;

use Drupal\Core\Config\FileStorage;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\Tests\TestFileCreationTrait;

/**
 * Base class for hero_banner tests: a site set up like the DSU sites.
 *
 * The module's configuration can't be installed on a new site (see
 * ::installShippedConfig()), so the tests prepare a site that has what the
 * configuration needs, enable the module the way a configuration import does,
 * then create the shipped configuration whose dependencies are met.
 */
abstract class HeroBannerTestBase extends BrowserTestBase {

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
   * The module's dependencies and the modules its configuration uses.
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
    // Used by the shipped configuration but not declared.
    'path',
    'views',
    'media_library',
    'language',
    'content_translation',
    // For the tests.
    'block',
    'help',
  ];

  /**
   * The configuration that can't be created in the tests, with the reason.
   *
   * @var string[]
   */
  protected const NOT_INSTALLABLE = [
    'core.entity_form_display.node.landing_page.default' => 'needs the media_library_edit module, which is neither declared nor required',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installShippedConfig();
  }

  /**
   * Enables hero_banner and creates its configuration.
   *
   * Installing the module normally fails on a new site with "Configuration
   * objects provided by hero_banner have unmet dependencies": its
   * config/install needs modules it doesn't declare (path, views,
   * media_library, content_translation, media_library_edit), the
   * bootstrap_barrio theme, configuration it only ships as optional
   * (node.type.page, field.storage.node.body, ...), and a
   * field_exhibit_name node field it doesn't ship. The DSU sites got this
   * configuration with a configuration import, which enables the module
   * without installing its default configuration; this does the same.
   */
  protected function installShippedConfig(): void {
    // The responsive image style uses bootstrap_barrio's breakpoints.
    $this->container->get('theme_installer')->install(['bootstrap_barrio']);
    // The view's default display lists this field of the DSU sites.
    FieldStorageConfig::create([
      'field_name' => 'field_exhibit_name',
      'entity_type' => 'node',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'node'],
    ])->save();

    // The source storage of a configuration import is the sync directory;
    // the active storage has nothing of hero_banner either.
    $this->container->get('config.installer')
      ->setSyncing(TRUE)
      ->setSourceStorage($this->container->get('config.storage'));
    $this->container->get('module_installer')->install(['hero_banner']);
    \Drupal::service('config.installer')->setSyncing(FALSE);
    $this->rebuildContainer();

    // Optional configuration first: config/install depends on it. Each call
    // creates the configuration whose dependencies are met.
    $path = $this->container->get('extension.list.module')->getPath('hero_banner');
    $config_installer = $this->container->get('config.installer');
    $config_installer->installOptionalConfig(new FileStorage($path . '/config/optional'));
    $config_installer->installOptionalConfig(new FileStorage($path . '/config/install'));
    $this->resetAll();
  }

  /**
   * Creates a banner image media item.
   *
   * @param array $values
   *   Field values to add to the image.
   *
   * @return \Drupal\media\MediaInterface
   *   The media item.
   */
  protected function createBanner(array $values = []): MediaInterface {
    $image = $this->getTestFiles('image')[0];
    $file = File::create(['uri' => $image->uri]);
    $file->setPermanent();
    $file->save();
    $media = Media::create($values + [
      'bundle' => 'banner_image',
      'name' => 'Banner',
      'field_media_image' => [
        'target_id' => $file->id(),
        'alt' => 'Banner image alt',
      ],
    ]);
    $media->save();
    return $media;
  }

  /**
   * Creates a published landing page.
   *
   * @param \Drupal\media\MediaInterface|null $banner
   *   The banner, or NULL for none.
   * @param string $type
   *   The content type.
   *
   * @return \Drupal\node\NodeInterface
   *   The node.
   */
  protected function createLandingPage(?MediaInterface $banner, string $type = 'landing_page'): NodeInterface {
    $values = [
      'type' => $type,
      'title' => 'Landing page',
      'status' => TRUE,
    ];
    if ($banner) {
      $values['field_media_banner_'] = [$banner];
    }
    $node = Node::create($values);
    $node->save();
    return $node;
  }

}
