<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\yse_resource_pull\Form\YseResourcePullForm;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the settings form.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class SettingsFormTest extends ResourceTestBase {

  /**
   * Tests that the form shows and saves the settings.
   */
  public function testSave(): void {
    $form = $this->container->get('form_builder')->getForm(YseResourcePullForm::class);
    $this->assertSame('records.example.edu', $form['resource_host']['#default_value']);

    $form_state = (new FormState())->setValues([
      'resource_host' => 'new.example.edu',
      'resource_apikey' => 'secret',
    ]);
    $this->container->get('form_builder')->submitForm(YseResourcePullForm::class, $form_state);
    $this->assertSame([], array_map('strval', $form_state->getErrors()));

    $settings = $this->config('yse_resource_pull.settings');
    $this->assertSame('new.example.edu', $settings->get('resource_host'));
    $this->assertSame('secret', $settings->get('resource_apikey'));
    $this->assertSame('/courses/full_hub_embed/', $settings->get('resource_paths.courses_full'));
  }

  /**
   * Tests that the server's address is required.
   */
  public function testHostIsRequired(): void {
    $form_state = (new FormState())->setValues(['resource_host' => '', 'resource_apikey' => '']);
    $this->container->get('form_builder')->submitForm(YseResourcePullForm::class, $form_state);
    $this->assertArrayHasKey('resource_host', $form_state->getErrors());
  }

  /**
   * Tests saving settings stored by an older version of the module.
   */
  public function testSaveWithLanguageCode(): void {
    $this->config('yse_resource_pull.settings')->set('langcode', 'en')->save();
    $form_state = (new FormState())->setValues([
      'resource_host' => 'new.example.edu',
      'resource_apikey' => '',
    ]);
    $this->container->get('form_builder')->submitForm(YseResourcePullForm::class, $form_state);
    $this->assertSame([], array_map('strval', $form_state->getErrors()));
    $this->assertSame('new.example.edu', $this->config('yse_resource_pull.settings')->get('resource_host'));
  }

}
