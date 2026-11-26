@extends('catalog.layout')
@section('title', $product->title.' – THABERO LLC')
@section('content')
<p><a href="/">Trang chủ</a> / <a href="/search">Sản phẩm</a></p>
<div class="host-product">
    <img src="{{ $product->image_path }}" alt="{{ $product->title }}">
    <section>
        <h1>{{ $product->title }}</h1>
        @if($product->price_cents !== null)
            <p class="h2">${{ number_format($product->price_cents / 100, 2) }} USD</p>
        @endif
        <div class="rte">{!! $product->description_html !!}</div>
        <p class="host-notice">Thông tin từ danh mục đã lưu. Liên hệ cửa hàng để xác nhận chi tiết, giá và tình trạng hàng.</p>
        <a href="/pages/contact-us" class="btn">Liên hệ cửa hàng</a>
    </section>
</div>
@endsection
