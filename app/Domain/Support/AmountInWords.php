<?php

namespace App\Domain\Support;

/**
 * Valor por extenso em português para recibos e fechamento de caixa.
 * Entrada em centavos; saída como "cento e vinte e três reais e
 * quarenta e cinco centavos".
 */
final class AmountInWords
{
    /** @var array<int, string> */
    private const UNITS = [
        0 => 'zero', 1 => 'um', 2 => 'dois', 3 => 'três', 4 => 'quatro',
        5 => 'cinco', 6 => 'seis', 7 => 'sete', 8 => 'oito', 9 => 'nove',
        10 => 'dez', 11 => 'onze', 12 => 'doze', 13 => 'treze', 14 => 'quatorze',
        15 => 'quinze', 16 => 'dezesseis', 17 => 'dezessete', 18 => 'dezoito', 19 => 'dezenove',
    ];

    /** @var array<int, string> */
    private const TENS = [
        2 => 'vinte', 3 => 'trinta', 4 => 'quarenta', 5 => 'cinquenta',
        6 => 'sessenta', 7 => 'setenta', 8 => 'oitenta', 9 => 'noventa',
    ];

    /** @var array<int, string> */
    private const HUNDREDS = [
        1 => 'cento', 2 => 'duzentos', 3 => 'trezentos', 4 => 'quatrocentos',
        5 => 'quinhentos', 6 => 'seiscentos', 7 => 'setecentos',
        8 => 'oitocentos', 9 => 'novecentos',
    ];

    public static function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $reais = intdiv($abs, 100);
        $centavos = $abs % 100;

        $parts = [];
        if ($reais > 0 || $centavos === 0) {
            $suffix = $reais === 1 ? ' real' : ($reais >= 1_000_000 && $reais % 1_000_000 === 0 ? ' de reais' : ' reais');
            $parts[] = self::number($reais).$suffix;
        }
        if ($centavos > 0) {
            $parts[] = self::number($centavos).($centavos === 1 ? ' centavo' : ' centavos');
        }

        return ($negative ? 'menos ' : '').implode(' e ', $parts);
    }

    private static function number(int $value): string
    {
        if ($value === 0) {
            return self::UNITS[0];
        }

        $scales = [
            [1_000_000_000, 'bilhão', 'bilhões'],
            [1_000_000, 'milhão', 'milhões'],
            [1_000, 'mil', 'mil'],
        ];

        $parts = [];
        $rest = $value;
        foreach ($scales as [$factor, $singular, $plural]) {
            $group = intdiv($rest, $factor);
            if ($group > 0) {
                $parts[] = ($factor === 1_000 && $group === 1)
                    ? 'mil'
                    : self::underThousand($group).' '.($group === 1 ? $singular : $plural);
                $rest %= $factor;
            }
        }
        if ($rest > 0) {
            $parts[] = self::underThousand($rest);
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        $last = array_pop($parts);

        // "mil e cem" / "um milhão e duzentos mil": o último grupo liga com
        // "e" quando é menor que cem ou centena redonda; senão, vírgula.
        $joiner = ($rest > 0 && ($rest < 100 || $rest % 100 === 0)) ? ' e ' : ', ';

        return implode(', ', $parts).$joiner.$last;
    }

    private static function underThousand(int $value): string
    {
        if ($value === 100) {
            return 'cem';
        }

        $parts = [];
        $hundreds = intdiv($value, 100);
        $rest = $value % 100;
        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }
        if ($rest >= 20) {
            $tens = self::TENS[intdiv($rest, 10)];
            $unit = $rest % 10;
            $parts[] = $unit > 0 ? $tens.' e '.self::UNITS[$unit] : $tens;
        } elseif ($rest > 0) {
            $parts[] = self::UNITS[$rest];
        }

        return implode(' e ', $parts);
    }
}
