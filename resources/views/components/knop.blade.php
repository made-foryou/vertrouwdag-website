{{--
    Een knop uit het ontwerp. Met href een link, anders een <button>
    (standaard type="button"; geef type="submit" mee voor een formulier).

    link: the link of a Button field from the CMS, {href, target, rel}.
    <x-made-cms::link> prints it with its target and rel, so a link that
    opens in a new tab does so here too, and prints nothing for a link a
    visitor cannot open.

    variant: primair (groen), secundair (omlijnd), lila of aubergine.
    klein: de kleinere knop uit de header.
--}}
@props([
    'href' => null,
    'link' => null,
    'variant' => 'primair',
    'klein' => false,
])
@php
    $klassen = array_filter([
        'btn',
        match ($variant) {
            'primair' => null,
            'secundair' => 'btn--o',
            'lila' => 'btn--l',
            'aubergine' => 'btn--a',
            default => throw new \InvalidArgumentException("De knop kent geen variant [{$variant}]; kies primair, secundair, lila of aubergine."),
        },
        $klein ? 'btn--sm' : null,
    ]);
@endphp
@if ($link !== null)
    <x-made-cms::link :link="$link" {{ $attributes->class($klassen) }}>{{ $slot }}</x-made-cms::link>
@elseif ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($klassen) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->class($klassen)->merge(['type' => 'button']) }}>{{ $slot }}</button>
@endif
