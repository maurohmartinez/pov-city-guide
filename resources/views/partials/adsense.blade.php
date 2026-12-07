{{--
    In-feed AdSense unit. Renders nothing unless the publisher ID and the placement's slot are configured.
    Params: $placement (key of services.adsense.placements), $position (used for a stable wire:key).

    wire:ignore keeps Livewire re-renders (load more, filters) from wiping an already-filled ad,
    and the push is guarded so an <ins> is never initialised twice. Wrap it in an element with the
    `ad-slot` class: CSS hides that wrapper when Google has no ad, and the carousel is re-laid out.
--}}
@php($adSlot = config("services.adsense.placements.{$placement}.slot"))
@php($adLayoutKey = config("services.adsense.placements.{$placement}.layout_key"))
@if(config('services.adsense.client') && $adSlot)
    <div
        class="ad-unit card-surface rounded p-2 h-100"
        wire:key="ad-{{ $placement }}-{{ $position }}"
        wire:ignore
        x-data
        x-init="
            const ad = $el.querySelector('ins');
            if (! ad.dataset.adsbygoogleStatus) { (window.adsbygoogle = window.adsbygoogle || []).push({}); }
            new MutationObserver(() => {
                if (ad.dataset.adStatus === 'unfilled') { $el.closest('.swiper')?.swiper?.update(); }
            }).observe(ad, { attributes: true, attributeFilter: ['data-ad-status'] });
        "
    >
        <small class="d-block text-light text-uppercase mb-1" style="font-size: .65rem;">{{ __('common.advertisement') }}</small>
        <ins
            class="adsbygoogle"
            style="display:block"
            data-ad-client="{{ config('services.adsense.client') }}"
            data-ad-slot="{{ $adSlot }}"
            @if($adLayoutKey)
                data-ad-format="fluid"
                data-ad-layout-key="{{ $adLayoutKey }}"
            @else
                data-ad-format="auto"
                data-full-width-responsive="true"
            @endif
            @unless(app()->isProduction()) data-adtest="on" @endunless
        ></ins>
    </div>
@endif
