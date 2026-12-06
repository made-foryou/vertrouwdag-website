@use('App\Cms\FooterMenu')
@use('App\Support\Menulink')
@php($pageLinks = Menulink::footer(FooterMenu::Pages))
<footer class="site-footer">
    <div class="wrap site-footer__grid">
        <div class="site-footer__col" style="gap:18px">
            <x-brand-image name="logo-cream" sizes="(max-width:720px) 104px, 152px" class="site-footer__logo" alt="vertrouwdag" />
            <p style="font-size:22px;font-style:italic">Jullie dag in vertrouwde handen</p>
        </div>
        <div class="site-footer__col">
            <p class="eb">Contact</p>
            <x-mail-link>{{ config('vertrouwdag.email') }}</x-mail-link>
            <x-whatsapp-link>WhatsApp</x-whatsapp-link>
            <a href="{{ config('vertrouwdag.instagram') }}" target="_blank" rel="noopener">Instagram</a>
            <span>Werkgebied: Zuid-Holland en omgeving</span>
        </div>
        {{-- Romy fills both columns on the pages screen of the CMS (App\Cms\FooterMenu). Without pages the first column is left out; the second keeps the cookie settings. --}}
        @if ($pageLinks !== [])
            <nav class="site-footer__col" aria-label="Footer">
                <p class="eb">Pagina's</p>
                @foreach ($pageLinks as $link)
                    <a href="{{ url($link->pad) }}">{{ $link->label }}</a>
                @endforeach
            </nav>
        @endif
        <nav class="site-footer__col" aria-label="Goed om te weten">
            <p class="eb">Goed om te weten</p>
            @foreach (Menulink::footer(FooterMenu::Legal) as $link)
                <a href="{{ url($link->pad) }}">{{ $link->label }}</a>
            @endforeach
            <button type="button" class="linkbtn" data-cookie-open>Cookie-instellingen</button>
        </nav>
    </div>
    <div class="wrap site-footer__bottom">
        <span>© {{ now()->year }} vertrouwdag @if (filled(config('vertrouwdag.kvk'))) · KvK {{ config('vertrouwdag.kvk') }} @endif</span>
        <a href="{{ config('vertrouwdag.credit.url') }}" target="_blank" rel="noopener">{{ config('vertrouwdag.credit.label') }}</a>
    </div>
</footer>
