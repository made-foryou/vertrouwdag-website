<?php

namespace App\Cms;

/**
 * The menus of the footer, next to the main menu: the column Pagina's and the column Goed om te weten. Romy puts pages
 * in them and sets their order on the pages screen of the CMS; the footer shows each by the titles of its pages. The
 * value is the key of the menu in made-cms-package.menus.
 */
enum FooterMenu: string
{
    case Pages = 'footer-paginas';
    case Legal = 'footer-juridisch';

    /**
     * The name editors read on the pages screen, after the column of the footer the menu fills.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pages => 'Footer: Pagina\'s',
            self::Legal => 'Footer: Goed om te weten',
        };
    }

    /**
     * Every footer menu by its key, with its name, as made-cms-package.menus takes them.
     *
     * @return array<string, string>
     */
    public static function names(): array
    {
        $names = [];

        foreach (self::cases() as $menu) {
            $names[$menu->value] = $menu->label();
        }

        return $names;
    }
}
