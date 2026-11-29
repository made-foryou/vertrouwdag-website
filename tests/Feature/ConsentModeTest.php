<?php

use Database\Seeders\HomepaginaSeeder;
use Dom\Element;
use Dom\HTMLDocument;

beforeEach(function () {
    $this->withoutVite();
});

/**
 * De scripts in <head> die de browser meteen uitvoert.
 *
 * @return list<Element>
 */
function directeScripts(HTMLDocument $document): array
{
    return array_values(array_filter(
        iterator_to_array($document->querySelectorAll('head script')),
        fn (Element $script): bool => ! $script->hasAttribute('type'),
    ));
}

test('the first script in the head denies all four consent signals by default', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $eerste = directeScripts($document)[0] ?? null;

    expect($eerste?->hasAttribute('src'))->toBeFalse()
        ->and($eerste?->textContent)->toContain("gtag('consent', 'default', { analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });");
});

test('every other call to gtag waits for consent for its category', function () {
    config(['vertrouwdag.gtm_id' => 'GTM-TEST123']);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $directMetGtag = array_filter(directeScripts($document), fn (Element $script): bool => str_contains($script->textContent, 'gtag('));
    $wachtend = $document->querySelectorAll('script[data-toestemming]');

    expect($directMetGtag)->toHaveCount(1)
        ->and(attributenVan($wachtend, 'type'))->each->toBe('text/plain');
});

test('consent for a category grants only its own consent signals', function (string $categorie, string $update) {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $scripts = tekstenVan($document->querySelectorAll('script[type="text/plain"][data-toestemming="'.$categorie.'"]'));
    $consentUpdates = array_values(array_filter($scripts, fn (string $script): bool => str_contains($script, "gtag('consent'")));

    expect($consentUpdates)->toBe([$update]);
})->with([
    'statistieken' => ['statistieken', "gtag('consent', 'update', { analytics_storage: 'granted' });"],
    'marketing' => ['marketing', "gtag('consent', 'update', { ad_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' });"],
]);

test('the page mentions no Google Tag Manager while the container id is empty', function () {
    config(['vertrouwdag.gtm_id' => null]);
    $this->seed(HomepaginaSeeder::class);

    $response = $this->get('/');

    $response->assertOk()
        ->assertDontSee('googletagmanager', false)
        ->assertDontSee("gtag('js'", false);
});

test('Google Tag Manager with the container id from the config waits for consent for statistics', function () {
    config(['vertrouwdag.gtm_id' => 'GTM-TEST123']);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $loader = $document->querySelector('script[data-src^="https://www.googletagmanager.com/"]');
    $start = array_values(array_filter(
        iterator_to_array($document->querySelectorAll('script')),
        fn (Element $script): bool => str_contains($script->textContent, "gtag('js'"),
    ));

    expect($loader?->getAttribute('data-src'))->toBe('https://www.googletagmanager.com/gtm.js?id=GTM-TEST123')
        ->and($loader?->getAttribute('type'))->toBe('text/plain')
        ->and($loader?->getAttribute('data-toestemming'))->toBe('statistieken')
        ->and($loader?->hasAttribute('async'))->toBeTrue()
        ->and($loader?->hasAttribute('src'))->toBeFalse()
        ->and($document->querySelectorAll('script[src*="googletagmanager"]'))->toHaveCount(0);

    expect($start)->toHaveCount(1)
        ->and($start[0]->getAttribute('type'))->toBe('text/plain')
        ->and($start[0]->getAttribute('data-toestemming'))->toBe('statistieken')
        ->and($start[0]->textContent)->toBe("gtag('js', new Date());");
});

test('Google Tag Manager starts only after the consent for statistics is granted', function () {
    config(['vertrouwdag.gtm_id' => 'GTM-TEST123']);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $statistieken = tekstenVan($document->querySelectorAll('script[data-toestemming="statistieken"]'));

    expect($statistieken[0] ?? null)->toBe("gtag('consent', 'update', { analytics_storage: 'granted' });")
        ->and(array_search("gtag('js', new Date());", $statistieken, true))->toBeGreaterThan(0);
});
