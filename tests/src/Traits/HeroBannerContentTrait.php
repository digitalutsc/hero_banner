<?php

namespace Drupal\Tests\hero_banner\Traits;

use Drupal\Core\Config\FileStorage;
use Drupal\file\Entity\File;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\NodeInterface;

/**
 * Creates banners and landing pages, and lists the shipped configuration.
 *
 * For browser tests: uses TestFileCreationTrait::getTestFiles().
 */
trait HeroBannerContentTrait {

  /**
   * Lists the configuration in config/install and config/optional.
   *
   * @return string[]
   *   The configuration names.
   */
  protected function shippedConfigNames(): array {
    $path = $this->container->get('extension.list.module')->getPath('hero_banner');
    $names = [];
    foreach (['install', 'optional'] as $directory) {
      $storage = new FileStorage($path . '/config/' . $directory);
      $names = array_merge($names, $storage->listAll());
    }
    return $names;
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
