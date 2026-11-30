<?php declare(strict_types=1);
/**
 * Yireo SalesBlock2ByEmail for Magento
 *
 * @package     Yireo_SalesBlock2ByEmail
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2018 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2ByEmail\Test\Unit\Utils;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2ByEmail\Utils\EmailNormalizer as Target;

class EmailNormalizerTest extends TestCase
{
    #[DataProvider('getEmails')]
    public function testNormalizeEmail(string $email, string $expected)
    {
        $this->assertSame($expected, (new Target())->normalizeEmail($email));
    }

    public static function getEmails(): array
    {
        return [
            'already normalized' => ['john@example.org', 'john@example.org'],
            'case' => ['John@Example.ORG', 'john@example.org'],
            'whitespace' => [" \tjohn@example.org\n", 'john@example.org'],
            'trailing dot' => ['john@example.org.', 'john@example.org'],
            'plus tag' => ['john+shop@example.org', 'john@example.org'],
            'multiple plus tags' => ['john+a+b@example.org', 'john@example.org'],
            'dots outside gmail' => ['j.ohn@example.org', 'j.ohn@example.org'],
            'gmail dots' => ['j.o.h.n@gmail.com', 'john@gmail.com'],
            'gmail dots and plus tag' => ['j.o.h.n+shop@gmail.com', 'john@gmail.com'],
            'googlemail' => ['John@GoogleMail.com', 'john@gmail.com'],
            'idn domain' => ['info@Bücher.de', 'info@xn--bcher-kva.de'],
            'last @ is the separator' => ['a@b@Example.org', 'a@b@example.org'],
            'no @' => ['Example.ORG.', 'example.org'],
            'empty' => ['', ''],
        ];
    }

    #[DataProvider('getDomains')]
    public function testNormalizeDomain(string $domain, string $expected)
    {
        $this->assertSame($expected, (new Target())->normalizeDomain($domain));
    }

    public static function getDomains(): array
    {
        return [
            'empty' => ['', ''],
            'whitespace only' => ['   ', ''],
            'ascii' => ['Example.ORG', 'example.org'],
            'trailing dot' => ['example.org.', 'example.org'],
            'whitespace' => [' example.org ', 'example.org'],
            'idn' => ['bücher.de', 'xn--bcher-kva.de'],
            'idn uppercase' => ['BÜCHER.de', 'xn--bcher-kva.de'],
            'punycode stays' => ['xn--bcher-kva.de', 'xn--bcher-kva.de'],
        ];
    }

    #[DataProvider('getWildcardPatterns')]
    public function testNormalizeWildcardPattern(string $pattern, string $expected)
    {
        $this->assertSame($expected, (new Target())->normalizeWildcardPattern($pattern));
    }

    public static function getWildcardPatterns(): array
    {
        return [
            'case and whitespace' => [' Spam*@Example.ORG ', 'spam*@example.org'],
            'no @' => ['Spam*', 'spam*'],
            'wildcard domain' => ['spam*@*', 'spam*@*'],
            'plus tag' => ['john+*@example.org', 'john@example.org'],
            'gmail dots' => ['j.ohn*@gmail.com', 'john*@gmail.com'],
            'googlemail' => ['*@googlemail.com', '*@gmail.com'],
            'trailing dot' => ['*@example.org.', '*@example.org'],
            'idn domain' => ['*@bücher.de', '*@xn--bcher-kva.de'],
            'idn label next to wildcard' => ['*@*.bücher.de', '*@*.xn--bcher-kva.de'],
        ];
    }

    #[DataProvider('getEmailDomains')]
    public function testGetDomain(string $email, string $expected)
    {
        $this->assertSame($expected, (new Target())->getDomain($email));
    }

    public static function getEmailDomains(): array
    {
        return [
            'address' => ['john@example.org', 'example.org'],
            'no @' => ['example.org', ''],
            'multiple @' => ['a@b@example.org', 'example.org'],
            'trailing @' => ['john@', ''],
        ];
    }
}
