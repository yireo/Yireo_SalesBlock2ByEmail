<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Adminhtml;

use Magento\Framework\View\Element\UiComponentFactory;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class RuleFormTest extends TestCase
{
    /**
     * @magentoAppArea adminhtml
     */
    public function testFormOffersEmailMatcher(): void
    {
        $form = Bootstrap::getObjectManager()->get(UiComponentFactory::class)->create('salesblock_rule_form');

        $fieldset = $form->getChildComponents()['matching'] ?? null;
        $this->assertNotNull($fieldset, 'Fieldset "matching" not found');

        $field = $fieldset->getChildComponents()['conditions'] ?? null;
        $this->assertNotNull($field, 'Field "conditions" not found');

        $config = $field->getData('config');
        $this->assertSame('Match an email address', $config['matchers']['email'] ?? null);
    }
}
