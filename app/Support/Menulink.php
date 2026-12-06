<?php

namespace App\Support;

use App\Cms\FooterMenu;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Actions\ListMenuPages;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;

/**
 * Een link in een menu: het hoofdmenu van de header, ook in het mobiele
 * menu, of een van de twee menu's van de footer. Het hoofdmenu komt uit de
 * paginaboom van het CMS (#19), de footer uit twee eigen menu's van het
 * CMS (App\Cms\FooterMenu). Romy zet een pagina in of uit een menu en
 * bepaalt de volgorde in het pagina's-scherm. Het label is de titel van de
 * pagina.
 *
 * De knop naar de kennismaking staat in config/vertrouwdag.php, tot het
 * package globale inhoud heeft (besluit 5 in #13).
 */
final readonly class Menulink
{
    /**
     * @param  string  $pad  het adres van de pagina, zoals /diensten
     * @param  string  $label  de titel van de pagina in het CMS
     * @param  list<self>  $submenu  the pages under this one in the menu, in menu order; empty without a submenu
     */
    public function __construct(
        public string $pad,
        public string $label,
        public array $submenu = [],
    ) {}

    /**
     * De pagina's bovenaan de boom die gepubliceerd zijn en in het menu
     * staan, in de volgorde van het pagina's-scherm. De pagina's die
     * daaronder in het menu staan, vormen het submenu van die link. Het
     * ontwerp heeft één laag submenu: een pagina nog een laag dieper komt
     * niet in het menu.
     *
     * @return list<self>
     */
    public static function hoofdmenu(): array
    {
        return self::linksTo(ListMenuPages::run()->roots, withSubmenus: true);
    }

    /**
     * The published pages in a menu of the footer, in the order of the pages screen. A footer menu has no submenu.
     *
     * @return list<self>
     */
    public static function footer(FooterMenu $menu): array
    {
        return self::linksTo(ListMenuPages::run($menu->value)->roots, withSubmenus: false);
    }

    /**
     * @param  list<PageNode>  $pages
     * @return list<self>
     */
    private static function linksTo(array $pages, bool $withSubmenus): array
    {
        $links = [];

        foreach ($pages as $page) {
            if ($page->path !== null) {
                $submenu = $withSubmenus ? self::linksTo($page->children, withSubmenus: false) : [];

                $links[] = new self($page->path->value, $page->title, $submenu);
            }
        }

        return $links;
    }

    /**
     * Of de link de pagina van het verzoek is: zijn eigen pad en de paden
     * eronder, zodat Blog ook actief is op het archief en de artikelen. De
     * homepage is alleen actief op / zelf, anders is ze het overal.
     */
    public function isActief(Request $request): bool
    {
        if ($this->pad === PagePath::HOME) {
            return $request->is('/');
        }

        $pad = ltrim($this->pad, '/');

        return $request->is($pad, $pad.'/*');
    }

    /**
     * Whether the link marks the page of the request (aria-current): it is active and none of its submenu links is,
     * so only one link in the menu marks the page. The stylesheet still shows the menu item of an active submenu link
     * as active.
     */
    public function marksCurrentPage(Request $request): bool
    {
        if (! $this->isActief($request)) {
            return false;
        }

        foreach ($this->submenu as $link) {
            if ($link->isActief($request)) {
                return false;
            }
        }

        return true;
    }
}
