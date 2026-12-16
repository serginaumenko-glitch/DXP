<?php

declare(strict_types=1);

namespace Drupal\Tests\dhp_leads\Unit;

use Drupal\dhp_leads\Form\LeadForm;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that lead forms get one form ID per anchor.
 */
#[CoversClass(LeadForm::class)]
#[Group('dhp_leads')]
final class LeadFormIdTest extends UnitTestCase {

  /**
   * Tests the form IDs.
   */
  public function testFormIds(): void {
    // The form IDs do not depend on the injected services.
    $form = (new \ReflectionClass(LeadForm::class))->newInstanceWithoutConstructor();
    $this->assertSame('dhp_lead_form', $form->getBaseFormId());
    $this->assertSame('dhp_lead_form', $form->getFormId());
    $this->assertSame('dhp_lead_form', $form->forAnchor('request')->getFormId());
    $this->assertSame('dhp_lead_form__quote', $form->forAnchor('quote')->getFormId());
    $this->assertSame('dhp_lead_form__service_request', $form->forAnchor('service-request')->getFormId());
  }

}
