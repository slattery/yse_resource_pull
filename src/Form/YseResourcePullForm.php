<?php

declare(strict_types=1);

namespace Drupal\yse_resource_pull\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\RedundantEditableConfigNamesTrait;

/**
 * Settings form for the resource server.
 */
class YseResourcePullForm extends ConfigFormBase {

  use RedundantEditableConfigNamesTrait;

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'yse_resource_pull';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['resource_host'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Resource server'),
      '#config_target' => 'yse_resource_pull.settings:resource_host',
      '#required' => TRUE,
      '#description' => $this->t('The host name only, without a protocol or path. Example: allrecords.university.edu'),
    ];

    $form['resource_apikey'] = [
      '#type' => 'textfield',
      '#title' => $this->t('API key'),
      '#config_target' => 'yse_resource_pull.settings:resource_apikey',
      '#description' => $this->t('Sent with each request. Leave empty if the server does not need one.'),
    ];

    return parent::buildForm($form, $form_state);
  }

}
