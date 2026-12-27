<section id="{{ $anchor }}" class="pb-section {{ \App\Builder\ViewHelper::themeClass($content['background_color'] ?? null) }}"
    style="background-color: {{ \App\Builder\ViewHelper::safeColor($content['background_color'] ?? null, '#111827') }}">
    <div class="pb-inner">
        @include('sections._heading', ['content' => $content])

        <div class="pb-videos">
            @foreach ($content['items'] ?? [] as $video)
                @php $embedUrl = \App\Builder\ViewHelper::youtubeEmbedUrl($video['youtube_url'] ?? null); @endphp
                <div class="pb-video">
                    <div class="pb-video__frame">
                        @if ($embedUrl)
                            <iframe src="{{ $embedUrl }}" title="{{ $video['caption'] ?? '영상' }}" loading="lazy"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                        @else
                            <div class="pb-video__soon">COMING SOON</div>
                        @endif
                    </div>
                    @if (! empty($video['caption']))
                        <p class="pb-video__caption">{{ $video['caption'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
