<?php

use App\Support\Blog;
use App\Support\Blogcategorie;
use App\Support\Prijs;
use App\Support\Strip;
use Dom\NodeList;
use Illuminate\View\ViewException;

/**
 * @return list<string>
 */
function klassenVan(NodeList $elements): array
{
    $values = [];

    foreach ($elements as $element) {
        $values[] = $element->getAttribute('class');
    }

    return $values;
}

beforeEach(function () {
    $this->withoutVite();
});

describe('foto', function () {
    test('a photo from the cms shows its file with its alt text and size, and its focal point instead of the position of the design', function () {
        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/romy-portret.jpg" alt="Romy" :breedte="1100" :hoogte="1527" positie="50% 18%" sizes="100vw" veld="foto_boog" loading="lazy" />', ['foto' => fotoUitCms()]);
        $img = $document->querySelector('img');

        expect($img?->getAttribute('src'))->toBe('/storage/media/ringen.webp')
            ->and($img?->getAttribute('alt'))->toBe('Twee gouden trouwringen')
            ->and($img?->getAttribute('width'))->toBe('1920')
            ->and($img?->getAttribute('height'))->toBe('1280')
            ->and($img?->getAttribute('style'))->toBe('object-position:25% 80%')
            ->and($img?->getAttribute('data-cms-field'))->toBe('foto_boog')
            ->and($img?->getAttribute('loading'))->toBe('lazy')
            ->and($img?->hasAttribute('aria-hidden'))->toBeFalse();
    });

    test('without a photo from the cms it shows the photo of the design with its own alt text, size and position', function () {
        metGebouwdeFotos();

        $document = renderComponent('<x-foto :foto="null" terugval="resources/images/romy-portret.jpg" alt="Romy" :breedte="1100" :hoogte="1527" positie="50% 18%" sizes="100vw" veld="foto_boog" />');
        $img = $document->querySelector('img');

        expect(basename((string) $img?->getAttribute('src')))->toStartWith('romy-portret-')
            ->and($img?->getAttribute('alt'))->toBe('Romy')
            ->and($img?->getAttribute('width'))->toBe('1100')
            ->and($img?->getAttribute('height'))->toBe('1527')
            ->and($img?->getAttribute('style'))->toBe('object-position:50% 18%')
            ->and($img?->getAttribute('data-cms-field'))->toBe('foto_boog');
    });

    test('a photo from the cms without a size, like an svg, keeps the size of the photo of the design', function () {
        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="100vw" veld="foto" />', ['foto' => fotoUitCms(['width' => null, 'height' => null])]);
        $img = $document->querySelector('img');

        expect($img?->getAttribute('width'))->toBe('1100')
            ->and($img?->getAttribute('height'))->toBe('733');
    });

    test('a photo from the cms keeps the style it was given and adds its focal point', function () {
        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="100vw" veld="foto" style="transform:rotate(-4deg);" />', ['foto' => fotoUitCms()]);

        expect($document->querySelector('img')?->getAttribute('style'))->toBe('transform:rotate(-4deg);object-position:25% 80%');
    });

    test('a decorative photo keeps its alt text for search engines, but screen readers skip it', function (?array $foto, string $alt) {
        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/hand-in-hand.jpg" alt="Bruidspaar hand in hand" :breedte="1100" :hoogte="733" decoratief sizes="100vw" veld="foto" />', ['foto' => $foto]);
        $img = $document->querySelector('img');

        expect($img?->getAttribute('alt'))->toBe($alt)
            ->and($img?->getAttribute('aria-hidden'))->toBe('true');
    })->with([
        'foto uit het cms' => [fotoUitCms(), 'Twee gouden trouwringen'],
        'foto uit het ontwerp' => [null, 'Bruidspaar hand in hand'],
    ]);

    test('a photo from the cms with narrower sizes lets the browser choose one by the width it shows the photo at', function () {
        $srcset = '/storage/media/320w.webp 320w, /storage/media/960w.webp 960w, /storage/media/ringen.webp 1920w';

        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="(max-width: 720px) 90vw, 400px" veld="foto" />', ['foto' => fotoUitCms(['srcset' => $srcset])]);
        $img = $document->querySelector('img');

        expect($img?->getAttribute('src'))->toBe('/storage/media/ringen.webp')
            ->and($img?->getAttribute('srcset'))->toBe($srcset)
            ->and($img?->getAttribute('sizes'))->toBe('(max-width: 720px) 90vw, 400px');
    });

    test('a photo without narrower sizes has no srcset and no sizes', function (?array $foto) {
        $document = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="(max-width: 720px) 90vw, 400px" veld="foto" />', ['foto' => $foto]);
        $img = $document->querySelector('img');

        expect($img?->hasAttribute('srcset'))->toBeFalse()
            ->and($img?->hasAttribute('sizes'))->toBeFalse();
    })->with([
        'foto uit het cms zonder formaten' => [fotoUitCms()],
        'foto uit het ontwerp' => [null],
    ]);

    test('a photo below the fold is decoded off the main thread, a photo above it as usual', function () {
        $lazy = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="100vw" veld="foto" loading="lazy" />', ['foto' => fotoUitCms()]);
        $hero = renderComponent('<x-foto :foto="$foto" terugval="resources/images/ringen-goud.jpg" :breedte="1100" :hoogte="733" sizes="100vw" veld="foto" fetchpriority="high" />', ['foto' => fotoUitCms()]);

        expect($lazy->querySelector('img')?->getAttribute('decoding'))->toBe('async')
            ->and($hero->querySelector('img')?->hasAttribute('decoding'))->toBeFalse();
    });
});

describe('knop', function () {
    test('a button with a href is a link with the class of its variant', function (string $variant, string $klassen) {
        $document = renderComponent('<x-knop href="/diensten" :variant="$variant">Bekijk</x-knop>', ['variant' => $variant]);
        $knop = $document->querySelector('a');

        expect($knop?->getAttribute('href'))->toBe('/diensten')
            ->and($knop?->getAttribute('class'))->toBe($klassen);
    })->with([
        ['primair', 'btn'],
        ['secundair', 'btn btn--o'],
        ['lila', 'btn btn--l'],
        ['aubergine', 'btn btn--a'],
    ]);

    test('a button with the link of a Button field opens it the way the link says', function (?string $target, ?string $rel) {
        $document = renderComponent('<x-knop :link="$link" variant="secundair" data-cms-field="knop">Lees verder</x-knop>', [
            'link' => button('Lees verder', 'https://example.com/', $target, $rel)['link'],
        ]);
        $knop = $document->querySelector('a');

        expect($knop?->getAttribute('href'))->toBe('https://example.com/')
            ->and($knop?->getAttribute('class'))->toBe('btn btn--o')
            ->and($knop?->getAttribute('data-cms-field'))->toBe('knop')
            ->and($knop?->getAttribute('target'))->toBe($target)
            ->and($knop?->getAttribute('rel'))->toBe($rel)
            ->and(platteTekst($knop))->toBe('Lees verder');
    })->with([
        'in the same tab' => [null, null],
        'in a new tab' => ['_blank', 'noopener'],
    ]);

    test('a button without a href is a button of type button unless another type is given', function () {
        $document = renderComponent('<x-knop klein>Agenda tonen</x-knop><x-knop type="submit">Versturen</x-knop>');
        $knoppen = $document->querySelectorAll('button');

        expect($knoppen->item(0)->getAttribute('type'))->toBe('button')
            ->and($knoppen->item(0)->getAttribute('class'))->toBe('btn btn--sm')
            ->and($knoppen->item(1)->getAttribute('type'))->toBe('submit');
    });
});

describe('dienstkaart', function () {
    test('a service card with a href is a link with the description, price and icon in that order', function () {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="lila" dienst="dag" :prijs="$prijs" href="/diensten#dagcoordinatie" :draaiing="-4">
                <x-slot:soort>Dagcoördinatie</x-slot:soort>
                <x-slot:titel data-cms-field="titel">De Dag in handen</x-slot:titel>
                <x-slot:omschrijving>Ik neem het zes weken ervoor over.</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['prijs' => new Prijs(102850, 21)]);
        $kaart = $document->querySelector('a.folder');
        $body = $kaart?->querySelector('.folder__body');

        expect($kaart?->getAttribute('href'))->toBe('/diensten#dagcoordinatie')
            ->and($kaart?->querySelector('.folder__peek')?->getAttribute('style'))->toBe('transform:rotate(-4deg)')
            ->and($body?->querySelector('h3[data-cms-field="titel"]')?->textContent)->toBe('De Dag in handen')
            ->and(klassenVan($document->querySelectorAll('.folder__body > p, .folder__body > svg')))->toBe(['eb eb--sm', 'folder__desc', 'price', 'folder__icon'])
            ->and($body->querySelector('.btn'))->toBeNull();
    });

    test('a service card without a href is an article with the price before the description, the features and a button', function () {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="lila" dienst="dag" :prijs="$prijs" data-for="dagcoordinatie" :kenmerken="['Draaiboek', 'Afstemming met leveranciers']">
                <x-slot:soort>Dagcoördinatie</x-slot:soort>
                <x-slot:titel>De Dag in handen</x-slot:titel>
                <x-slot:omschrijving><p><strong>Voor stellen</strong> die zelf plannen.</p></x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['prijs' => new Prijs(102850, 21)]);
        $kaart = $document->querySelector('article.folder[data-for="dagcoordinatie"]');
        $body = $kaart?->querySelector('.folder__body');
        $knop = $body?->querySelector('a.btn');

        expect(klassenVan($document->querySelectorAll('.folder__body > p, .folder__body > div')))->toBe(['eb eb--sm', 'price', 'read-more'])
            ->and($body->querySelector('.read-more > div.folder__desc > p > strong')?->textContent)->toBe('Voor stellen')
            ->and(platteTekst($body->querySelector('.read-more > ul.hl li:last-child')))->toBe('Afstemming met leveranciers')
            ->and($body->querySelector('.read-more + button.read-more__toggle + a.btn'))->not->toBeNull()
            ->and($body->querySelector('.folder__icon'))->toBeNull()
            ->and($knop?->getAttribute('href'))->toBe(url(config('vertrouwdag.cta.pad')))
            ->and(platteTekst($knop))->toBe(config('vertrouwdag.cta.label'));
    });

    test('the colour of a service card sets the eyebrow, the dimmed price and the button', function (string $kleur, string $eyebrow, int $gedempt, string $knop, string $hart) {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart :kleur="$kleur" dienst="dag" :prijs="$prijs" :kenmerken="['Draaiboek']">
                <x-slot:soort>Soort</x-slot:soort>
                <x-slot:titel>Titel</x-slot:titel>
                <x-slot:omschrijving>Omschrijving</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['kleur' => $kleur, 'prijs' => new Prijs(102850, 21)]);

        expect($document->querySelector('article')?->getAttribute('class'))->toBe("folder f-{$kleur}")
            ->and($document->querySelector('.folder__body > p')?->getAttribute('class'))->toBe($eyebrow)
            ->and($document->querySelectorAll('.price .muted'))->toHaveCount($gedempt)
            ->and($document->querySelector('ul.hl svg')?->getAttribute('fill'))->toBe($hart)
            ->and($document->querySelector('a.btn')?->getAttribute('class'))->toBe($knop);
    })->with([
        'lila' => ['lila', 'eb eb--sm', 0, 'btn btn--a', '#401838'],
        'cream' => ['cream', 'eb eb--sm eb--grijs', 2, 'btn', '#C8AEC6'],
        'groen' => ['groen', 'eb eb--sm eb--lila', 2, 'btn btn--l', '#E0D0E0'],
    ]);

    test('a service card without a price has no price line', function (?string $href) {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="lila" dienst="dag" :href="$href">
                <x-slot:soort>Soort</x-slot:soort>
                <x-slot:titel>Titel</x-slot:titel>
                <x-slot:omschrijving>Omschrijving</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['href' => $href]);

        expect($document->querySelector('.folder__body'))->not->toBeNull()
            ->and($document->querySelector('.price'))->toBeNull();
    })->with([
        'linkkaart' => ['/diensten#dagcoordinatie'],
        'uitgebreide kaart' => [null],
    ]);

    test('a mirrored service card has its tab and photo on the right', function () {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="cream" dienst="partial" href="/diensten" gespiegeld>
                <x-slot:soort>Soort</x-slot:soort>
                <x-slot:titel>Titel</x-slot:titel>
                <x-slot:omschrijving>Omschrijving</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE);

        expect($document->querySelector('a')?->getAttribute('class'))->toBe('folder folder--r f-cream');
    });

    test('the photo of a service card is decorative, so the link is named by its text only', function () {
        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="lila" dienst="dag" href="/diensten" :foto="$foto">
                <x-slot:soort>Soort</x-slot:soort>
                <x-slot:titel>Titel</x-slot:titel>
                <x-slot:omschrijving>Omschrijving</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['foto' => fotoUitCms()]);
        $foto = $document->querySelector('a.folder .folder__peek > img[data-cms-field="foto"]');

        expect($foto?->getAttribute('src'))->toBe('/storage/media/ringen.webp')
            ->and($foto?->getAttribute('aria-hidden'))->toBe('true');
    });

    test('a service card without a photo from the cms shows the photo of its service from the design', function (string $dienst, string $foto) {
        metGebouwdeFotos();

        $document = renderComponent(<<<'BLADE'
            <x-dienstkaart kleur="lila" :dienst="$dienst" href="/diensten">
                <x-slot:soort>Soort</x-slot:soort>
                <x-slot:titel>Titel</x-slot:titel>
                <x-slot:omschrijving>Omschrijving</x-slot:omschrijving>
            </x-dienstkaart>
            BLADE, ['dienst' => $dienst]);

        expect(basename((string) $document->querySelector('.folder__peek > img')?->getAttribute('src')))->toStartWith("{$foto}-");
    })->with([
        'dag' => ['dag', 'schoenen-boeket'],
        'partial' => ['partial', 'hand-in-hand-paar'],
        'full' => ['full', 'sleep-jurk'],
    ]);
});

describe('stapkaart', function () {
    test('a step card shows its number, title and text in the colours of its kleur', function (string $kleur, string $stijl) {
        $document = renderComponent(<<<'BLADE'
            <x-stapkaart nummer="2" :kleur="$kleur">
                <x-slot:titel data-cms-field="titel">Voorstel</x-slot:titel>
                <x-slot:tekst>Binnen een week.</x-slot:tekst>
            </x-stapkaart>
            BLADE, ['kleur' => $kleur]);
        $stap = $document->querySelector('li.step');

        expect($stap?->getAttribute('style'))->toBe($stijl)
            ->and($stap?->querySelector('.step__nr')?->textContent)->toBe('2')
            ->and($stap?->querySelector('h3[data-cms-field="titel"]')?->textContent)->toBe('Voorstel')
            ->and($stap?->querySelector('p')?->textContent)->toBe('Binnen een week.');
    })->with([
        ['lila', 'background:#E0D0E0;color:#401838'],
        ['mos', 'background:#E3E6D8'],
        ['zand', 'background:#EFE9DC'],
        ['groen', 'background:#404830;color:#F6F6F0'],
    ]);
});

describe('fasenummer', function () {
    test('a phase number takes the colour of its place and starts again after the fourth', function (int $nummer, string $stijl) {
        $document = renderComponent('<x-fasenummer :nummer="$nummer" data-reveal />', ['nummer' => $nummer]);
        $badge = $document->querySelector('div.tl__badge');

        expect($badge?->getAttribute('style'))->toBe($stijl)
            ->and($badge?->hasAttribute('data-reveal'))->toBeTrue();

        expect($badge?->querySelector('span')?->textContent)->toBe((string) $nummer)
            ->and($badge?->querySelector('span')?->hasAttribute('style'))->toBeFalse();
    })->with([
        'lila' => [1, 'background:#E0D0E0;color:#401838'],
        'groen' => [2, 'background:#404830;color:#E0D0E0'],
        'zand' => [3, 'background:#EFE9DC;color:#401838'],
        'mos' => [4, 'background:#E3E6D8;color:#401838'],
        'weer lila' => [5, 'background:#E0D0E0;color:#401838'],
        'weer groen' => [6, 'background:#404830;color:#E0D0E0'],
    ]);

    test('a large phase number is bigger, as on the wedding day band', function () {
        $document = renderComponent('<x-fasenummer :nummer="5" groot />');
        $badge = $document->querySelector('div.tl__badge');

        expect($badge?->getAttribute('style'))->toBe('background:#E0D0E0;color:#401838;width:100px;height:124px')
            ->and($badge?->querySelector('span')?->getAttribute('style'))->toBe('font-size:54px');
    });

    test('a phase number below one is rejected', function () {
        expect(fn () => $this->blade('<x-fasenummer :nummer="0" />'))
            ->toThrow(ViewException::class, 'Het fasenummer moet 1 of hoger zijn, niet [0]');
    });
});

describe('briefje', function () {
    test('a note is tilted by its rotation and keeps extra styles after its own', function () {
        $document = renderComponent('<x-briefje kleur="mos" :draaiing="3" style="min-height:190px"><p>Tekst</p></x-briefje>');
        $briefje = $document->querySelector('div');

        expect($briefje?->getAttribute('class'))->toBe('note tilt')
            ->and($briefje?->getAttribute('style'))->toBe('--r:3deg;background:#E3E6D8;transform:rotate(3deg); min-height:190px;');
    });

    test('a note with a href is a link that does not straighten on hover', function () {
        $document = renderComponent('<x-briefje kleur="lila" :draaiing="-4" href="mailto:romy@vertrouwdag.nl">Mail</x-briefje>');
        $briefje = $document->querySelector('a');

        expect($briefje?->getAttribute('class'))->toBe('note')
            ->and($briefje?->getAttribute('style'))->toBe('background:#E0D0E0;color:#401838;transform:rotate(-4deg)');
    });
});

describe('review', function () {
    test('a review shows only the parts it is given', function () {
        $document = renderComponent(<<<'BLADE'
            <x-review>
                <x-slot:label>Collega uit de trouwbranche</x-slot:label>
                <x-slot:citaat data-cms-field="citaat">"Fijn samengewerkt."</x-slot:citaat>
                <x-slot:naam>Sanne, Bloemenwinkel</x-slot:naam>
            </x-review>
            BLADE);
        $review = $document->querySelector('figure');

        expect($review?->getAttribute('class'))->toBe('review')
            ->and($review?->querySelector('.review__label')?->textContent)->toBe('Collega uit de trouwbranche')
            ->and($review?->querySelector('blockquote[data-cms-field="citaat"]')?->textContent)->toBe('"Fijn samengewerkt."')
            ->and($review?->querySelector('figcaption')?->textContent)->toBe('Sanne, Bloemenwinkel')
            ->and($review?->querySelector('p.eb, img'))->toBeNull();
    });

    test('a large review is tilted and can carry the monogram', function () {
        $document = renderComponent(<<<'BLADE'
            <x-review groot zegel>
                <x-slot:kop>Kiezen voor wat mijn hart al lang zei</x-slot:kop>
                <x-slot:citaat>Het antwoord was er al heel lang.</x-slot:citaat>
            </x-review>
            BLADE);
        $review = $document->querySelector('figure');

        expect($review?->getAttribute('class'))->toBe('review review--groot')
            ->and($review?->getAttribute('style'))->toBe('transform:rotate(-1.5deg)')
            ->and($review?->querySelector('p.eb')?->textContent)->toBe('Kiezen voor wat mijn hart al lang zei')
            ->and($review?->querySelector('img.review__seal')?->getAttribute('aria-hidden'))->toBe('true')
            ->and($review?->querySelector('figcaption'))->toBeNull();
    });

    test('only a collapsible review puts its quote in a text that folds in', function () {
        $document = renderComponent(<<<'BLADE'
            <x-review inklapbaar>
                <x-slot:citaat data-cms-field="citaat">"Fijn samengewerkt."</x-slot:citaat>
                <x-slot:naam>Sanne</x-slot:naam>
            </x-review>
            <x-review>
                <x-slot:citaat>"Ook fijn."</x-slot:citaat>
            </x-review>
            BLADE);
        [$collapsible, $plain] = [$document->querySelectorAll('figure')->item(0), $document->querySelectorAll('figure')->item(1)];

        expect($collapsible?->querySelector('.read-more > blockquote[data-cms-field="citaat"]')?->textContent)->toBe('"Fijn samengewerkt."')
            ->and($collapsible?->querySelector('.read-more + .read-more__toggle + figcaption'))->not->toBeNull()
            ->and($plain?->querySelector('blockquote')?->parentElement)->toBe($plain)
            ->and($plain?->querySelector('.read-more, .read-more__toggle'))->toBeNull();
    });
});

describe('read-more', function () {
    test('the text is followed by a hidden button that read-more.js shows when the text is longer than the fold', function () {
        $document = renderComponent(<<<'BLADE'
            <x-read-more class="extra"><p>Een lange tekst.</p></x-read-more>
            BLADE);
        $text = $document->querySelector('div.read-more');
        $toggle = $text?->nextElementSibling;

        expect($text?->getAttribute('class'))->toBe('read-more extra')
            ->and($text?->hasAttribute('data-read-more'))->toBeTrue()
            ->and($text?->querySelector('p')?->textContent)->toBe('Een lange tekst.')
            ->and($toggle?->tagName)->toBe('BUTTON')
            ->and($toggle?->getAttribute('type'))->toBe('button')
            ->and($toggle?->getAttribute('aria-expanded'))->toBe('false')
            ->and($toggle?->hasAttribute('hidden'))->toBeTrue()
            ->and(platteTekst($toggle?->querySelector('.read-more__expand')))->toBe(__('read-more.expand'))
            ->and(platteTekst($toggle?->querySelector('.read-more__collapse')))->toBe(__('read-more.collapse'));
    });
});

describe('brand-image', function () {
    test('a brand image offers a narrow and a wide size, so the browser picks the one its place needs', function () {
        metGebouwdeFotos();

        $document = renderComponent('<x-brand-image name="logo-groen" sizes="(max-width:1040px) 92px, 112px" alt="vertrouwdag" class="logo" />');
        $img = $document->querySelector('img');

        expect($img?->getAttribute('src'))->toMatch('#/build/assets/logo-groen-320-[\w-]+\.webp$#')
            ->and($img?->getAttribute('srcset'))->toMatch('#^\S+/logo-groen-200-[\w-]+\.webp 200w, \S+/logo-groen-320-[\w-]+\.webp 320w$#')
            ->and($img?->getAttribute('sizes'))->toBe('(max-width:1040px) 92px, 112px')
            ->and($img?->getAttribute('width'))->toBe('320')
            ->and($img?->getAttribute('height'))->toBe('161')
            ->and($img?->getAttribute('alt'))->toBe('vertrouwdag')
            ->and($img?->getAttribute('class'))->toBe('logo');
    });
});

describe('monogram', function () {
    test('the monogram is decoration: it has an alt text for search engines, but screen readers skip it', function () {
        metGebouwdeFotos();

        $document = renderComponent('<x-monogram sizes="60px" class="review__seal" style="width:60px" />');
        $img = $document->querySelector('img');

        expect($img?->getAttribute('src'))->toMatch('#/build/assets/monogram-groen-240-[\w-]+\.webp$#')
            ->and($img?->getAttribute('sizes'))->toBe('60px')
            ->and($img?->getAttribute('alt'))->toBe('Monogram van vertrouwdag')
            ->and($img?->getAttribute('aria-hidden'))->toBe('true')
            ->and($img?->getAttribute('class'))->toBe('review__seal')
            ->and($img?->getAttribute('style'))->toContain('width:60px');
    });
});

describe('faq-item', function () {
    test('a question is only open when asked', function (bool $open) {
        $document = renderComponent(<<<'BLADE'
            <x-faq-item :open="$open">
                <x-slot:vraag>Wat kost een weddingplanner?</x-slot:vraag>
                <x-slot:antwoord><p>Bekijk <a href="/diensten">de diensten</a>.</p></x-slot:antwoord>
            </x-faq-item>
            BLADE, ['open' => $open]);
        $vraag = $document->querySelector('details.faq');

        expect($vraag?->hasAttribute('open'))->toBe($open)
            ->and($vraag?->querySelector('summary')?->textContent)->toBe('Wat kost een weddingplanner?')
            ->and($vraag?->querySelector('p a')?->getAttribute('href'))->toBe('/diensten');
    })->with([
        'open' => true,
        'dicht' => false,
    ]);
});

describe('kruimelpad', function () {
    test('the breadcrumb links to the pages above in order and ends with the current place as text', function () {
        $document = renderComponent('<x-kruimelpad :links="[\'Home\' => \'/\', \'Blog\' => \'/blog\']" huidig="Archief" data-reveal />');
        $kruimelpad = $document->querySelector('nav.crumbs[aria-label="Kruimelpad"]');
        $links = $kruimelpad?->querySelectorAll('a');

        expect(platteTekst($kruimelpad))->toBe('Home · Blog · Archief')
            ->and($links)->toHaveCount(2)
            ->and($links->item(1)->getAttribute('href'))->toBe('/blog')
            ->and($kruimelpad?->hasAttribute('data-reveal'))->toBeTrue();
    });
});

describe('chip', function () {
    test('a chip with a href is a link without a pressed state', function () {
        $document = renderComponent('<x-chip href="/blog/archief#planning">Planning</x-chip>');
        $chip = $document->querySelector('a.chip');

        expect($chip?->getAttribute('href'))->toBe('/blog/archief#planning')
            ->and($chip?->hasAttribute('aria-pressed'))->toBeFalse();
    });

    test('a chip without a href is a filter button that is pressed when active', function () {
        $document = renderComponent('<x-chip actief data-filter="alles">Alles</x-chip><x-chip data-filter="budget">Budget</x-chip>');
        $chips = $document->querySelectorAll('button.chip[type="button"]');

        expect($chips->item(0)->getAttribute('aria-pressed'))->toBe('true')
            ->and($chips->item(0)->getAttribute('data-filter'))->toBe('alles')
            ->and($chips->item(1)->getAttribute('aria-pressed'))->toBe('false');
    });
});

describe('blogkaart', function () {
    test('a published blog is a link to its article with its topic, title and intro', function () {
        $blog = new Blog('Wanneer *begin* je?', 'Een vroeg begin geeft rust.', Blogcategorie::Planning, 6, '/foto.jpg', 'Bruidspaar bij een meer', url('/blog/wanneer'));

        $document = renderComponent('<x-blogkaart :blog="$blog" />', ['blog' => $blog]);
        $kaart = $document->querySelector('a.pol');

        expect($kaart?->getAttribute('href'))->toBe(url('/blog/wanneer'))
            ->and($kaart?->getAttribute('data-cat'))->toBe('planning')
            ->and($kaart?->hasAttribute('data-post'))->toBeTrue()
            ->and($kaart?->classList->contains('pol--soon'))->toBeFalse()
            ->and($kaart?->querySelector('img')?->getAttribute('alt'))->toBe('Bruidspaar bij een meer')
            ->and($kaart?->querySelector('.pol__txt .eb')?->textContent)->toBe('Planning · 6 min')
            ->and($kaart?->querySelector('h3 em')?->textContent)->toBe('begin')
            ->and($kaart?->querySelector('.pol__txt p')?->textContent)->toBe('Een vroeg begin geeft rust.');
    });

    test('the photo of a blog with narrower sizes lets the browser choose one, and decodes off the main thread', function () {
        $blog = new Blog('Titel', 'Intro', Blogcategorie::Budget, null, '/foto.webp', 'Foto', srcset: '/320w.webp 320w, /foto.webp 1920w');

        $foto = renderComponent('<x-blogkaart :blog="$blog" />', ['blog' => $blog])->querySelector('img');

        expect($foto?->getAttribute('srcset'))->toBe('/320w.webp 320w, /foto.webp 1920w')
            ->and($foto?->getAttribute('sizes'))->not->toBeEmpty()
            ->and($foto?->getAttribute('decoding'))->toBe('async');
    });

    test('the photo of a blog without narrower sizes has no srcset and no sizes', function () {
        $blog = new Blog('Titel', 'Intro', Blogcategorie::Budget, null, '/foto.jpg', 'Foto');

        $foto = renderComponent('<x-blogkaart :blog="$blog" />', ['blog' => $blog])->querySelector('img');

        expect($foto?->hasAttribute('srcset'))->toBeFalse()
            ->and($foto?->hasAttribute('sizes'))->toBeFalse();
    });

    test('the intro of a blog shows its line breaks', function () {
        $blog = new Blog('Titel', "Eerste regel\nTweede regel", Blogcategorie::Budget, null, '/foto.jpg', 'Foto');

        $document = renderComponent('<x-blogkaart :blog="$blog" />', ['blog' => $blog]);

        expect($document->querySelectorAll('.pol__txt p br'))->toHaveCount(1);
    });

    test('a blog to come is a card without a link and with a duller photo', function () {
        $blog = new Blog('Locaties', 'Binnenkort.', Blogcategorie::Locaties, null, '/foto.jpg', 'Foto', binnenkort: true);

        $document = renderComponent('<x-blogkaart :blog="$blog" />', ['blog' => $blog]);

        expect($document->querySelector('a'))->toBeNull()
            ->and($document->querySelector('article.pol.pol--soon')?->getAttribute('data-cat'))->toBe('locaties');
    });

    test('the cards tilt in turn and the middle one of every three hangs lower', function (int $positie, string $stijl) {
        $blog = new Blog('Titel', 'Intro', Blogcategorie::Budget, null, '/foto.jpg', 'Foto');

        $document = renderComponent('<x-blogkaart :blog="$blog" :positie="$positie" />', ['blog' => $blog, 'positie' => $positie]);

        expect($document->querySelector('.pol')?->getAttribute('style'))->toBe($stijl);
    })->with([
        [0, 'transform:rotate(-2.5deg)'],
        [1, 'transform:rotate(2deg);margin-top:28px'],
        [2, 'transform:rotate(-1.5deg)'],
        [3, 'transform:rotate(-2.5deg)'],
    ]);
});

describe('cta-split', function () {
    test('the closing block links to the meeting from the config and slides in', function () {
        $document = renderComponent(<<<'BLADE'
            <x-cta-split :kop="$kop" data-cms-strip="12" />
            BLADE, ['kop' => kop('Nog een *vraag?*')]);
        $blok = $document->querySelector('section.cta-split[data-cms-strip="12"]');
        $knop = $blok?->querySelector('.cta-split__txt a.btn.btn--l');

        expect($blok?->querySelector('.cta-split__txt')?->getAttribute('data-reveal'))->toBe('text')
            ->and($blok?->querySelector('.cta-split__photo')?->getAttribute('data-reveal'))->toBe('photo')
            ->and($blok?->querySelector('h2[data-cms-field="kop"] em')?->textContent)->toBe('vraag?')
            ->and($blok?->querySelector('.cta-split__txt p, .cta-split__txt svg'))->toBeNull()
            ->and($blok?->querySelector('.cta-split__photo')?->hasAttribute('style'))->toBeFalse()
            ->and($knop?->getAttribute('href'))->toBe(url(config('vertrouwdag.cta.pad')))
            ->and(platteTekst($knop))->toBe(config('vertrouwdag.cta.label'));
    });

    test('the large closing block has a taller photo, a heart, a text and a heading the size of every h2', function () {
        $document = renderComponent(<<<'BLADE'
            <x-cta-split :kop="$kop" :foto-hoogte="480" hart groot>
                <x-slot:tekst>Dat zoeken we samen uit.</x-slot:tekst>
            </x-cta-split>
            BLADE, ['kop' => kop('Twijfelen jullie *welk pakket?*')]);

        expect($document->querySelector('.cta-split__photo')?->getAttribute('style'))->toBe('min-height:480px')
            ->and($document->querySelector('.cta-split__txt > svg'))->not->toBeNull()
            ->and($document->querySelector('.cta-split__txt > p')?->textContent)->toBe('Dat zoeken we samen uit.')
            ->and($document->querySelector('.cta-split__txt h2')?->getAttribute('class'))->toBe('h2')
            ->and($document->querySelector('.cta-split__txt h2')?->hasAttribute('style'))->toBeFalse();
    });
});

describe('lopende-band', function () {
    test('the marquee shows every text once, hidden from screen readers', function () {
        $document = renderComponent('<x-lopende-band :teksten="[\'Punctueel\', \'Oog voor detail\']" />');
        $band = $document->querySelector('.marquee[aria-hidden="true"] .marquee__track');

        expect($band?->querySelectorAll('span'))->toHaveCount(2)
            ->and($band?->querySelector('span:last-of-type')?->textContent)->toBe('Oog voor detail')
            ->and($band?->querySelectorAll('svg'))->toHaveCount(2);
    });
});

describe('stapel-bolletjes', function () {
    test('the deck dots have one dot per card with the first one on', function () {
        $document = renderComponent('<x-stapel-bolletjes :aantal="3" licht />');
        $bolletjes = $document->querySelector('.deck-dots.deck-dots--licht[aria-hidden="true"]');

        expect($bolletjes?->querySelectorAll('span'))->toHaveCount(3)
            ->and($bolletjes?->querySelectorAll('span.is-on'))->toHaveCount(1)
            ->and($bolletjes?->firstElementChild?->getAttribute('class'))->toBe('is-on');
    });
});

describe('strips', function () {
    test('every strip is rendered with the view of its type, in order', function () {
        $strips = [
            new Strip('a', 'cta', ['kop' => kop('Zullen we *kennismaken?*'), 'tekst' => 'Een half uur.']),
            new Strip('b', 'lopende-band', ['teksten' => [['id' => null, 'tekst' => 'Punctueel']]]),
        ];

        $document = renderComponent('<x-strips :strips="$strips" />', ['strips' => $strips]);

        expect(attributenVan($document->querySelectorAll('[data-cms-strip]'), 'data-cms-strip'))->toBe(['a', 'b'])
            ->and($document->querySelector('[data-cms-strip="a"]')?->getAttribute('class'))->toBe('cta-split')
            ->and($document->querySelector('[data-cms-strip="b"]')?->getAttribute('class'))->toBe('marquee');
    });
});

describe('json-ld', function () {
    test('the structured data is valid json in a script that a value cannot close', function () {
        $data = ['@type' => 'ProfessionalService', 'name' => 'vertrouwdag</script><script>alert(1)</script>', 'url' => 'https://vertrouwdag.nl/'];

        $document = renderComponent('<x-json-ld :data="$data" />', ['data' => $data]);
        $scripts = $document->querySelectorAll('script');

        expect($scripts)->toHaveCount(1)
            ->and($scripts->item(0)->getAttribute('type'))->toBe('application/ld+json')
            ->and(json_decode($scripts->item(0)->textContent, true))->toBe($data);
    });
});

describe('checklist-formulier', function () {
    test('the form asks for a first name, an email address and consent, and shows a thank you note', function () {
        $document = renderComponent('<x-checklist-formulier />');
        $formulier = $document->querySelector('form#checklist-form[method="post"]');

        expect(attributenVan($formulier?->querySelectorAll('input[required]'), 'name'))->toBe(['voornaam', 'email', 'avg'])
            ->and($formulier?->querySelector('input[name="email"]')?->getAttribute('type'))->toBe('email')
            ->and($formulier?->querySelector('input[name="trouwdatum"]'))->toBeNull()
            ->and($formulier?->querySelector('.check a')?->getAttribute('href'))->toBe(url('/privacyverklaring'))
            ->and(platteTekst($formulier?->querySelector('.check')))->toBe('Ik ontvang de checklist en af en toe een mail van vertrouwdag. Afmelden kan altijd. Lees de privacyverklaring.')
            ->and($formulier?->querySelector('button[type="submit"]')?->textContent)->toBe('Stuur mij de checklist')
            ->and($formulier?->getAttribute('data-bedankt'))->not->toBeEmpty()
            ->and($formulier?->querySelector('.form-msg[role="status"]')?->hasAttribute('hidden'))->toBeTrue();
    });

    test('the form posts the signup with a csrf token and hides the honeypot from people', function () {
        $document = renderComponent('<x-checklist-formulier />');
        $form = $document->querySelector('form#checklist-form');
        $honeypot = $form?->querySelector('input[name="website"]');

        expect($form?->getAttribute('action'))->toBe(route('checklist.signup'))
            ->and($form?->querySelector('input[name="_token"]')?->getAttribute('type'))->toBe('hidden')
            ->and($honeypot?->getAttribute('tabindex'))->toBe('-1')
            ->and($honeypot?->getAttribute('autocomplete'))->toBe('off')
            ->and($honeypot?->closest('[aria-hidden="true"]'))->not->toBeNull();
    });

    test('the form can ask for an optional wedding date', function () {
        $document = renderComponent('<x-checklist-formulier trouwdatum />');
        $datum = $document->querySelector('input[name="trouwdatum"]');

        expect($datum?->getAttribute('type'))->toBe('date')
            ->and($datum?->hasAttribute('required'))->toBeFalse();
    });

    test('the form starts with the introduction it is given and keeps extra attributes', function () {
        $document = renderComponent('<x-checklist-formulier class="cl-form"><p class="eb">Gratis checklist</p></x-checklist-formulier>');
        $formulier = $document->querySelector('form');

        expect($formulier?->getAttribute('class'))->toBe('cl-form')
            ->and($formulier?->firstElementChild?->textContent)->toBe('Gratis checklist');
    });
});

test('a component rejects an unknown variant, colour or service and names it', function (string $template, string $melding) {
    expect(fn () => $this->blade($template))->toThrow(ViewException::class, $melding);
})->with([
    'knop' => ['<x-knop variant="roze">Bekijk</x-knop>', 'De knop kent geen variant [roze]'],
    'dienstkaart' => ['<x-dienstkaart kleur="roze" dienst="dag" />', 'De dienstkaart kent geen kleur [roze]'],
    'dienstkaart zonder bekende dienst' => ['<x-dienstkaart kleur="lila" dienst="goud" />', 'De dienstkaart kent geen dienst [goud]'],
    'stapkaart' => ['<x-stapkaart nummer="1" kleur="roze" />', 'De stapkaart kent geen kleur [roze]'],
    'briefje' => ['<x-briefje kleur="roze">Tekst</x-briefje>', 'Het briefje kent geen kleur [roze]'],
]);
