<?php

namespace App\Support;

/**
 * De vanaf-prijs van een dienst, inclusief btw.
 *
 * Rekent het bedrag exclusief btw terug en schrijft beide bedragen in de
 * notatie van het ontwerp: het euroteken zonder spatie, een punt voor de
 * duizendtallen en alleen centen als het geen heel bedrag is (€1.028,50,
 * €850, €847,11).
 *
 * Romy typt de prijs inclusief btw in het CMS, in het veld Money van de
 * strook pakketten op /diensten (App\Support\Aanbod). Haar klanten zijn
 * vooral particulieren, dus het bedrag inclusief btw is het bedrag dat
 * ze kiest; het bedrag exclusief btw volgt eruit.
 */
final readonly class Prijs
{
    public function __construct(
        public int $centsInclVat,
        public int $btwPercentage,
    ) {}

    /**
     * The price from the amount of a Money field, with the vat percentage from config/vertrouwdag.php. Null without an
     * amount.
     *
     * @param  array{cents: int, currency: string}|null  $money
     */
    public static function fromMoney(?array $money): ?self
    {
        return $money === null ? null : new self($money['cents'], (int) config('vertrouwdag.btw_percentage'));
    }

    public function inclBtw(): string
    {
        return self::formatteer($this->centsInclVat);
    }

    public function exclBtw(): string
    {
        return self::formatteer($this->centsExclVat());
    }

    /**
     * Rounded to the nearest cent: an amount Romy chose including vat seldom leaves a whole amount without it.
     */
    private function centsExclVat(): int
    {
        return (int) round($this->centsInclVat * 100 / (100 + $this->btwPercentage));
    }

    private static function formatteer(int $centen): string
    {
        $decimalen = $centen % 100 === 0 ? 0 : 2;

        return '€'.number_format($centen / 100, $decimalen, ',', '.');
    }
}
