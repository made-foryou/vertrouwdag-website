@use('App\Support\Menulink')
<header class="site-header">
    <div class="site-header__in">
        <a class="site-header__logo" href="{{ url('/') }}" aria-label="vertrouwdag, naar de homepage"><x-brand-image name="logo-groen" sizes="(max-width:1040px) 92px, 112px" alt="vertrouwdag" /></a>
        {{-- De knop staat vóór het menu, zodat Tab na het openen in het menu verdergaat. In het ontwerp staat hij erna. Op het scherm verandert er niets. --}}
        <button type="button" class="nav-toggle" aria-label="Menu openen" aria-expanded="false" aria-controls="site-nav">
            <svg width="20" height="14" viewBox="0 0 20 14" aria-hidden="true" fill="none" stroke="#401838" stroke-width="1.6" stroke-linecap="round"><path class="l1" d="M1 1h18"/><path class="l2" d="M1 7h18"/><path class="l3" d="M1 13h12"/></svg>
        </button>
        <nav id="site-nav" class="site-nav" aria-label="Hoofdmenu">
            @foreach (Menulink::hoofdmenu() as $link)
                @if ($link->submenu === [])
                    <a href="{{ url($link->pad) }}" @if ($link->marksCurrentPage(request())) aria-current="page" @endif>{{ $link->label }}</a>
                @else
                    {{-- A menu item with pages under it in the menu: modules/submenu.js opens the submenu with the toggle. --}}
                    <div class="nav-sub">
                        <a class="nav-sub__top" href="{{ url($link->pad) }}" @if ($link->marksCurrentPage(request())) aria-current="page" @endif>{{ $link->label }}</a>
                        <button type="button" class="nav-sub__btn" aria-expanded="false" aria-controls="submenu-{{ $loop->iteration }}" aria-label="{{ __('menu.submenu', ['label' => $link->label]) }}">
                            <svg width="10" height="7" viewBox="0 0 10 7" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 1.5l4 4 4-4"/></svg>
                        </button>
                        <div class="nav-sub__menu" id="submenu-{{ $loop->iteration }}">
                            @foreach ($link->submenu as $sublink)
                                <a href="{{ url($sublink->pad) }}" @if ($sublink->marksCurrentPage(request())) aria-current="page" @endif>{{ $sublink->label }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
            <x-knop :href="url(config('vertrouwdag.cta.pad'))">{{ config('vertrouwdag.cta.label') }}</x-knop>
        </nav>
        <x-knop :href="url(config('vertrouwdag.cta.pad'))" klein class="site-header__cta">{{ config('vertrouwdag.cta.label') }}</x-knop>
    </div>
</header>
