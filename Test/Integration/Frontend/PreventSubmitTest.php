<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Frontend;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\Message\MessageInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\QuoteFactory;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Model\Rule\Service as RuleService;
use Yireo\SalesBlock2\Observer\PreventSubmit;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;

class PreventSubmitTest extends TestCase
{
    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Checkout/_files/quote_with_simple_product_saved.php
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testSubmitOfGuestQuoteWithBlockedEmailIsPrevented(): void
    {
        $this->prepareQuote('Guest+Checkout@Blocked.Example');
        $this->createRule('@blocked.example');

        try {
            $this->dispatchSubmitBefore();
            $this->fail('Expected the checkout submit to be prevented');
        } catch (LocalizedException $exception) {
            $this->assertSame('Matched email with @blocked.example', $exception->getMessage());
        }

        $messages = Bootstrap::getObjectManager()->get(MessageManager::class)->getMessages();
        $this->assertSame(1, $messages->getCountByType(MessageInterface::TYPE_WARNING));
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Checkout/_files/quote_with_simple_product_saved.php
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testSubmitOfGuestQuoteWithOtherEmailIsAllowed(): void
    {
        $this->prepareQuote('guest@notblocked.example');
        $this->createRule('@blocked.example');

        $this->dispatchSubmitBefore();

        $messages = Bootstrap::getObjectManager()->get(MessageManager::class)->getMessages();
        $this->assertSame(0, $messages->getCount());
    }

    private function prepareQuote(string $email): void
    {
        $objectManager = Bootstrap::getObjectManager();

        /** @var Quote $quote */
        $quote = $objectManager->get(QuoteFactory::class)->create()
            ->load('test_order_with_simple_product_without_address', 'reserved_order_id');
        $this->assertNotEmpty($quote->getId());

        $quote->setCustomerEmail($email);
        $quote->setCustomerIsGuest(true);
        $objectManager->get(CartRepositoryInterface::class)->save($quote);
        $objectManager->get(CheckoutSession::class)->setQuoteId($quote->getId());
    }

    private function createRule(string $pattern): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(RuleProvider::class)->createRule('email', $pattern, true);
        $objectManager->removeSharedInstance(RuleService::class);
        $objectManager->removeSharedInstance(RuleHelper::class);
    }

    private function dispatchSubmitBefore(): void
    {
        $event = new Event(['name' => 'checkout_submit_before']);
        Bootstrap::getObjectManager()->get(PreventSubmit::class)->execute(new Observer(['event' => $event]));
    }
}
