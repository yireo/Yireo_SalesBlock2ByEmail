<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Yireo\SalesBlock2\Model\ResourceModel\Rule\CollectionFactory;

/**
 * @magentoAppArea adminhtml
 * @magentoDbIsolation enabled
 */
class SaveControllerTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_SalesBlock2::rules';
        $this->uri = 'backend/salesblock/rule/save';
        $this->httpMethod = HttpRequest::METHOD_POST;
    }

    public function testPostSavesRuleWithEmailCondition(): void
    {
        $this->post('Email rule', '@blocked.example');

        $this->assertRedirect($this->stringContains('salesblock/rule/index'));
        $this->assertSame(1, $this->countRulesWithLabel('Email rule'));

        $collection = $this->_objectManager->get(CollectionFactory::class)->create();
        $collection->addFieldToFilter('label', 'Email rule');
        $conditions = $collection->getFirstItem()->getConditions();
        $this->assertSame([['name' => 'email', 'value' => '@blocked.example']], $conditions);
    }

    public function testPostWithInvalidEmailPatternIsRejected(): void
    {
        $this->post('Invalid email rule', '*@*');

        $this->assertRedirect($this->stringContains('salesblock/rule/form'));
        $this->assertSame(0, $this->countRulesWithLabel('Invalid email rule'));
        $this->assertSessionMessages(
            $this->callback(function (array $messages): bool {
                foreach ($messages as $message) {
                    if (str_contains((string)$message, 'would match every email address')) {
                        return true;
                    }
                }

                return false;
            }),
            MessageInterface::TYPE_ERROR
        );
    }

    private function post(string $label, string $pattern): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue([
            'form_key' => $this->_objectManager->get(FormKey::class)->getFormKey(),
            'label' => $label,
            'conditions' => json_encode([['name' => 'email', 'value' => $pattern]]),
            'status' => '1',
        ]);
        $this->dispatch($this->uri);
    }

    private function countRulesWithLabel(string $label): int
    {
        $collection = $this->_objectManager->get(CollectionFactory::class)->create();
        $collection->addFieldToFilter('label', $label);
        return $collection->getSize();
    }
}
