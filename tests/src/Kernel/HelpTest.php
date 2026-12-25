<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'yse_resource_pull',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/yse_resource_pull.show_resource"',
      $this->getPage('/admin/help/yse_resource_pull'),
    );
  }

  /**
   * Tests the help topic.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/yse_resource_pull.show_resource');
    $this->assertStringContainsString('Showing content from a resource server', $html);
    $this->assertStringContainsString('/admin/config/development/yse-resource-pull', $html);
  }

}
