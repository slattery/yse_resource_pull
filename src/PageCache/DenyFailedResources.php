<?php

declare(strict_types=1);

namespace Drupal\yse_resource_pull\PageCache;

use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\Core\PageCache\ResponsePolicyInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps pages with a failed resource out of the Internal Page Cache.
 *
 * That cache ignores the maximum age of what is on the page, so it would keep
 * the failure until the page is edited or caches are cleared.
 */
class DenyFailedResources implements ResponsePolicyInterface {

  /**
   * The cache tag of pages with a failed resource.
   */
  public const string CACHE_TAG = 'yse_resource_pull_failed';

  /**
   * {@inheritdoc}
   */
  public function check(Response $response, Request $request): ?string {
    if ($response instanceof CacheableResponseInterface
      && in_array(self::CACHE_TAG, $response->getCacheableMetadata()->getCacheTags(), TRUE)) {
      return static::DENY;
    }
    return NULL;
  }

}
