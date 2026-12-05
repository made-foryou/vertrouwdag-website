<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns the price of every package in a strip pakketten from the text an editor typed, in whole euros excluding vat,
 * into the amount including vat that a Money field stores: {"cents": 102850, "currency": "EUR"}. From now on Romy
 * types the price including vat, because her clients are mostly private persons.
 *
 * Without it the Money field would read a stored "850" as € 850 including vat: 21% less than the site showed. The
 * amount is the whole euros times 100 plus the vat percentage of the site, in cents, which is exactly the price the
 * site showed including vat, so no price on the site changes. A text the site could not read as whole euros (a price
 * on request, cents, zero) showed no price and becomes none, because the Money field would read some of them, such as
 * 850,50, as an amount.
 *
 * It changes every strip pakketten wherever the cms keeps whole strips: the published and the draft strips of every
 * page, also a deleted one that can still be restored, and the strips and removed strips of every version, so that
 * restoring a version brings back a price including vat. It writes through the query builder, so no model events
 * fire and no page looks edited (updated_at). It only touches a price that is no amount yet, so it can run again.
 */
return new class extends Migration
{
    private const string STRIP_TYPE = 'pakketten';

    public function up(): void
    {
        DB::transaction(fn () => $this->rewrite($this->toAmountInclVat(...)));
    }

    /**
     * Puts every amount back as the whole euros excluding vat, as text. An amount typed including vat after the
     * migration seldom leaves whole euros, so it is rounded: the old code reads whole euros only.
     */
    public function down(): void
    {
        DB::transaction(fn () => $this->rewrite($this->toWholeEurosExclVat(...)));
    }

    /**
     * @param  Closure(mixed): mixed  $convert  gives the new stored price, or the same value when it stays
     */
    private function rewrite(Closure $convert): void
    {
        foreach (DB::table('cms_pages')->select(['id', 'strips', 'draft_strips'])->orderBy('id')->get() as $page) {
            $this->update('cms_pages', $page->id, [
                'strips' => $this->convertList($page->strips, $convert),
                'draft_strips' => $this->convertList($page->draft_strips, $convert),
            ]);
        }

        foreach (DB::table('cms_page_versions')->select(['id', 'strips', 'changes'])->orderBy('id')->get() as $version) {
            $this->update('cms_page_versions', $version->id, [
                'strips' => $this->convertList($version->strips, $convert),
                'changes' => $this->convertRemoved($version->changes, $convert),
            ]);
        }
    }

    /**
     * @param  array<string, ?string>  $columns  the new json per column, or null where nothing changed
     */
    private function update(string $table, int $id, array $columns): void
    {
        $columns = array_filter($columns, fn (?string $json): bool => $json !== null);

        if ($columns !== []) {
            DB::table($table)->where('id', $id)->update($columns);
        }
    }

    /**
     * The stored list of strips with every price converted, as json, or null when no price changed. Decoded as
     * objects, so an empty object stays an object.
     *
     * @param  Closure(mixed): mixed  $convert
     */
    private function convertList(?string $json, Closure $convert): ?string
    {
        $strips = $json === null ? null : json_decode($json);

        if (! is_array($strips)) {
            return null;
        }

        $changed = false;

        foreach ($strips as $strip) {
            $changed = $this->convertStrip($strip, $convert) || $changed;
        }

        return $changed ? json_encode($strips) : null;
    }

    /**
     * The stored changes of a version with every price in a removed strip converted, as json, or null when none
     * changed.
     *
     * @param  Closure(mixed): mixed  $convert
     */
    private function convertRemoved(?string $json, Closure $convert): ?string
    {
        $changes = $json === null ? null : json_decode($json);

        if (! is_object($changes) || ! isset($changes->removed)) {
            return null;
        }

        $removed = $this->convertList(json_encode($changes->removed), $convert);

        if ($removed === null) {
            return null;
        }

        $changes->removed = json_decode($removed);

        return json_encode($changes);
    }

    /**
     * Converts the price of every package in a strip pakketten in place, and says whether one changed.
     *
     * @param  Closure(mixed): mixed  $convert
     */
    private function convertStrip(mixed $strip, Closure $convert): bool
    {
        if (! is_object($strip) || ($strip->type ?? null) !== self::STRIP_TYPE || ! is_array($strip->values->diensten ?? null)) {
            return false;
        }

        $changed = false;

        foreach ($strip->values->diensten as $package) {
            if (! is_object($package) || ! property_exists($package, 'prijs')) {
                continue;
            }

            $price = $convert($package->prijs);

            if ($price !== $package->prijs) {
                $package->prijs = $price;
                $changed = true;
            }
        }

        return $changed;
    }

    private function toAmountInclVat(mixed $price): mixed
    {
        if (is_object($price)) {
            return $price;
        }

        $euros = is_string($price) ? $this->wholeEuros($price) : null;

        return $euros === null ? null : (object) ['cents' => $euros * (100 + $this->vatPercentage()), 'currency' => 'EUR'];
    }

    private function toWholeEurosExclVat(mixed $price): mixed
    {
        if (! is_object($price) || ! is_int($price->cents ?? null)) {
            return $price;
        }

        return (string) (int) round($price->cents / (100 + $this->vatPercentage()));
    }

    /**
     * Whole euros as an editor typed them: 850, 1.850, € 1850, 1850,- or 1.850,00. Null for an empty text, cents,
     * zero or anything else than an amount, as the site read them before.
     */
    private function wholeEuros(string $text): ?int
    {
        $amount = preg_replace(['/\s+/u', '/^€/u', '/,(?:-|00)$/'], '', $text);

        if (! is_string($amount) || preg_match('/^(?:\d{1,3}(?:\.\d{3}){1,2}|\d{1,7})$/', $amount) !== 1) {
            return null;
        }

        $euros = (int) str_replace('.', '', $amount);

        return $euros > 0 ? $euros : null;
    }

    private function vatPercentage(): int
    {
        return (int) config('vertrouwdag.btw_percentage');
    }
};
