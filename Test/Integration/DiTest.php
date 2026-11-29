<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Yireo\SalesBlock2\Matcher\MatcherList;
use Yireo\SalesBlock2\Utils\CurrentEmail\Proxy as CurrentEmailProxy;
use Yireo\SalesBlock2ByEmail\Matcher\Matcher;

class DiTest extends TestCase
{
    public function testModuleIsEnabled(): void
    {
        $moduleList = Bootstrap::getObjectManager()->get(ModuleList::class);
        $this->assertTrue($moduleList->has('Yireo_SalesBlock2ByEmail'));
    }

    /**
     * @magentoAppArea frontend
     */
    public function testEmailMatcherIsRegistered(): void
    {
        $matcherList = Bootstrap::getObjectManager()->get(MatcherList::class);
        $matcher = $matcherList->getMatcherByCode('email');

        $this->assertInstanceOf(Matcher::class, $matcher);
        $this->assertArrayHasKey('email', $matcherList->getMatchers());
    }

    /**
     * @magentoAppArea frontend
     */
    public function testMatcherReceivesCurrentEmailProxy(): void
    {
        $matcher = Bootstrap::getObjectManager()->create(Matcher::class);
        $property = new ReflectionProperty(Matcher::class, 'currentEmail');

        $this->assertInstanceOf(CurrentEmailProxy::class, $property->getValue($matcher));
    }
}
