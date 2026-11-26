@extends('jaju.layout')
@section('title', 'Góc JaJu')

@section('content')
<section class="page-intro">
    <div class="container">
        <span class="eyebrow">LITTLE STORIES, EVERYDAY INSPIRATION</span>
        <h1>Góc nhỏ của JaJu</h1>
        <p>Những chia sẻ chân thành về bí quyết dưỡng da chuẩn Hàn, liệu trình chăm sóc sức khỏe chủ động và phong cách sống cân bằng.</p>
    </div>
</section>

<section class="container section">
    <div class="journal-grid">
        @forelse($posts as $post)
            <article class="journal-card">
                <a href="/journal/{{ $post->slug }}">
                    <img src="{{ $post->image ?: '/assets/jaju/brand-floral.png' }}" alt="{{ $post->title }}">
                    <span class="eyebrow">GÓC JAJU · {{ date('d.m.Y', strtotime($post->created_at)) }}</span>
                    <h2>{{ $post->title }}</h2>
                    <p>{{ $post->excerpt }}</p>
                    <span class="text-link">Đọc câu chuyện →</span>
                </a>
            </article>
        @empty
            <div class="empty-state" style="grid-column: 1 / -1;">
                <p>Những bài viết chia sẻ mới đang được chuẩn bị.</p>
            </div>
        @endforelse
    </div>
    {{ $posts->links() }}
</section>
@endsection
