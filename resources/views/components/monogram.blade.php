{{--
    The monogram of vertrouwdag as a stamp or a seal. It is decoration, so
    screen readers skip it (aria-hidden). It still has an alt text, because
    SEO audits such as SE Ranking count an empty alt as missing.

    sizes: how wide the monogram is shown at its place (<x-brand-image>).
    The other attributes, such as class and style, go to the <img>.
--}}
@props([
    'sizes',
])
<x-brand-image name="monogram-groen" :sizes="$sizes" :alt="__('images.monogram')" aria-hidden="true" {{ $attributes }} />
