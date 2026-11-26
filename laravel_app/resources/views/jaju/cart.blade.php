@extends('jaju.layout')
@section('title', 'Giỏ hàng')

@section('content')
<div class="container section">
    <div class="breadcrumb"><a href="/">Trang chủ</a> / Giỏ hàng</div>

    <div class="section-heading">
        <div>
            <span class="eyebrow">YOUR LITTLE JOYS</span>
            <h1>Giỏ hàng của bạn</h1>
        </div>
        <a class="text-link" href="/shop" style="display: inline-flex; align-items: center; gap: 4px;">
            <span>Tiếp tục khám phá sản phẩm</span>
            <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </div>

    @if(count($items))
        <div class="checkout-grid">
            <div>
                <form action="/cart" method="post">
                    @csrf
                    @method('PATCH')
                    @foreach($items as $item)
                        <div class="cart-item">
                            <a href="/products/{{ $item->slug }}" class="cart-item-img-link">
                                <img src="{{ $item->image }}" alt="{{ $item->product_name }}">
                            </a>
                            <div class="cart-item-details">
                                <h3><a href="/products/{{ $item->slug }}">{{ $item->product_name }}</a></h3>
                                <p class="muted">{{ $item->name }}</p>
                                <div class="cart-item-price">{{ \App\Support\Shop::money($item->price) }}</div>
                                @if($item->quantity > $item->stock || $item->status !== 'active')
                                    <p class="error-text">Không đủ hàng trong kho hoặc sản phẩm đã ngừng bán.</p>
                                @endif
                            </div>
                            <div class="cart-item-actions">
                                <div class="cart-qty-stepper">
                                    <button type="button" class="cart-step-btn" data-cart-minus aria-label="Giảm số lượng">−</button>
                                    <input type="number" name="quantities[{{ $item->id }}]" value="{{ $item->quantity }}" min="0" max="50" class="cart-qty-input" aria-label="Số lượng {{ $item->product_name }}">
                                    <button type="button" class="cart-step-btn" data-cart-plus aria-label="Tăng số lượng">+</button>
                                </div>
                                <button type="button" class="cart-item-remove-btn" data-remove-cart-item aria-label="Xoá sản phẩm">
                                    Xóa
                                </button>
                            </div>
                        </div>
                    @endforeach
                    <div class="cart-update-bar">
                        <button class="btn btn-outline" type="submit">Cập nhật giỏ hàng</button>
                    </div>
                </form>
            </div>

            <aside class="summary-card">
                <h2>Tóm tắt đơn hàng</h2>
                @include('jaju.totals')
                <a class="btn full" href="/checkout">
                    <span>Tiến hành đặt hàng</span>
                    <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <p class="muted small" style="margin-top: 14px; text-align: center;">
                    Phí giao áp dụng theo thị trường {{ \App\Support\Shop::country() === 'US' ? 'Mỹ' : 'Việt Nam' }} đã chọn.
                </p>
                @include('jaju.coupon')
            </aside>
        </div>
    @else
        <div class="empty-state">
            @include('jaju.icon', ['name' => 'bag'])
            <h2>Một chiếc giỏ đang chờ những điều yêu thích</h2>
            <p>Hãy khám phá những sản phẩm thời trang, làm đẹp và chăm sóc sức khỏe phong cách Hàn Quốc.</p>
            <a class="btn" href="/shop">Khám phá bộ sưu tập</a>
        </div>
    @endif
</div>
@endsection
