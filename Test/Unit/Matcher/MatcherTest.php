<?php declare(strict_types=1);
/**
 * Yireo SalesBlock2ByEmail for Magento
 *
 * @package     Yireo_SalesBlock2ByEmail
 * @author      Yireo (https://www.yireo.com/)
 * @copyright   Copyright 2018 Yireo (https://www.yireo.com/)
 * @license     Open Source License (OSL v3)
 */

namespace Yireo\SalesBlock2ByEmail\Test\Unit\Matcher;

use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2ByEmail\Test\Unit\DataProvider\EmailPatterns;
use Yireo\SalesBlock2\Exception\NoMatchException;
use Yireo\SalesBlock2\Helper\Data;
use Yireo\SalesBlock2\RuleMatch\RuleMatch;
use Yireo\SalesBlock2ByEmail\Matcher\Matcher as Target;
use Yireo\SalesBlock2\Utils\CurrentEmail;
use Yireo\SalesBlock2ByEmail\Utils\EmailMatcher;

class MatcherTest extends TestCase
{
    /**
     * @var string
     */
    private $currentEmailValue = '';
    
    /**
     * @var string
     */
    private $currentMatchPattern = '';
    
    /**
     * Test the code that is used in the rules conditions
     */
    public function testGetCode()
    {
        $target = $this->getTargetObject();
        $this->assertSame($target->getCode(), 'email');
    }
    
    /**
     * Test whether the name makes sense
     */
    public function testGetName()
    {
        $target = $this->getTargetObject();
        $this->assertNotEmpty($target->getName());
    }
    
    /**
     * Test whether the description makes sense
     */
    public function testGetDescription()
    {
        $target = $this->getTargetObject();
        $this->assertNotEmpty($target->getDescription());
    }
    
    /**
     * Test whether basic matching of email addresses works
     *
     * @param string $emailValue
     * @param string $matchPattern
     * @param bool $expectedReturnValue
     * @throws NoMatchException
     */
    #[DataProviderExternal(EmailPatterns::class, 'getData')]
    public function testMatch(string $emailValue, string $matchPattern, bool $expectedReturnValue)
    {
        $this->currentEmailValue = $emailValue;
        $this->currentMatchPattern = $matchPattern;
        
        $target = $this->getTargetObject();
        
        if ($expectedReturnValue === true) {
            $currentValue = $this->getCurrentEmailMock()->getValue();
            $message = sprintf('Comparing "%s" with "%s"', $currentValue, $matchPattern);
            $this->assertInstanceOf(RuleMatch::class, $target->match($matchPattern), $message);
        } else {
            $this->expectException(NoMatchException::class);
            $target->match($matchPattern);
        }
    }
    
    public function testMatchMessageAndVariables()
    {
        $this->currentEmailValue = "john@example.org";
        $this->currentMatchPattern = '@example.org';

        $match = $this->getTargetObject()->match('@example.org');
        $this->assertStringContainsString('@example.org', $this->getMessage($match));
    }

    #[DataProvider('getInvalidPatterns')]
    public function testValidateRejectsInvalidPatterns(string $pattern)
    {
        $this->currentMatchPattern = $pattern;
        $this->expectException(LocalizedException::class);
        $this->getTargetObject()->validate($pattern);
    }

    public static function getInvalidPatterns(): array
    {
        return [
            ['^info'],
            ['@example.org$'],
            ['<img src=x>'],
            ['"quoted"@example.org'],
            ['foo(bar)'],
            ['a@b@c'],
            ['*a*b*c*d'],
            ['*'],
            ['*@*'],
            [str_repeat('a', 250) . '@example.org'],
        ];
    }

    #[DataProvider('getValidPatterns')]
    public function testValidateAcceptsValidPatterns(string $pattern)
    {
        $this->currentMatchPattern = $pattern;
        $this->getTargetObject()->validate($pattern);
        $this->addToAssertionCount(1);
    }

    public static function getValidPatterns(): array
    {
        return [
            ['john@example.org'],
            ['@example.org'],
            ['example.org'],
            ['*@example.org'],
            ['spam*@*'],
            ['@bücher.de'],
        ];
    }

    public function testValidateRejectsEmptyValue()
    {
        $helper = $this->createMock(Data::class);
        $helper->method('stringToArray')->willReturn([]);
        $target = new Target($this->getCurrentEmailMock(), new EmailMatcher(), $helper);

        $this->expectException(LocalizedException::class);
        $target->validate('');
    }

    public function testMatchSetsTrimmedEmailAsVariable()
    {
        $this->currentEmailValue = " John@Example.org \n";
        $this->currentMatchPattern = '@example.org';

        $match = $this->getTargetObject()->match('@example.org');
        $this->assertSame(['email' => 'John@Example.org'], $this->getProperty($match, 'variables'));
    }

    public function testMatchUsesFirstMatchingPatternOfList()
    {
        $this->currentEmailValue = 'john@example.org';
        $target = $this->getTargetObjectWithPatterns(['@other.org', 'nobody@example.org', '@example.org']);

        $match = $target->match('@other.org, nobody@example.org, @example.org');
        $this->assertSame('Matched email with @example.org', $this->getMessage($match));
    }

    public function testMatchWithoutAnyMatchingPatternOfList()
    {
        $this->currentEmailValue = 'john@example.org';
        $target = $this->getTargetObjectWithPatterns(['@other.org', 'nobody@example.org']);

        $this->expectException(NoMatchException::class);
        $target->match('@other.org, nobody@example.org');
    }

    #[DataProvider('getEmptyEmails')]
    public function testMatchWithoutCurrentEmail(string $email)
    {
        $this->currentEmailValue = $email;
        $this->currentMatchPattern = '*@*.org';

        $this->expectException(NoMatchException::class);
        $this->getTargetObject()->match('*@*.org');
    }

    public static function getEmptyEmails(): array
    {
        return [[''], ['   '], ["\t\n"]];
    }

    public function testValidateRejectsListWithOneInvalidPattern()
    {
        $target = $this->getTargetObjectWithPatterns(['john@example.org', '*@*', '@example.org']);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Email pattern "*@*" would match every email address');
        $target->validate('john@example.org, *@*, @example.org');
    }

    public function testValidateAcceptsListOfValidPatterns()
    {
        $target = $this->getTargetObjectWithPatterns(['john@example.org', '*@example.org', 'example.net']);
        $target->validate('john@example.org, *@example.org, example.net');
        $this->addToAssertionCount(1);
    }

    #[DataProvider('getPatternBoundaries')]
    public function testValidateBoundaries(string $pattern, bool $valid)
    {
        $this->currentMatchPattern = $pattern;
        if (!$valid) {
            $this->expectException(LocalizedException::class);
        }

        $this->getTargetObject()->validate($pattern);
        $this->addToAssertionCount(1);
    }

    public static function getPatternBoundaries(): array
    {
        return [
            '254 characters' => [str_repeat('a', 242) . '@example.org', true],
            '255 characters' => [str_repeat('a', 243) . '@example.org', false],
            '3 wildcards' => ['*a*@*.org', true],
            '4 wildcards' => ['*a*@*.*', false],
        ];
    }

    #[DataProvider('getValidationMessages')]
    public function testValidateMessageContainsPattern(string $pattern, string $message)
    {
        $this->currentMatchPattern = $pattern;
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage($message);
        $this->getTargetObject()->validate($pattern);
    }

    public static function getValidationMessages(): array
    {
        return [
            ['^info', 'Email pattern "^info" contains unsupported characters'],
            ['a@b@c', 'Email pattern "a@b@c" contains more than one @'],
            ['*a*b*c*d', 'Email pattern "*a*b*c*d" contains too many wildcards'],
            ['*.*', 'Email pattern "*.*" would match every email address'],
        ];
    }

    private function getMessage(RuleMatch $match): string
    {
        return (string)$this->getProperty($match, 'message');
    }

    private function getProperty(RuleMatch $match, string $name)
    {
        $reflection = new \ReflectionProperty(RuleMatch::class, $name);
        return $reflection->getValue($match);
    }

    private function getTargetObjectWithPatterns(array $patterns): Target
    {
        $helper = $this->createMock(Data::class);
        $helper->method('stringToArray')->willReturn($patterns);

        return new Target($this->getCurrentEmailMock(), new EmailMatcher(), $helper);
    }

    /**
     * @return Target
     */
    protected function getTargetObject(): Target
    {
        $currentEmail = $this->getCurrentEmailMock();
        $helper = $this->getHelperMock();
        $emailMatcher = new EmailMatcher();
        
        $target = new Target($currentEmail, $emailMatcher, $helper);
        
        return $target;
    }
    
    /**
     * @return CurrentEmail
     */
    protected function getCurrentEmailMock(): CurrentEmail
    {
        $currentEmail = $this->createMock(
            CurrentEmail::class
        );
        
        $currentEmail->expects($this->any())
            ->method('getValue')
            ->willReturn($this->currentEmailValue);
        
        return $currentEmail;
    }
    
    /**
     * @return Data
     */
    protected function getHelperMock(): Data
    {
        $helper = $this->createMock(Data::class);
        
        $helper
            ->method('stringToArray')
            ->willReturn([$this->currentMatchPattern]);
        
        return $helper;
    }
}
