<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_resource_pull\Kernel;

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the optional paragraph type and its template.
 */
#[Group('yse_resource_pull')]
#[RunTestsInSeparateProcesses]
class ParagraphTest extends ResourceTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'filter',
    'text',
    'taxonomy',
    'path_alias',
    'entity_reference_revisions',
    'paragraphs',
    'yse_resource_pull',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('taxonomy_term');
    $this->installEntitySchema('path_alias');
    $this->installEntitySchema('paragraph');
  }

  /**
   * Adds the vocabulary and field that the site must provide.
   */
  protected function createSpecializations(): void {
    Vocabulary::create(['vid' => 'specializations', 'name' => 'Specializations'])->save();
    FieldStorageConfig::create([
      'field_name' => 'field_lc_specialization_tax_ref',
      'entity_type' => 'paragraph',
      'type' => 'entity_reference',
      'settings' => ['target_type' => 'taxonomy_term'],
    ])->save();
  }

  /**
   * Tests that the field is only added if the site has what it needs.
   */
  public function testOptionalConfig(): void {
    $installer = $this->container->get('config.installer');
    $id = 'paragraph.yse_resourcepull_spec_courselist.field_lc_specialization_tax_ref';

    $installer->installOptionalConfig();
    $this->assertNotNull(ParagraphsType::load('yse_resourcepull_spec_courselist'));
    $this->assertNull(FieldConfig::load($id));

    $this->createSpecializations();
    $installer->installOptionalConfig();
    $this->assertNotNull(FieldConfig::load($id));
  }

  /**
   * Tests the template, which themes can copy.
   */
  public function testTemplate(): void {
    $this->createSpecializations();
    $this->container->get('config.installer')->installOptionalConfig();
    $term = Term::create(['vid' => 'specializations', 'name' => 'Water']);
    $term->save();
    $paragraph = Paragraph::create([
      'type' => 'yse_resourcepull_spec_courselist',
      'field_lc_specialization_tax_ref' => $term,
    ]);
    $paragraph->save();
    $include = "{% include '@yse_resource_pull/paragraph--yse-resourcepull-spec-courselist.html.twig' %}";

    // The term's address must contain "tag".
    $this->assertStringNotContainsString('<section', $this->renderTwig($include, ['paragraph' => $paragraph]));
    $this->assertSame([], $this->requests);

    $this->container->get('entity_type.manager')->getStorage('path_alias')
      ->create(['path' => '/taxonomy/term/' . $term->id(), 'alias' => '/tags/water-resources'])
      ->save();
    $this->container->get('path_alias.manager')->cacheClear();
    $this->server->append(new Response(200, [], '<ul><li>Hydrology</li></ul>'));
    $html = $this->renderTwig($include, ['paragraph' => $paragraph]);
    $this->assertStringContainsString('<ul><li>Hydrology</li></ul>', $html);
    $this->assertSame(
      'https://records.example.edu/courses/specializations/program/water-resources',
      (string) $this->requests[0]['request']->getUri(),
    );
  }

}
