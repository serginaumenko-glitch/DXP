<?php

declare(strict_types=1);

namespace Drupal\dhp_site;

use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\dhp_site\Form\LeadForm;

/**
 * Builds lead forms with a form ID of their own per anchor.
 *
 * Two lead forms on one page (e.g. the contacts panel and a «Форма заявки»
 * block) must not share a form ID: a submission of one would be processed
 * and validated by both.
 */
final class LeadForms {

  public function __construct(
    private readonly ClassResolverInterface $classResolver,
    private readonly FormBuilderInterface $formBuilder,
  ) {}

  /**
   * The lead form render array.
   *
   * @param string $anchor
   *   Section anchor (the form returns there after submit).
   * @param string|null $need
   *   Preselected «Що потрібно».
   * @param string|null $product_name
   *   Product the request is about (when not in the query).
   *
   * @return array<string|int, mixed>
   *   The form.
   */
  public function build(string $anchor = SiteData::REQUEST_ANCHOR, ?string $need = NULL, ?string $product_name = NULL): array {
    $form = $this->classResolver->getInstanceFromDefinition(LeadForm::class);
    return $this->formBuilder->getForm($form->forAnchor($anchor), $need, $product_name);
  }

}
