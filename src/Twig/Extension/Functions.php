<?php

declare(strict_types=1);

namespace Drupal\yse_resource_pull\Twig\Extension;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\yse_resource_pull\PageCache\DenyFailedResources;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\TransferException;
use Psr\Log\LoggerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Provides functions for Twig.
 */
class Functions extends AbstractExtension {

  /**
   * How long a failure is kept before the server is asked again, in seconds.
   */
  protected const int FAILURE_MAX_AGE = 300;

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ClientInterface $httpClient,
    protected RendererInterface $renderer,
    protected LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFunctions(): array {
    return [
      new TwigFunction('get_yse_resource', [$this, 'getYseResource'], ['is_safe' => ['html']]),
    ];
  }

  /**
   * Gets HTML from the resource server.
   *
   * @param string $type
   *   The type of resource: a key of the resource_paths setting, such as
   *   courses_faculty.
   * @param string $key
   *   The key of the resource, which is added to the end of the path.
   *
   * @return string
   *   The HTML, an HTML comment if the request failed, or an empty string if
   *   there is nothing to request.
   */
  public function getYseResource(string $type, string $key): string {
    if (!$type || !$key) {
      return '';
    }

    $config = $this->configFactory->get('yse_resource_pull.settings');
    $host = $config->get('resource_host');
    $path = $config->get('resource_paths.' . $type);
    if (empty($host) || empty($path)) {
      return '';
    }

    $url = 'https://' . $host . $path . $key;
    $apikey = $config->get('resource_apikey');
    if (!empty($apikey)) {
      $url .= '?apikey=' . $apikey;
    }

    try {
      return $this->httpClient->request('GET', $url, [
        'headers' => [
          'Content-Type' => 'application/x-www-form-urlencoded',
          'Accept' => $config->get('resource_mimes.' . $type),
        ],
      ])->getBody()->getContents();
    }
    catch (TransferException $e) {
      // The exception's message is not logged: it contains the API key.
      $response = $e instanceof RequestException ? $e->getResponse() : NULL;
      $this->logger->error('Could not get the resource %key of type %type: @reason.', [
        '%key' => $key,
        '%type' => $type,
        '@reason' => $response ? 'the server answered with status ' . $response->getStatusCode() : 'no valid answer from the server',
      ]);
      $this->limitCaching();
      return '<!-- Courses 4xx -->';
    }
  }

  /**
   * Makes sure that the page being rendered does not keep a failure for long.
   */
  protected function limitCaching(): void {
    if ($this->renderer->hasRenderContext()) {
      // Rendering an array without content only adds its cache metadata.
      $build = [
        '#cache' => [
          'tags' => [DenyFailedResources::CACHE_TAG],
          'max-age' => self::FAILURE_MAX_AGE,
        ],
      ];
      $this->renderer->render($build);
    }
  }

}
