<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Adminhtml;

use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * @magentoAppArea adminhtml
 */
class RuleFormTest extends AbstractBackendController
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resource = 'Yireo_SalesBlock2::rules';
        $this->uri = 'backend/salesblock/rule/form';
    }

    public function testFormOffersEmailMatcher(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('"matchers":{', $body);
        $this->assertStringContainsString('"email":"Match an email address"', $body);
    }
}
