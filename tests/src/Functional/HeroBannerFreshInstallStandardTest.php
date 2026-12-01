<?php

namespace Drupal\Tests\hero_banner\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing hero_banner on a new site with the standard profile.
 *
 * @group hero_banner
 */
#[RunTestsInSeparateProcesses]
class HeroBannerFreshInstallStandardTest extends HeroBannerFreshInstallTestBase {

  /**
   * {@inheritdoc}
   */
  protected $profile = 'standard';

}
