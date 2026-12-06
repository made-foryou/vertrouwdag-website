<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts the pages the footer linked to into its two menus, in the order the footer showed them (2026-12-06). Until
 * made-cms-package 0.5.0 the footer took them from a fixed list in config/vertrouwdag.php; from now on Romy keeps them
 * on the pages screen of the CMS, and the footer shows each page by its title.
 *
 * An address without a page, or with a deleted page, is left out. A menu that holds pages already, because an editor
 * filled it or the migration ran before, stays as it is, so it can run again. It writes through the query builder and
 * names the menus and addresses itself, so it does not change with the code of the site.
 */
return new class extends Migration
{
    /**
     * The addresses of the footer per menu, in the order config/vertrouwdag.php listed them.
     *
     * @var array<string, list<string>>
     */
    private const array MENUS = [
        'footer-paginas' => ['/diensten', '/werkwijze', '/over-mij', '/leveranciers', '/blog', '/veelgestelde-vragen', '/checklist', '/kennismaken'],
        'footer-juridisch' => ['/privacyverklaring', '/cookiebeleid', '/algemene-voorwaarden'],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::MENUS as $menu => $paths) {
                if (! DB::table('cms_menu_items')->where('menu', $menu)->exists()) {
                    $this->fill($menu, $paths);
                }
            }
        });
    }

    /**
     * Empties the two menus: the code before reads the links of the footer from the config again.
     */
    public function down(): void
    {
        DB::table('cms_menu_items')->whereIn('menu', array_keys(self::MENUS))->delete();
    }

    /**
     * @param  list<string>  $paths
     */
    private function fill(string $menu, array $paths): void
    {
        $now = now();
        $position = 0;

        foreach ($paths as $path) {
            $pageId = $this->pageAt($path);

            if ($pageId !== null) {
                DB::table('cms_menu_items')->insert([
                    'menu' => $menu,
                    'page_id' => $pageId,
                    'position' => $position++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * The page at the address, null when there is none or it is deleted.
     */
    private function pageAt(string $path): ?int
    {
        $pageId = DB::table('cms_routes')
            ->join('cms_pages', 'cms_pages.id', '=', 'cms_routes.routable_id')
            ->where('cms_routes.path', $path)
            ->where('cms_routes.routable_type', 'cms_page')
            ->whereNull('cms_pages.deleted_at')
            ->value('cms_pages.id');

        return $pageId === null ? null : (int) $pageId;
    }
};
