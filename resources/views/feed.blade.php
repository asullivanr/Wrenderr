<div class="feed">
    <div class="feed-bar">
        <strong>Posts</strong>
        <a href="/rss.xml">Subscribe via RSS</a>
    </div>
    @forelse($posts as $post)
        <article>
            <time datetime="{{ date(DATE_ATOM, $post->published) }}">{{ date('d M Y', $post->published) }}</time>
            <div>
                @if($post->featured)<strong>Featured</strong>@endif
                @if($post->category)<small>{{ $post->category }}</small>@endif
                <h2><a href="{{ \App\Writing::url($post) }}">{{ $post->title }}</a></h2>
                @if($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
            </div>
        </article>
    @empty
        <p>No posts yet.</p>
    @endforelse
    @if($posts->hasPages())
        <nav class="feed-bar" aria-label="Blog pages">
            @unless($posts->onFirstPage())<a rel="prev" href="?page={{ $posts->currentPage()-1 }}">Previous</a>@endunless
            <span>Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>
            @if($posts->hasMorePages())<a rel="next" href="?page={{ $posts->currentPage()+1 }}">Next</a>@endif
        </nav>
    @endif
</div>
