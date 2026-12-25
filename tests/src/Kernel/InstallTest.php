<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that the module installs by itself, without Paragraphs.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['yse_resource_pull']);
    $this->assertSame(
      '/courses/full_hub_embed/',
      \Drupal::config('yse_resource_pull.settings')->get('resource_paths.courses_full'),
    );

    \Drupal::service('module_installer')->uninstall(['yse_resource_pull']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_resource_pull'));
    $this->assertTrue(\Drupal::config('yse_resource_pull.settings')->isNew());
  }

}
