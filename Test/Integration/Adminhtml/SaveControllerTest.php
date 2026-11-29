<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Adminhtml;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Controller\Adminhtml\Rule\Save;
use Yireo\SalesBlock2\Model\ResourceModel\Rule\CollectionFactory;

class SaveControllerTest extends TestCase
{
    /**
     * @magentoAppArea adminhtml
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testSaveRuleWithEmailCondition(): void
    {
        $this->save('Email rule', '@blocked.example');

        $rules = $this->getRulesWithLabel('Email rule');
        $this->assertCount(1, $rules);
        $this->assertSame([['name' => 'email', 'value' => '@blocked.example']], reset($rules)->getConditions());
        $this->assertSame(1, $this->getMessages()->getCountByType(MessageInterface::TYPE_SUCCESS));
    }

    /**
     * @magentoAppArea adminhtml
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testSaveRuleWithInvalidEmailPatternIsRejected(): void
    {
        $this->save('Invalid email rule', '*@*');

        $this->assertCount(0, $this->getRulesWithLabel('Invalid email rule'));

        $errors = $this->getMessages()->getErrors();
        $this->assertCount(1, $errors);
        $this->assertSame('Email pattern "*@*" would match every email address', $errors[0]->getText());
    }

    private function save(string $label, string $pattern): void
    {
        $objectManager = Bootstrap::getObjectManager();

        /** @var HttpRequest $request */
        $request = $objectManager->get(RequestInterface::class);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setPostValue([
            'label' => $label,
            'conditions' => json_encode([['name' => 'email', 'value' => $pattern]]),
            'status' => '1',
        ]);

        $objectManager->create(Save::class)->execute();
    }

    private function getRulesWithLabel(string $label): array
    {
        $collection = Bootstrap::getObjectManager()->get(CollectionFactory::class)->create();
        $collection->addFieldToFilter('label', $label);
        return $collection->getItems();
    }

    private function getMessages()
    {
        return Bootstrap::getObjectManager()->get(MessageManager::class)->getMessages();
    }
}
