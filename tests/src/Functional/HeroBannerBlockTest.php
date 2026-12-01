<?php

namespace Drupal\Tests\hero_banner\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the hero banner block on landing pages.
 *
 * The block is the shipped view's block display: it shows the banner media
 * of the landing page being viewed, with its title, description and link.
 *
 * @group hero_banner
 */
#[RunTestsInSeparateProcesses]
class HeroBannerBlockTest extends HeroBannerTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->drupalPlaceBlock('views_block:hero_banner_image-block_1', [
      'region' => 'content',
      'id' => 'hero_banner',
    ]);
  }

  /**
   * Tests a banner with every field filled in.
   */
  public function testFullBanner() {
    $banner = $this->createBanner([
      'field_hero_title' => 'Rare <em>books</em> & "maps"',
      'field_description' => [
        'value' => 'Explore the collection.',
        'format' => 'plain_text',
      ],
      'field_featured_description' => [
        'value' => 'Featured text.',
        'format' => 'plain_text',
      ],
      'field_hero_link' => ['uri' => 'https://example.com/collection'],
      'field_colour_themes' => 'whiteonblack',
      'field_description_positioning' => 'topright',
    ]);
    $node = $this->createLandingPage($banner);

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $block = '#block-hero-banner';
    $this->assertSession()->elementExists('css', "$block .gradient-overlay");
    // The title is escaped text.
    $title = $this->assertSession()->elementExists('css', "$block .hero-banner .desc h2.title");
    $this->assertSame('Rare <em>books</em> & "maps"', $title->getText());
    $this->assertSession()->responseNotContains('Rare <em>books</em>');
    // Colour theme and positioning are classes.
    $this->assertSession()->elementExists('css', "$block .hero-banner .desc.top-right.white-on-black");
    $this->assertSession()->elementExists('css', "$block h2.title.white-on-black");
    $this->assertSession()->elementTextContains('css', "$block .hero-banner .description", 'Explore the collection.');
    $this->assertSession()->elementTextContains('css', $block, 'Featured text.');
    // The responsive image, linked to the banner link.
    $image = $this->assertSession()->elementExists('css', "$block a[href=\"https://example.com/collection\"] picture img");
    $this->assertSame('Banner image alt', $image->getAttribute('alt'));
    $this->assertStringContainsString('16_9_hero_image_1x_small', $image->getAttribute('src'));
    $this->assertSession()->elementExists('css', "$block a[href=\"https://example.com/collection\"] .hero-banner");
  }

  /**
   * Tests a banner with only its image.
   */
  public function testImageOnly() {
    $node = $this->createLandingPage($this->createBanner());

    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $block = '#block-hero-banner';
    $this->assertSession()->elementExists('css', "$block picture img");
    $this->assertSession()->elementNotExists('css', "$block a picture");
    $this->assertSession()->elementNotExists('css', "$block h2.title");
    $this->assertSession()->elementNotExists('css', "$block .description");
  }

  /**
   * Tests pages without a banner.
   */
  public function testNoBanner() {
    // A landing page without a banner: no image, title or description.
    $node = $this->createLandingPage(NULL);
    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementNotExists('css', '#block-hero-banner img');
    $this->assertSession()->elementNotExists('css', '#block-hero-banner .hero-banner');

    // Other content types: the view has no result. The block itself is
    // still placed, as the view's block display doesn't hide empty output.
    $node = $this->createLandingPage(NULL, 'page');
    $this->drupalGet($node->toUrl());
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementNotExists('css', '#block-hero-banner .gradient-overlay');
    $this->assertSession()->elementNotExists('css', '#block-hero-banner img');

    // Pages that aren't nodes: no result either.
    $this->drupalGet('user/login');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->elementNotExists('css', '#block-hero-banner .gradient-overlay');
  }

}
