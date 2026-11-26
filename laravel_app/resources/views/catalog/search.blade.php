@extends('catalog.layout')
@section('title', 'Tìm kiếm – THABERO LLC')
@section('content')
<h1>Tìm kiếm sản phẩm</h1>
<form action="/search" method="get" role="search" class="host-search">
    <label for="q">Tên sản phẩm</label>
    <input type="search" id="q" name="q" value="{{ $query }}" maxlength="200">
    <button class="btn" type="submit">Tìm kiếm</button>
</form>
<p>{{ $products->total() }} sản phẩm trong dữ liệu đã lưu.</p>
<div class="host-grid">
    @foreach($products as $product)
        <a class="host-card" href="/products/{{ rawurlencode($product->slug) }}">
            <img src="{{ $product->image_path }}" alt="{{ $product->title }}" loading="lazy" width="300" height="300">
            <h2 class="h5">{{ $product->title }}</h2>
            @if($product->price_cents !== null)
                <p>${{ number_format($product->price_cents / 100, 2) }} USD</p>
            @endif
        </a>
    @endforeach
</div>
<nav class="host-pagination" aria-label="Phân trang">
    @if($products->previousPageUrl())<a class="btn" href="{{ $products->previousPageUrl() }}">Trang trước</a>@endif
    <span>Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
    @if($products->nextPageUrl())<a class="btn" href="{{ $products->nextPageUrl() }}">Trang sau</a>@endif
</nav>
@endsection
