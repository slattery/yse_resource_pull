<?php

declare(strict_types=1);

namespace Drupal\yse_resource_pull\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_resource_pull.
 */
class YseResourcePullHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_resource_pull') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_resource_pull.show_resource']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Resource Pull module shows content from a resource server, such as course lists, in Twig templates. See <a href=":topic">Showing content from a resource server</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
