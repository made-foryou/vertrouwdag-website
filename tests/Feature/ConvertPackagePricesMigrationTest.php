<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageVersion;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * The migration that turns the package prices excluding vat into amounts including vat (2026-12-05).
 */
function convertPackagePricesMigration(): Migration
{
    return require database_path('migrations/2026_12_05_131205_convert_package_prices_to_incl_vat.php');
}

/**
 * A strip of packages as the cms stored it before the migration: every price the text an editor typed, excluding vat.
 *
 * @param  array<string, mixed>  $prices  the stored price per service (dag, partial, full)
 * @return array{id: string, type: string, visible: bool, values: array<string, mixed>}
 */
function packagesStripWithPrices(array $prices): array
{
    $titles = ['dag' => 'De Dag in handen', 'partial' => 'Hand in hand', 'full' => 'Helemaal in handen'];
    $packages = [];

    foreach ($prices as $service => $price) {
        $packages[] = ['id' => (string) Str::uuid(), 'dienst' => $service, 'soort' => ucfirst($service), 'titel' => $titles[$service], 'omschrijving' => '<p>Voor stellen.</p>', 'prijs' => $price];
    }

    return ['id' => (string) Str::uuid(), 'type' => 'pakketten', 'visible' => true, 'values' => ['kop' => ['text' => 'Welke map?', 'tag' => 'h2'], 'diensten' => $packages]];
}

/**
 * The strip with the prices the migration should leave in it.
 *
 * @param  array{id: string, type: string, visible: bool, values: array<string, mixed>}  $strip
 * @param  array<string, mixed>  $prices
 * @return array{id: string, type: string, visible: bool, values: array<string, mixed>}
 */
function packagesStripWithConvertedPrices(array $strip, array $prices): array
{
    $strip['values']['diensten'] = array_map(fn (array $package): array => [...$package, 'prijs' => $prices[$package['dienst']]], $strip['values']['diensten']);

    return $strip;
}

/**
 * Every column the migration may write, decoded, to compare before and after.
 *
 * @return array<string, mixed>
 */
function storedPackagePrices(): array
{
    $decode = fn (?string $json): mixed => $json === null ? null : json_decode($json, true);

    return [
        'pages' => DB::table('cms_pages')->orderBy('id')->get(['id', 'strips', 'draft_strips', 'updated_at'])
            ->map(fn (object $page): array => ['id' => $page->id, 'strips' => $decode($page->strips), 'draft' => $decode($page->draft_strips), 'updated_at' => $page->updated_at])->all(),
        'versions' => DB::table('cms_page_versions')->orderBy('id')->get(['id', 'strips', 'changes'])
            ->map(fn (object $version): array => ['id' => $version->id, 'strips' => $decode($version->strips), 'changes' => $decode($version->changes)])->all(),
    ];
}

/**
 * @return array{cents: int, currency: string}
 */
function euros(int $cents): array
{
    return ['cents' => $cents, 'currency' => 'EUR'];
}

test('every package price becomes its amount including vat, wherever the cms keeps a strip of packages', function () {
    $published = packagesStripWithPrices(['dag' => '850', 'partial' => '1850', 'full' => '3500']);
    $draft = packagesStripWithPrices(['dag' => '1000']);
    $deleted = packagesStripWithPrices(['full' => '3000']);
    $versioned = packagesStripWithPrices(['partial' => '2000']);
    $removed = packagesStripWithPrices(['dag' => '700']);
    $story = ['id' => (string) Str::uuid(), 'type' => 'verhaal', 'visible' => true, 'values' => ['prijs' => '850']];
    $page = Page::factory()->published()->at('/diensten')->withStrips([$published, $story])->withDraft([$draft, $story])->create(['updated_at' => now()->subWeek()]);
    $deletedPage = Page::factory()->published()->at('/oud')->withStrips([$deleted])->deletedAt(now()->subDay())->create();
    $version = PageVersion::factory()->for($page)->withStrips([$versioned])->create([
        'changes' => ['first' => false, 'added' => [], 'changed' => [], 'moved' => [], 'removed' => [$removed]],
    ]);
    $updatedAt = $page->fresh()->updated_at;

    convertPackagePricesMigration()->up();

    expect($page->fresh()->strips)->toEqual([packagesStripWithConvertedPrices($published, ['dag' => euros(102850), 'partial' => euros(223850), 'full' => euros(423500)]), $story])
        ->and($page->fresh()->draft_strips)->toEqual([packagesStripWithConvertedPrices($draft, ['dag' => euros(121000)]), $story])
        ->and(Page::withTrashed()->find($deletedPage->id)->strips)->toEqual([packagesStripWithConvertedPrices($deleted, ['full' => euros(363000)])])
        ->and($version->fresh()->strips)->toEqual([packagesStripWithConvertedPrices($versioned, ['partial' => euros(242000)])])
        ->and($version->fresh()->changes['removed'])->toEqual([packagesStripWithConvertedPrices($removed, ['dag' => euros(84700)])])
        ->and($page->fresh()->updated_at->equalTo($updatedAt))->toBeTrue();
});

test('a price in a notation an editor used becomes its amount including vat', function (string $typed, int $centsInclVat) {
    $strip = packagesStripWithPrices(['dag' => $typed]);
    $page = Page::factory()->published()->at('/diensten')->withStrips([$strip])->create();

    convertPackagePricesMigration()->up();

    expect($page->fresh()->strips[0]['values']['diensten'][0]['prijs'])->toBe(euros($centsInclVat));
})->with([
    'only digits' => ['1850', 223850],
    'with a dot for thousands' => ['1.850', 223850],
    'with a euro sign and a space' => ['€ 1850', 223850],
    'with a euro sign without a space' => ['€850', 102850],
    'with a dash' => ['1850,-', 223850],
    'with zero cents' => ['1.850,00', 223850],
    'with white space around it' => ['  3500 ', 423500],
    'with a non-breaking space' => ["€\u{00A0}3.500", 423500],
    'above a million' => ['1.250.000', 151250000],
]);

test('a price the site could not read becomes no price, so the page shows none, as before', function (mixed $stored) {
    $strip = packagesStripWithPrices(['dag' => $stored]);
    $page = Page::factory()->published()->at('/diensten')->withStrips([$strip])->create();

    convertPackagePricesMigration()->up();

    expect($page->fresh()->strips[0]['values']['diensten'][0]['prijs'])->toBeNull();
})->with([
    'empty' => [''],
    'nothing' => [null],
    'in words' => ['op aanvraag'],
    'with cents' => ['850,50'],
    'zero' => ['0'],
    'negative' => ['-850'],
    'a wrong dot' => ['18.50'],
    'with text after it' => ['850 euro'],
    'too large' => ['123456789'],
]);

test('the amounts including vat follow the vat percentage of the site', function () {
    config()->set('vertrouwdag.btw_percentage', 9);
    $page = Page::factory()->published()->at('/diensten')->withStrips([packagesStripWithPrices(['dag' => '850'])])->create();

    convertPackagePricesMigration()->up();

    expect($page->fresh()->strips[0]['values']['diensten'][0]['prijs'])->toBe(euros(92650));
});

test('the services page shows the same prices after the migration as before it', function () {
    Page::factory()->published()->at('/diensten')->withStrips([packagesStripWithPrices(['dag' => '850', 'partial' => '1850', 'full' => '3500'])])->create();

    convertPackagePricesMigration()->up();

    $document = documentVoor('/diensten');

    expect(tekstenVan($document->querySelectorAll('.tf__panel [data-prijs-incl]')))->toBe(['€1.028,50', '€2.238,50', '€4.235'])
        ->and(tekstenVan($document->querySelectorAll('.tf__panel [data-prijs]')))->toBe(['€850', '€1.850', '€3.500']);
});

test('the price migration changes nothing the second time', function () {
    Page::factory()->published()->at('/diensten')->withStrips([packagesStripWithPrices(['dag' => '850', 'partial' => 'op aanvraag'])])->create();
    convertPackagePricesMigration()->up();
    $once = storedPackagePrices();

    convertPackagePricesMigration()->up();

    expect(storedPackagePrices())->toEqual($once);
});

test('rolling the price migration back puts every converted price back as the whole euros excluding vat', function () {
    $page = Page::factory()->published()->at('/diensten')->withStrips([packagesStripWithPrices(['dag' => '850', 'partial' => '1850', 'full' => '3500'])])->create();
    PageVersion::factory()->for($page)->withStrips([packagesStripWithPrices(['dag' => '700'])])->create([
        'changes' => ['first' => false, 'added' => [], 'changed' => [], 'moved' => [], 'removed' => [packagesStripWithPrices(['full' => '3000'])]],
    ]);
    $before = storedPackagePrices();

    convertPackagePricesMigration()->up();
    convertPackagePricesMigration()->down();

    expect(storedPackagePrices())->toEqual($before);
});

test('rolling the price migration back rounds a price typed including vat afterwards to whole euros excluding vat', function () {
    $page = Page::factory()->published()->at('/diensten')->withStrips([packagesStripWithPrices(['dag' => euros(102500)])])->create();

    convertPackagePricesMigration()->down();

    expect($page->fresh()->strips[0]['values']['diensten'][0]['prijs'])->toBe('847');
});
