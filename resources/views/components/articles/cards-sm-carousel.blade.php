{{-- Optional: pass $adPlacement to insert an ad after every Nth article. --}}
@php($adEvery = isset($adPlacement) ? config("services.adsense.placements.{$adPlacement}.every") : 0)
{{--MOBILE--}}
<div class="position-relative my-5 @if($articles->count() <= 4) d-block d-md-none @endif">
    <div
        class="swiper px-4 cards-sm-swiper"
        data-swiper='{
            "spaceBetween": 25,
            "pagination": {
              "el": ".swiper-pagination",
              "clickable": false
            },
            "slidesPerView": 1.05,
            "breakpoints": {
              "992": {
                "slidesPerView": 2
              },
              "1200": {
                "slidesPerView": 3
              },
              "1400": {
                "slidesPerView": 4
              }
            }
        }'
    >
        <div class="swiper-wrapper">
            @foreach($articles as $article)
                <div class="swiper-slide h-auto no-opacity">
                    @include('components.articles.hero', ['article' => $article, 'words' => 5])
                </div>
                @if($adEvery > 0 && $loop->iteration % $adEvery === 0)
                    <div class="swiper-slide h-auto no-opacity ad-slot">
                        @include('partials.adsense', ['placement' => $adPlacement, 'position' => 'slide-' . $loop->iteration])
                    </div>
                @endif
            @endforeach
        </div>
        <div class="swiper-pagination position-static mt-3"></div>
    </div>
</div>

{{--DESKTOP - When LESS than or EQUAL to 4 events we show simple col-xx cards--}}
@if($articles->count() <= 4)
    <div class="d-none d-md-block">
        <div class="position-relative mt-4">
            <div class="row cards-lg-row">
                @foreach($articles as $article)
                    <div class="col-md-{{ $articles->count() === 4 ? 3 : 4 }} col-lg-3">
                        @include('components.articles.hero', ['article' => $article, 'words' => 5])
                    </div>
                    @if($adEvery > 0 && $loop->iteration % $adEvery === 0)
                        <div class="col-md-{{ $articles->count() === 4 ? 3 : 4 }} col-lg-3 ad-slot">
                            @include('partials.adsense', ['placement' => $adPlacement, 'position' => 'col-' . $loop->iteration])
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
@endif
