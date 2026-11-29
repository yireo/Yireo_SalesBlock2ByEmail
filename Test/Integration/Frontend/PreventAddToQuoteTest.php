<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Frontend;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Exception\RuleMatchedException;
use Yireo\SalesBlock2\Helper\Rule as RuleHelper;
use Yireo\SalesBlock2\Model\Rule\Service as RuleService;
use Yireo\SalesBlock2\Plugin\PreventAddToQuote;
use Yireo\SalesBlock2\Test\Integration\RuleProvider;

class PreventAddToQuoteTest extends TestCase
{
    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testLoggedInCustomerWithBlockedDomainCannotAddProduct(): void
    {
        $this->loginCustomer();
        $this->createRule('@example.com');

        $this->expectException(RuleMatchedException::class);
        $this->expectExceptionMessage('Matched email with @example.com');
        $this->addProduct();
    }

    /**
     * @magentoAppArea frontend
     * @magentoAppIsolation enabled
     * @magentoDbIsolation enabled
     * @magentoDataFixture Magento/Customer/_files/customer.php
     * @magentoDataFixture Magento/Catalog/_files/product_simple.php
     * @magentoConfigFixture current_store salesblock/settings/enabled 1
     */
    public function testLoggedInCustomerWithOtherDomainCanAddProduct(): void
    {
        $this->loginCustomer();
        $this->createRule('@blocked.example');

        $result = $this->addProduct();
        $this->assertSame('simple', $result[0]->getSku());
    }

    private function loginCustomer(): void
    {
        $customerSession = Bootstrap::getObjectManager()->get(CustomerSession::class);
        $customerSession->loginById(1);
        $this->assertSame('customer@example.com', $customerSession->getCustomer()->getEmail());
    }

    private function createRule(string $pattern): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(RuleProvider::class)->createRule('email', $pattern, true);
        $objectManager->removeSharedInstance(RuleService::class);
        $objectManager->removeSharedInstance(RuleHelper::class);
    }

    private function addProduct(): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $product = $objectManager->get(ProductRepositoryInterface::class)->get('simple');
        $quote = $objectManager->create(Quote::class);

        return $objectManager->get(PreventAddToQuote::class)->beforeAddProduct($quote, $product);
    }
}
