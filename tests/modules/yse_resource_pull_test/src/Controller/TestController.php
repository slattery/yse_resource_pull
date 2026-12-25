<?php

declare(strict_types=1);

namespace Drupal\yse_resource_pull_test\Controller;

/**
 * Provides a page that shows a resource.
 */
class TestController {

  /**
   * Shows a resource, in a part of the page with its own render cache.
   */
  public function page(): array {
    return [
      'resource' => [
        '#type' => 'inline_template',
        '#template' => "{{ get_yse_resource('courses_full', 'a-key') }}",
        '#cache' => ['keys' => ['yse_resource_pull_test']],
      ],
    ];
  }

}
