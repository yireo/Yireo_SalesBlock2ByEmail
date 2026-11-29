<?php declare(strict_types=1);

namespace Yireo\SalesBlock2ByEmail\Test\Integration\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Model\Rule\ConditionsValidator;

class ConditionsValidatorTest extends TestCase
{
    #[DataProvider('getValidValues')]
    public function testValidEmailConditionIsAccepted(string $value): void
    {
        $conditions = json_encode([['name' => 'email', 'value' => $value]]);

        $result = $this->getConditionsValidator()->validate($conditions);
        $this->assertSame([['name' => 'email', 'value' => $value]], json_decode($result, true));
    }

    public static function getValidValues(): array
    {
        return [
            ['john@example.org'],
            ['@example.org'],
            ['example.org'],
            ['spam*@*'],
            ["john@example.org\n@example.net"],
        ];
    }

    #[DataProvider('getInvalidValues')]
    public function testInvalidEmailConditionIsRejected(string $value): void
    {
        $conditions = json_encode([['name' => 'email', 'value' => $value]]);

        $this->expectException(LocalizedException::class);
        $this->getConditionsValidator()->validate($conditions);
    }

    public static function getInvalidValues(): array
    {
        return [
            [''],
            ['*@*'],
            ['^info'],
            ['a@b@c'],
            ['<script>@example.org'],
            ['john@example.org, *'],
        ];
    }

    private function getConditionsValidator(): ConditionsValidator
    {
        return Bootstrap::getObjectManager()->get(ConditionsValidator::class);
    }
}
