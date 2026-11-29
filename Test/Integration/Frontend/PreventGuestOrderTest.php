<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Frontend;

use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Observer\PreventSaveOrder;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;

class PreventGuestOrderTest extends TestCase
{
    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testGuestOrderWithBlockedEmailIsPrevented(): void
    {
        $this->enableWithRule('@blocked.example');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Matched email with @blocked.example');
        $this->dispatchOrderSaveBefore('Guest+Shop@Blocked.Example');
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testGuestOrderWithOtherEmailIsAllowed(): void
    {
        $this->enableWithRule('@blocked.example');

        $this->dispatchOrderSaveBefore('guest@notblocked.example');
        $this->addToAssertionCount(1);
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @dataProvider getNormalizedEmails
     */
    public function testGuestOrderWithNormalizedBlockedEmailIsPrevented(string $pattern, string $email): void
    {
        $this->enableWithRule($pattern);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Matched email with ' . $pattern);
        $this->dispatchOrderSaveBefore($email);
    }

    public static function getNormalizedEmails(): array
    {
        return [
            'plus tag' => ['john@blocked.example', 'john+shop@blocked.example'],
            'gmail dots' => ['john@gmail.com', 'j.o.h.n@googlemail.com'],
            'subdomain' => ['blocked.example', 'john@mail.blocked.example'],
            'wildcard' => ['spam*@*', 'spam123@example.org'],
        ];
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testGuestOrderWithDisabledRuleIsAllowed(): void
    {
        $this->enableWithRule('@blocked.example', false);

        $this->dispatchOrderSaveBefore('guest@blocked.example');
        $this->addToAssertionCount(1);
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoConfigFixture default/salesblock/settings/enabled 0
     * @magentoConfigFixture current_store salesblock/settings/enabled 0
     */
    public function testGuestOrderIsAllowedWhenSalesBlockIsDisabled(): void
    {
        Bootstrap::getObjectManager()->get(RuleProvider::class)->createRule('email', '@blocked.example', true);

        $this->dispatchOrderSaveBefore('guest@blocked.example');
        $this->addToAssertionCount(1);
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     */
    public function testExistingOrderIsNotChecked(): void
    {
        $this->enableWithRule('@blocked.example');

        $this->dispatchOrderSaveBefore('guest@blocked.example', 42);
        $this->addToAssertionCount(1);
    }

    private function enableWithRule(string $pattern, bool $enabled = true): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(MutableScopeConfigInterface::class)->setValue('salesblock/settings/enabled', 1);
        $objectManager->get(RuleProvider::class)->createRule('email', $pattern, $enabled);
    }

    private function dispatchOrderSaveBefore(string $email, ?int $orderId = null): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $order = $objectManager->create(Order::class);
        $order->setCustomerEmail($email);
        $order->setCustomerIsGuest(true);
        if ($orderId !== null) {
            $order->setId($orderId);
        }

        $event = new Event(['name' => 'sales_order_save_before', 'order' => $order]);
        $objectManager->get(PreventSaveOrder::class)->execute(new Observer(['event' => $event]));
    }
}
