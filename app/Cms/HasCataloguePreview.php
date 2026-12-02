<?php

namespace App\Cms;

/**
 * A strip type with a picture of itself in the catalogue of the CMS: a screenshot of the strip on the site, so editors
 * see what they add before they add it. The file is public/cms/strips/{key}.webp, 1440 pixels wide and at most 600
 * high, the 12:5 the catalogue shows without cutting anything off.
 */
trait HasCataloguePreview
{
    public function preview(): string
    {
        return "cms/strips/{$this->key()}.webp";
    }
}
