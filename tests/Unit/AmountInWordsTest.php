<?php

namespace Tests\Unit;

use App\Domain\Support\AmountInWords;
use PHPUnit\Framework\TestCase;

class AmountInWordsTest extends TestCase
{
    public function test_zero_and_cents_only(): void
    {
        $this->assertSame('zero reais', AmountInWords::fromCents(0));
        $this->assertSame('um centavo', AmountInWords::fromCents(1));
        $this->assertSame('quarenta e cinco centavos', AmountInWords::fromCents(45));
    }

    public function test_reais_and_centavos(): void
    {
        $this->assertSame('um real', AmountInWords::fromCents(100));
        $this->assertSame('dez reais e cinquenta centavos', AmountInWords::fromCents(1050));
        $this->assertSame(
            'cento e vinte e três reais e quarenta e cinco centavos',
            AmountInWords::fromCents(12345),
        );
        $this->assertSame('cem reais', AmountInWords::fromCents(10000));
    }

    public function test_thousands_and_millions(): void
    {
        $this->assertSame('mil reais', AmountInWords::fromCents(100000));
        $this->assertSame('mil e cem reais', AmountInWords::fromCents(110000));
        $this->assertSame('dois mil, trezentos e quarenta e cinco reais', AmountInWords::fromCents(234500));
        $this->assertSame('um milhão de reais', AmountInWords::fromCents(100000000));
    }

    public function test_negative_difference(): void
    {
        $this->assertSame('menos cinco reais', AmountInWords::fromCents(-500));
    }
}
