<?php

use Database\Seeders\PaginasSeeder;
use Dom\Element;
use Dom\HTMLDocument;
use Made\CmsPackage\Content\Models\Page;

/**
 * SEO audits such as SE Ranking count an empty alt as a missing one, also on an image that is decoration. A decorative
 * image therefore has an alt text too, and aria-hidden keeps screen readers from reading it.
 */
test('every image on every page has an alt text', function () {
    metGebouwdeFotos();
    $this->seed(PaginasSeeder::class);

    $paths = Page::query()->published()->with('route')->get()
        ->map(fn (Page $page): string => (string) $page->route?->path)
        ->sort()
        ->values();

    $imagesWithoutAltPerPath = $paths
        ->mapWithKeys(fn (string $path): array => [$path => collect(documentVoor($path)->querySelectorAll('img'))
            ->filter(fn (Element $image): bool => blank($image->getAttribute('alt')))
            ->map(fn (Element $image): string => basename((string) $image->getAttribute('src')))
            ->values()
            ->all()])
        ->filter();

    expect($paths)->not->toBeEmpty()
        ->and($imagesWithoutAltPerPath->all())->toBe([]);
});

test('the error page has no image without an alt text', function () {
    metGebouwdeFotos();

    $response = $this->get('/bestaat-niet');
    $document = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR);

    $response->assertNotFound();
    expect(attributenVan($document->querySelectorAll('img'), 'alt'))->not->toBeEmpty()->each->not->toBe('');
});
