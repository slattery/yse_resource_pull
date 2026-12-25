<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use Drupal\KernelTests\KernelTestBase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;

/**
 * Base class for tests that need a stand-in for the resource server.
 */
abstract class ResourceTestBase extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'yse_resource_pull'];

  /**
   * The answers the resource server will give, in order.
   */
  protected MockHandler $server;

  /**
   * The requests sent to the resource server.
   *
   * @var array<int, array<string, mixed>>
   */
  protected array $requests = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->server = new MockHandler();
    $stack = HandlerStack::create($this->server);
    $stack->push(Middleware::history($this->requests));
    $this->container->set('http_client', new Client(['handler' => $stack]));

    $this->installConfig(['yse_resource_pull']);
    $this->config('yse_resource_pull.settings')
      ->set('resource_host', 'records.example.edu')
      ->save();
  }

  /**
   * Renders an inline Twig template.
   */
  protected function renderTwig(string $template, array $context = []): string {
    $build = [
      '#type' => 'inline_template',
      '#template' => $template,
      '#context' => $context,
    ];
    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

}
