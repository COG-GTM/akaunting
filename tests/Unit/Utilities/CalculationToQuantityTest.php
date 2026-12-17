<?php

namespace Tests\Unit\Utilities;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CalculationToQuantityTest extends TestCase
{
    public function testItAcceptsCommaDecimalQuantities(): void
    {
        $this->assertSame(1.5, calculation_to_quantity('1,5'));
    }

    public function testItThrowsForInvalidMathematicalExpressions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        calculation_to_quantity('2++2');
    }

    public function testItEvaluatesArithmeticWithPhpPrecedence(): void
    {
        $this->assertSame(21, calculation_to_quantity('3x(2+5)'));
        $this->assertSame(3.5, calculation_to_quantity('7/2'));
        $this->assertSame(2, calculation_to_quantity('6 / 3'));
        $this->assertSame(-4, calculation_to_quantity('-2**2'));
        $this->assertSame(0, calculation_to_quantity('2+-2'));
        $this->assertSame(8, calculation_to_quantity('08'));
    }

    public function testItRejectsCodeAndMalformedInput(): void
    {
        foreach (['1/0', '2--2', '1.2.3', '1 2', '(1+2', '()', '6., 3', '1/*x*/2', 'phpinfo()', str_repeat('(', 300) . '1' . str_repeat(')', 300)] as $input) {
            try {
                calculation_to_quantity($input);
                $this->fail('Expected an exception for ' . $input);
            } catch (InvalidArgumentException $e) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
