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

use PHPUnit\Framework\TestCase;
use Yireo\SalesBlock2\Utils\CurrentEmail as CurrentEmailOriginal;
use Yireo\SalesBlock2ByEmail\Utils\CurrentEmail as Target;

class CurrentEmailTest extends TestCase
{
    public function testDeprecatedClassExtendsOriginal()
    {
        $this->assertTrue(is_subclass_of(Target::class, CurrentEmailOriginal::class));
    }
}
