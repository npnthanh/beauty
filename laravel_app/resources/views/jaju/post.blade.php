@extends('jaju.layout')
@section('title', $post->title)

@section('content')
<article class="container article section">
    <div class="breadcrumb">
        <a href="/">Trang chủ</a> / 
        <span>{{ $post->type === 'policy' ? 'Chính sách' : 'Góc JaJu' }}</span>
    </div>

    <span class="eyebrow">{{ $post->type === 'policy' ? 'THÔNG TIN DÀNH CHO BẠN' : 'A LITTLE INSPIRATION' }}</span>
    <h1>{{ $post->title }}</h1>

    @if($post->excerpt)
        <p class="article-excerpt">{{ $post->excerpt }}</p>
    @endif

    @if($post->image)
        <img class="article-cover" src="{{ $post->image }}" alt="{{ $post->title }}">
    @endif

    <div class="prose">{{ $post->body }}</div>

    <div style="margin-top: 36px; padding-top: 24px; border-top: 1px solid var(--line-subtle);">
        <a class="text-link" href="{{ $post->type === 'policy' ? '/contact' : '/journal' }}">
            {{ $post->type === 'policy' ? 'Liên hệ nếu bạn cần hỗ trợ thêm →' : '← Trở về Góc JaJu' }}
        </a>
    </div>
</article>
@endsection
