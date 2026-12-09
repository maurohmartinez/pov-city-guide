{{-- Optional: pass $adPlacement to insert an ad after every Nth article. --}}
@php($adEvery = ad_interval($adPlacement ?? null))
<div class="position-relative my-5">
    <div class="row cards-lg-row">
        @foreach($articles->take(4) as $article)
            <div class="col-6 col-md-3 mb-4">
                @include('components.articles.hero', ['article' => $article, 'words' => 5])
            </div>
            @if($adEvery > 0 && $loop->iteration % $adEvery === 0)
                <div class="col-12 mb-4 ad-slot">
                    @include('partials.adsense', ['placement' => $adPlacement, 'position' => $loop->iteration])
                </div>
            @endif
        @endforeach
    </div>
</div>
