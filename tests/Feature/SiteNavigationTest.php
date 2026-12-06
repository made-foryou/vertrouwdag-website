<?php

use App\Cms\FooterMenu;
use Database\Seeders\HomepaginaSeeder;
use Database\Seeders\PaginasSeeder;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Made\CmsPackage\Content\Actions\CreatePage;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\MovePage;
use Made\CmsPackage\Content\Actions\PutPageInMenu;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Data\NewPage;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Page;

/**
 * De labels van het hoofdmenu, van links naar rechts, zonder de knop en
 * zonder de links in een submenu.
 *
 * @return list<string>
 */
function menulabels(HTMLDocument $document): array
{
    return tekstenVan($document->querySelectorAll('#site-nav > a:not(.btn), #site-nav .nav-sub__top'));
}

/**
 * The menu item with a submenu that links to the page at the path, or null when that item has no submenu.
 */
function menuItemWithSubmenu(HTMLDocument $document, string $path): ?Element
{
    foreach ($document->querySelectorAll('#site-nav .nav-sub') as $item) {
        if ($item->querySelector('.nav-sub__top')?->getAttribute('href') === url($path)) {
            return $item;
        }
    }

    return null;
}

/**
 * The labels of every link in the main menu, submenus included.
 *
 * @return list<string>
 */
function allMenuLabels(HTMLDocument $document): array
{
    return tekstenVan($document->querySelectorAll('#site-nav a:not(.btn)'));
}

function pageAt(string $path): Page
{
    return Page::query()->atPath(PagePath::fromString($path))->sole();
}

/**
 * De adressen van de links in het hoofdmenu die als huidige pagina
 * gemarkeerd zijn.
 *
 * @return list<string>
 */
function actieveMenulinks(HTMLDocument $document): array
{
    return attributenVan($document->querySelectorAll('#site-nav [aria-current="page"]'), 'href');
}

/**
 * Zet een pagina in of uit het menu, zoals een redacteur dat met de
 * schakelaar in het pagina's-scherm doet.
 */
function zetInMenu(string $adres, bool $inMenu): void
{
    $pagina = Page::query()->atPath(PagePath::fromString($adres))->sole();

    UpdatePage::run($pagina, new PageChanges(title: $pagina->title, slug: $pagina->slug, parentId: $pagina->parent_id, inMenu: $inMenu));
}

beforeEach(function () {
    $this->withoutVite();
});

test('every page shows the main menu with the right active link', function (string $adres, ?string $actiefPad) {
    $this->seed(PaginasSeeder::class);

    $document = documentVoor($adres);

    $links = $document->querySelectorAll('#site-nav a:not(.btn)');

    expect(attributenVan($links, 'href'))->toBe([url('/diensten'), url('/werkwijze'), url('/over-mij'), url('/blog'), url('/veelgestelde-vragen')])
        ->and(tekstenVan($links))->toBe(['Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen']);

    $current = $document->querySelectorAll('#site-nav [aria-current="page"]');

    if ($actiefPad === null) {
        expect($current)->toHaveCount(0);
    } else {
        expect($current)->toHaveCount(1)
            ->and($current->item(0)->getAttribute('href'))->toBe(url($actiefPad));
    }

    expect($document->querySelectorAll('header [aria-current]')->length)->toBeLessThanOrEqual(1);
})->with([
    'home' => ['/', null],
    'diensten' => ['/diensten', '/diensten'],
    'werkwijze' => ['/werkwijze', '/werkwijze'],
    'over mij' => ['/over-mij', '/over-mij'],
    'blog' => ['/blog', '/blog'],
    'blogarchief' => ['/blog/archief', '/blog'],
    'blogartikel' => ['/blog/wanneer-weddingplanner-inschakelen', '/blog'],
    'veelgestelde vragen' => ['/veelgestelde-vragen', '/veelgestelde-vragen'],
    'checklist' => ['/checklist', null],
    'kennismaken' => ['/kennismaken', null],
    'privacyverklaring' => ['/privacyverklaring', null],
    'cookiebeleid' => ['/cookiebeleid', null],
    'algemene voorwaarden' => ['/algemene-voorwaarden', null],
]);

test('a menu link is not active on another page that starts with the same letters', function () {
    Page::factory()->published()->at('/blog')->create(['title' => 'Blog']);
    Page::factory()->published()->inMenu(false)->at('/blogger')->create(['title' => 'Blogger']);

    $document = documentVoor('/blogger');

    expect(menulabels($document))->toBe(['Blog'])
        ->and(actieveMenulinks($document))->toBe([]);
});

test('a page an editor takes out of the menu disappears from it', function () {
    $this->seed(PaginasSeeder::class);

    zetInMenu('/werkwijze', false);

    expect(menulabels(documentVoor('/')))->toBe(['Diensten', 'Over mij', 'Blog', 'Veelgestelde vragen']);
});

test('the menu follows the order of the pages in the cms', function () {
    $this->seed(PaginasSeeder::class);

    MovePage::run(Page::query()->atPath(PagePath::fromString('/veelgestelde-vragen'))->sole(), parentId: null, position: 1);

    expect(menulabels(documentVoor('/')))->toBe(['Veelgestelde vragen', 'Diensten', 'Werkwijze', 'Over mij', 'Blog']);
});

test('a draft in the menu stays out of the menu until it is published', function () {
    $this->seed(PaginasSeeder::class);

    CreatePage::run(new NewPage(title: 'Trouwlocaties', slug: null, parentId: null, inMenu: true));

    expect(menulabels(documentVoor('/')))->toBe(['Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen']);
});

test('a deleted page disappears from the menu', function () {
    $this->seed(PaginasSeeder::class);

    DeletePage::run(Page::query()->atPath(PagePath::fromString('/werkwijze'))->sole());

    expect(menulabels(documentVoor('/')))->toBe(['Diensten', 'Over mij', 'Blog', 'Veelgestelde vragen']);
});

test('a published page with changes in its draft stays in the menu', function () {
    $this->seed(PaginasSeeder::class);

    wijzigStrook('/werkwijze', 'cta', fn (array $waarden): array => ['kop' => ['text' => 'Nog niet *af*']], publiceren: false);

    expect(menulabels(documentVoor('/')))->toBe(['Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen']);
});

test('a page out of the menu under a menu item stays out of the menu and keeps that menu item active', function () {
    $this->seed(PaginasSeeder::class);
    Page::factory()->published()->inMenu(false)->under(pageAt('/diensten'))->at('/diensten/bruiloft-in-het-buitenland')->create(['title' => 'Bruiloft in het buitenland']);

    $document = documentVoor('/diensten/bruiloft-in-het-buitenland');

    expect(allMenuLabels($document))->toBe(['Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen'])
        ->and($document->querySelector('#site-nav .nav-sub'))->toBeNull()
        ->and(actieveMenulinks($document))->toBe([url('/diensten')]);
});

test('the published pages in the menu under a menu item form its submenu, in the order of the cms', function () {
    $this->seed(PaginasSeeder::class);
    $diensten = pageAt('/diensten');
    Page::factory()->published()->under($diensten)->atPosition(1)->at('/diensten/bruiloft-in-het-buitenland')->create(['title' => 'Bruiloft in het buitenland']);
    Page::factory()->published()->under($diensten)->atPosition(0)->at('/diensten/dagcoordinatie')->create(['title' => 'De Dag in handen']);
    Page::factory()->under($diensten)->atPosition(2)->at('/diensten/nog-een-concept')->create(['title' => 'Nog een concept']);

    $document = documentVoor('/');
    $submenuLinks = menuItemWithSubmenu($document, '/diensten')?->querySelectorAll('.nav-sub__menu a');

    expect(menulabels($document))->toBe(['Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen'])
        ->and(attributenVan($submenuLinks, 'href'))->toBe([url('/diensten/dagcoordinatie'), url('/diensten/bruiloft-in-het-buitenland')])
        ->and(tekstenVan($submenuLinks))->toBe(['De Dag in handen', 'Bruiloft in het buitenland']);
});

test('every submenu has a closed toggle that controls that submenu', function () {
    $this->seed(PaginasSeeder::class);
    Page::factory()->published()->under(pageAt('/diensten'))->at('/diensten/dagcoordinatie')->create(['title' => 'De Dag in handen']);
    Page::factory()->published()->under(pageAt('/werkwijze'))->at('/werkwijze/de-dag-zelf')->create(['title' => 'De dag zelf']);

    $document = documentVoor('/');
    $submenuIds = [];

    foreach (['/diensten' => 'Diensten', '/werkwijze' => 'Werkwijze'] as $path => $label) {
        $item = menuItemWithSubmenu($document, $path);
        $toggle = $item?->querySelector('button.nav-sub__btn');
        $submenuIds[] = $item?->querySelector('.nav-sub__menu')?->getAttribute('id');

        expect($toggle?->getAttribute('type'))->toBe('button')
            ->and($toggle->getAttribute('aria-expanded'))->toBe('false')
            ->and($toggle->getAttribute('aria-controls'))->toBe(end($submenuIds))
            ->and($toggle->getAttribute('aria-label'))->toBe("Submenu {$label}");
    }

    expect($submenuIds)->each->not->toBeEmpty()
        ->and(array_unique($submenuIds))->toHaveCount(2);
});

test('only the link of the page in the submenu is the current page, also on a page under it', function (string $address, string $currentPath) {
    $this->seed(PaginasSeeder::class);
    $abroad = Page::factory()->published()->under(pageAt('/diensten'))->at('/diensten/bruiloft-in-het-buitenland')->create(['title' => 'Bruiloft in het buitenland']);
    Page::factory()->published()->under($abroad)->at('/diensten/bruiloft-in-het-buitenland/italie')->create(['title' => 'Italië']);

    $document = documentVoor($address);

    expect(actieveMenulinks($document))->toBe([url($currentPath)])
        ->and(allMenuLabels($document))->toBe(['Diensten', 'Bruiloft in het buitenland', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen']);
})->with([
    'on the menu item itself' => ['/diensten', '/diensten'],
    'on the page in the submenu' => ['/diensten/bruiloft-in-het-buitenland', '/diensten/bruiloft-in-het-buitenland'],
    'on a page under the page in the submenu' => ['/diensten/bruiloft-in-het-buitenland/italie', '/diensten/bruiloft-in-het-buitenland'],
]);

test('the homepage in the menu is only active on the homepage itself', function (string $adres, string $actiefPad) {
    $this->seed(PaginasSeeder::class);
    zetInMenu('/', true);

    $document = documentVoor($adres);

    expect(menulabels($document))->toBe(['Home', 'Diensten', 'Werkwijze', 'Over mij', 'Blog', 'Veelgestelde vragen'])
        ->and(actieveMenulinks($document))->toBe([url($actiefPad)]);
})->with([
    'on the homepage' => ['/', '/'],
    'on another page' => ['/diensten', '/diensten'],
]);

test('the header links the logo home and the call to action to the configured route', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');
    $cta = config('vertrouwdag.cta');

    expect($document->querySelector('.site-header__logo')?->getAttribute('href'))->toBe(url('/'));

    foreach (['#site-nav a.btn', '.site-header__cta'] as $selector) {
        $button = $document->querySelector($selector);

        expect($button?->getAttribute('href'))->toBe(url($cta['pad']))
            ->and(trim($button->textContent))->toBe($cta['label']);
    }
});

test('the header has a closed menu toggle for the mobile menu', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $toggle = $document->querySelector('button.nav-toggle');

    expect($toggle)->not->toBeNull()
        ->and($toggle->getAttribute('type'))->toBe('button')
        ->and($toggle->getAttribute('aria-controls'))->toBe('site-nav')
        ->and($toggle->getAttribute('aria-expanded'))->toBe('false')
        ->and($toggle->getAttribute('aria-label'))->not->toBeEmpty()
        ->and($document->getElementById('site-nav'))->not->toBeNull();
});

test('the menu follows its toggle so the tab key continues into the opened menu', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    $toggle = $document->querySelector('button.nav-toggle');
    $menu = $document->getElementById('site-nav');

    expect($toggle->compareDocumentPosition($menu) & Node::DOCUMENT_POSITION_FOLLOWING)->toBeGreaterThan(0);
});

test('the footer and the floating button take the contact details from the config', function () {
    config([
        'vertrouwdag.email' => 'test@voorbeeld.nl',
        'vertrouwdag.email_onderwerp' => 'Vraag & antwoord',
        'vertrouwdag.whatsapp.nummer' => '31600000000',
        'vertrouwdag.whatsapp.tekst' => 'Hoi! Een vraag?',
        'vertrouwdag.instagram' => 'https://www.instagram.com/test/',
    ]);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');
    $whatsappUrl = 'https://wa.me/31600000000?text=Hoi%21%20Een%20vraag%3F';

    $mail = $document->querySelector('.site-footer a[href^="mailto:"]');

    expect($mail?->getAttribute('href'))->toBe('mailto:test@voorbeeld.nl?subject=Vraag%20%26%20antwoord')
        ->and(trim($mail->textContent))->toBe('test@voorbeeld.nl');

    $whatsappLinks = $document->querySelectorAll('.site-footer a[href^="https://wa.me/"], a.wa');

    expect($whatsappLinks)->toHaveCount(2)
        ->and(attributenVan($whatsappLinks, 'href'))->each->toBe($whatsappUrl)
        ->and(attributenVan($whatsappLinks, 'target'))->each->toBe('_blank')
        ->and(attributenVan($whatsappLinks, 'rel'))->each->toBe('noopener');

    $instagram = $document->querySelector('.site-footer a[href^="https://www.instagram.com/"]');

    expect($instagram?->getAttribute('href'))->toBe('https://www.instagram.com/test/')
        ->and($instagram->getAttribute('target'))->toBe('_blank')
        ->and($instagram->getAttribute('rel'))->toBe('noopener');
});

test('the footer links to the pages of its two menus in their order, by their titles, and opens the cookie settings', function () {
    $this->seed(PaginasSeeder::class);
    foreach (['/kennismaken', '/diensten', '/veelgestelde-vragen'] as $path) {
        PutPageInMenu::run(Page::query()->atPath(PagePath::fromString($path))->sole(), FooterMenu::Pages->value);
    }
    PutPageInMenu::run(Page::query()->atPath(PagePath::fromString('/cookiebeleid'))->sole(), FooterMenu::Legal->value);

    $document = documentVoor('/');
    $pageLinks = $document->querySelectorAll('.site-footer nav[aria-label="Footer"] a');
    $legalLinks = $document->querySelectorAll('.site-footer nav[aria-label="Goed om te weten"] a');
    $cookieButton = $document->querySelector('.site-footer button[data-cookie-open]');

    expect(attributenVan($pageLinks, 'href'))->toBe([url('/kennismaken'), url('/diensten'), url('/veelgestelde-vragen')])
        ->and(tekstenVan($pageLinks))->toBe(['Kennismaken', 'Diensten', 'Veelgestelde vragen'])
        ->and(attributenVan($legalLinks, 'href'))->toBe([url('/cookiebeleid')])
        ->and(tekstenVan($legalLinks))->toBe(['Cookiebeleid'])
        ->and($cookieButton?->getAttribute('type'))->toBe('button');
});

test('the footer leaves out its column of pages while that menu is empty, but keeps the cookie settings', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    expect($document->querySelector('.site-footer nav[aria-label="Footer"]'))->toBeNull()
        ->and($document->querySelectorAll('.site-footer nav[aria-label="Goed om te weten"] a'))->toHaveCount(0)
        ->and($document->querySelector('.site-footer button[data-cookie-open]'))->not->toBeNull();
});

test('the footer shows no chamber of commerce line while the number is empty', function () {
    config(['vertrouwdag.kvk' => null]);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    expect($document->querySelector('.site-footer__bottom')?->textContent)->not->toContain('KvK');
});

test('the footer shows the chamber of commerce number once it is filled in', function () {
    config(['vertrouwdag.kvk' => '12345678']);
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    expect($document->querySelector('.site-footer__bottom')?->textContent)->toContain('KvK 12345678');
});

test('the footer ends with a link to Made for you, the maker of the site', function () {
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');
    $credit = $document->querySelector('.site-footer__bottom')?->lastElementChild;

    expect($credit?->tagName)->toBe('A')
        ->and($credit->getAttribute('href'))->toBe('https://made-foryou.nl')
        ->and(trim($credit->textContent))->toBe('Made for you');
});

test('the footer shows the current year', function () {
    $this->travelTo(now()->setDate(2031, 6, 1));
    $this->seed(HomepaginaSeeder::class);

    $document = documentVoor('/');

    expect(preg_replace('/\s+/', ' ', $document->querySelector('.site-footer__bottom')?->textContent))
        ->toContain('© 2031 vertrouwdag');
});
