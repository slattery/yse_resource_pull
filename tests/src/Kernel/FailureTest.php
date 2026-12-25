<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use ColinODell\PsrTestLogger\TestLogger;
use Drupal\Core\PageCache\RequestPolicyInterface;
use Drupal\Core\Url;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request as ServerRequest;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests what happens when the resource server fails.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class FailureTest extends ResourceTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['page_cache', 'yse_resource_pull_test'];

  /**
   * Requests the test page as an anonymous visitor.
   *
   * @return array{string, string|null}
   *   The page's HTML, and whether it came from the Internal Page Cache.
   */
  protected function getPage(): array {
    $path = Url::fromRoute('yse_resource_pull_test.page')->toString();
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return [(string) $response->getContent(), $response->headers->get('X-Drupal-Cache')];
  }

  /**
   * Tests that a failure is hidden from visitors, and logged without the key.
   */
  #[DataProvider('failures')]
  public function testHiddenAndLogged(int|string $failure, string $reason): void {
    $logger = new TestLogger();
    $this->container->get('logger.factory')->addLogger($logger);
    $this->config('yse_resource_pull.settings')->set('resource_apikey', 'secret')->save();
    $this->server->append(is_int($failure)
      ? new Response($failure)
      : new $failure('Failed: ?apikey=secret', new ServerRequest('GET', '/')));

    $this->assertSame('<!-- Courses 4xx -->', $this->renderTwig("{{ get_yse_resource('courses_full', 'a-key') }}"));
    $this->assertCount(1, $logger->records);
    $record = $logger->records[0];
    $this->assertSame('a-key', $record['context']['%key']);
    $this->assertSame('courses_full', $record['context']['%type']);
    $this->assertSame($reason, $record['context']['@reason']);
    $logged = array_filter($record['context'], 'is_string');
    $this->assertStringNotContainsString('secret', $record['message'] . implode(' ', $logged));
  }

  /**
   * Provides status codes or exceptions, and the reason that is logged.
   */
  public static function failures(): array {
    return [
      'not found' => [404, 'the server answered with status 404'],
      'server error' => [500, 'the server answered with status 500'],
      'no connection' => [ConnectException::class, 'no valid answer from the server'],
      'no response' => [RequestException::class, 'no valid answer from the server'],
    ];
  }

  /**
   * Tests that the maximum age of a page is only limited after a failure.
   */
  public function testMaxAge(): void {
    foreach ([[new Response(200, [], 'ok'), -1], [new Response(500), 300]] as [$response, $max_age]) {
      $this->server->append($response);
      $build = [
        '#type' => 'inline_template',
        '#template' => "{{ get_yse_resource('courses_full', 'a-key') }}",
      ];
      $this->container->get('renderer')->renderInIsolation($build);
      $this->assertSame($max_age, $build['#cache']['max-age']);
    }
  }

  /**
   * Tests that the Internal Page Cache keeps lists, but not failures.
   */
  public function testInternalPageCache(): void {
    // The cache is off on the command line, where tests run.
    $policy = $this->createStub(RequestPolicyInterface::class);
    $policy->method('check')->willReturn(RequestPolicyInterface::ALLOW);
    $this->container->set('page_cache_request_policy', $policy);

    $this->server->append(new Response(500), new Response(200, [], 'Hydrology'));

    // The second page uses the stored failure, without asking the server.
    for ($i = 0; $i < 2; $i++) {
      [$html, $cache] = $this->getPage();
      $this->assertStringContainsString('<!-- Courses 4xx -->', $html);
      $this->assertNotSame('HIT', $cache);
    }
    $this->assertCount(1, $this->requests);

    // Once the stored failure has expired, the list is fetched and kept.
    $this->container->get('cache.render')->deleteAll();
    [$html] = $this->getPage();
    $this->assertStringContainsString('Hydrology', $html);
    [$html, $cache] = $this->getPage();
    $this->assertStringContainsString('Hydrology', $html);
    $this->assertSame('HIT', $cache);
    $this->assertCount(2, $this->requests);
  }

}
