<?php

if (! function_exists('euros')) {
    /** 12 500 € — ou 12 500,50 € avec décimales. */
    function euros(float|int|string|null $amount, bool $decimals = false): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = (float) $amount;
        $d = $decimals && fmod($amount, 1.0) !== 0.0 ? 2 : 0;

        return number_format($amount, $d, ',', "\u{202F}")."\u{00A0}€";
    }
}

if (! function_exists('keuros')) {
    /** 186 k€ pour les grands montants. */
    function keuros(float|int|null $amount): string
    {
        $amount = (float) $amount;

        return $amount >= 10000 ? number_format($amount / 1000, 0, ',', "\u{202F}")."\u{00A0}k€" : euros($amount);
    }
}

if (! function_exists('pct')) {
    function pct(float|int|string|null $value): string
    {
        $v = (float) $value;

        return (fmod($v, 1.0) === 0.0 ? number_format($v, 0) : number_format($v, 1, ',', ''))."\u{00A0}%";
    }
}
