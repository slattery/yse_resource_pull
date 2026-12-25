<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Twig function and filter.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class TwigTest extends ResourceTestBase {

  /**
   * Tests that the server's HTML is shown as it is.
   */
  public function testHtmlIsNotEscaped(): void {
    $this->server->append(new Response(200, [], '<ul><li>Soils &amp; Water</li></ul>'));
    $this->assertSame(
      '<ul><li>Soils &amp; Water</li></ul>',
      $this->renderTwig("{{ get_yse_resource('courses_faculty', 'jane-doe') }}"),
    );
  }

  /**
   * Tests the request for each type of resource.
   */
  #[DataProvider('requests')]
  public function testRequest(string $type, string $apikey, string $url): void {
    $this->config('yse_resource_pull.settings')->set('resource_apikey', $apikey)->save();
    $this->server->append(new Response(200, [], 'ok'));

    $this->assertSame('ok', $this->renderTwig('{{ get_yse_resource(type, "a-key") }}', ['type' => $type]));
    $this->assertCount(1, $this->requests);
    $request = $this->requests[0]['request'];
    $this->assertSame('GET', $request->getMethod());
    $this->assertSame($url, (string) $request->getUri());
    $this->assertSame('text/html', $request->getHeaderLine('Accept'));
  }

  /**
   * Provides resource types, API keys and the address that is requested.
   */
  public static function requests(): array {
    $host = 'https://records.example.edu';
    return [
      'full' => ['courses_full', '', "$host/courses/full_hub_embed/a-key"],
      'faculty' => ['courses_faculty', '', "$host/courses/faculty_hub_embed/a-key"],
      'specialization' => ['courses_specialization', '', "$host/courses/specializations/program/a-key"],
      'API key' => ['courses_full', 'secret', "$host/courses/full_hub_embed/a-key?apikey=secret"],
    ];
  }

  /**
   * Tests a resource type that was added without a MIME type.
   */
  public function testTypeWithoutMimeType(): void {
    $this->config('yse_resource_pull.settings')->set('resource_paths.rooms', '/rooms/')->save();
    $this->server->append(new Response(200, [], 'ok'));
    $this->assertSame('ok', $this->renderTwig("{{ get_yse_resource('rooms', 'a-key') }}"));
    $this->assertSame('text/html', $this->requests[0]['request']->getHeaderLine('Accept'));
  }

  /**
   * Tests that nothing is requested or shown when something is missing.
   */
  public function testNothingToRequest(): void {
    $this->assertSame('', $this->renderTwig("{{ get_yse_resource('unknown', 'a-key') }}"));
    $this->assertSame('', $this->renderTwig("{{ get_yse_resource('courses_full', '') }}"));
    $this->config('yse_resource_pull.settings')->set('resource_host', '')->save();
    $this->assertSame('', $this->renderTwig("{{ get_yse_resource('courses_full', 'a-key') }}"));
    $this->assertSame([], $this->requests);
  }

  /**
   * Tests the filter that removes HTML tags.
   */
  public function testStripTags(): void {
    $this->server->append(new Response(200, [], '<p>Soils <em>today</em></p>'));
    $this->assertSame('Soils today', $this->renderTwig("{{ get_yse_resource('courses_full', 'a-key')|ysestriptags }}"));
  }

}
