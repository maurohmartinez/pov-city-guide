<div class="article-text">
    {!! $value !!}
</div>

@push('after_styles')
    <style>
        .article-text, .article-text a {
            color: black;
        }
        .article-text a {
            text-decoration: underline;
        }
    </style>
@endpush
