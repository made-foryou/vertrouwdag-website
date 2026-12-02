<?php

namespace App\Cms;

/**
 * The groups the catalogue of the CMS shows the strip types in. The order of the cases is the order of the catalogue,
 * roughly the way a page reads: from its opening down to the strips that close it, with the blog last. The value is
 * the name editors read above the group.
 */
enum StripCategory: string
{
    case Opening = 'Opening van de pagina';
    case TextAndPhotos = 'Tekst en foto\'s';
    case Services = 'Diensten en werkwijze';
    case Testimonials = 'Ervaringen en citaten';
    case Contact = 'Contact en aanmelden';
    case Blog = 'Blog';

    /**
     * The names of every category, in the order of the catalogue.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_map(fn (self $category): string => $category->value, self::cases());
    }
}
