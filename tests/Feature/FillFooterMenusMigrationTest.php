<?php

use App\Cms\FooterMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\PutPageInMenu;
use Made\CmsPackage\Content\Models\Page;

/**
 * The migration that puts the pages the footer linked to from the config into its two menus (2026-12-06).
 */
function fillFooterMenusMigration(): Migration
{
    return require database_path('migrations/2026_12_06_163620_fill_footer_menus.php');
}

/**
 * The ids of the pages in a menu, in its order.
 *
 * @return list<int>
 */
function pagesInMenu(FooterMenu $menu): array
{
    return DB::table('cms_menu_items')->where('menu', $menu->value)->orderBy('position')->pluck('page_id')->all();
}

test('the footer menus get the pages the footer linked to, in its order, leaving out an address without a page', function () {
    $blog = Page::factory()->published()->at('/blog')->create();
    $diensten = Page::factory()->published()->at('/diensten')->create();
    $kennismaken = Page::factory()->published()->at('/kennismaken')->create();
    $terms = Page::factory()->published()->at('/algemene-voorwaarden')->create();
    $privacy = Page::factory()->published()->at('/privacyverklaring')->create();
    Page::factory()->published()->at('/werkwijze')->deletedAt(now()->subDay())->create();

    fillFooterMenusMigration()->up();

    expect(pagesInMenu(FooterMenu::Pages))->toBe([$diensten->id, $blog->id, $kennismaken->id])
        ->and(pagesInMenu(FooterMenu::Legal))->toBe([$privacy->id, $terms->id])
        ->and(DB::table('cms_menu_items')->where('menu', FooterMenu::Pages->value)->orderBy('position')->pluck('position')->all())->toBe([0, 1, 2]);
});

test('a footer menu that already holds pages keeps them as they are', function () {
    $faq = Page::factory()->published()->at('/veelgestelde-vragen')->create();
    Page::factory()->published()->at('/diensten')->create();
    $privacy = Page::factory()->published()->at('/privacyverklaring')->create();
    PutPageInMenu::run($faq, FooterMenu::Pages->value);

    fillFooterMenusMigration()->up();

    expect(pagesInMenu(FooterMenu::Pages))->toBe([$faq->id])
        ->and(pagesInMenu(FooterMenu::Legal))->toBe([$privacy->id]);
});

test('rolling the footer menus back empties them', function () {
    Page::factory()->published()->at('/diensten')->create();
    Page::factory()->published()->at('/cookiebeleid')->create();
    fillFooterMenusMigration()->up();

    fillFooterMenusMigration()->down();

    expect(pagesInMenu(FooterMenu::Pages))->toBe([])
        ->and(pagesInMenu(FooterMenu::Legal))->toBe([]);
});
