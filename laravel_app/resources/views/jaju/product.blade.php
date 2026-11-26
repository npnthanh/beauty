@extends('jaju.layout')
@section('title', $product->name)

@section('content')
<div class="container section">
    <div class="breadcrumb">
        <a href="/">Trang chủ</a> / 
        <a href="/collections/{{ $product->category_slug }}">{{ $product->category_name }}</a> / 
        <span>Chi tiết sản phẩm</span>
    </div>

    <div class="product-detail">
        <div>
            <div class="detail-photo">
                <img id="main-product-image" src="{{ $product->image }}" alt="{{ $product->name }}">
            </div>
            <div class="gallery">
                @foreach(array_filter(array_merge([$product->image], preg_split('/\R/', $product->gallery ?? ''))) as $img)
                    <button class="gallery-thumb" data-image="{{ trim($img) }}" aria-label="Xem hình sản phẩm">
                        <img src="{{ trim($img) }}" alt="Ảnh bổ sung {{ $product->name }}">
                    </button>
                @endforeach
            </div>
        </div>

        <div class="detail-copy">
            <span class="eyebrow">{{ $product->brand_name ?? $product->category_name }}</span>
            <h1>{{ $product->name }}</h1>
            <p class="detail-excerpt">{{ $product->excerpt }}</p>

            <form method="post" action="/cart" id="product-form" class="product-purchase-form" data-product-form>
                @csrf
                <div class="variant-selection-module">
                    <div class="variant-header-row">
                        <label class="variant-label" for="variant">Quy cách / Phân loại:</label>
                        <span class="variant-active-name" data-selected-variant-name>{{ $variants->first()?->name }}</span>
                    </div>

                    <!-- Modern Interactive Swatch Buttons -->
                    <div class="variant-swatches" role="radiogroup" aria-label="Lựa chọn phân loại sản phẩm">
                        @foreach($variants as $index => $variant)
                            <button type="button" 
                                    class="swatch-pill {{ $index === 0 ? 'active' : '' }} {{ !$variant->stock ? 'out-of-stock' : '' }}" 
                                    data-swatch-id="{{ $variant->id }}"
                                    data-price="{{ \App\Support\Shop::money($variant->price) }}"
                                    data-stock="{{ $variant->stock }}"
                                    data-name="{{ $variant->name }}"
                                    data-image="{{ $variant->image ?: $product->image }}"
                                    @disabled(!$variant->stock)>
                                <span class="swatch-pill-name">{{ $variant->name }}</span>
                                <span class="swatch-pill-price">{{ \App\Support\Shop::money($variant->price) }}</span>
                                @if(!$variant->stock)
                                    <span class="swatch-pill-badge">Hết</span>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <!-- Hidden sync select for form POST & accessibility -->
                    <select name="variant_id" id="variant" data-variant class="sr-only">
                        @foreach($variants as $variant)
                            <option value="{{ $variant->id }}" 
                                    data-price="{{ \App\Support\Shop::money($variant->price) }}" 
                                    data-stock="{{ $variant->stock }}" 
                                    data-name="{{ $variant->name }}"
                                    data-image="{{ $variant->image ?: $product->image }}" 
                                    @disabled(!$variant->stock)>
                                {{ $variant->name }} — {{ \App\Support\Shop::money($variant->price) }}{{ !$variant->stock ? ' · Hết hàng' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="detail-price-box">
                    <div class="detail-price-main">
                        <span class="detail-price" data-selected-price>{{ \App\Support\Shop::money($product->price ?? 0) }}</span>
                        @if($product->compare_price > $product->price)
                            <del class="detail-price-compare" data-selected-compare>{{ \App\Support\Shop::money($product->compare_price) }}</del>
                            @php($pDiscount = round((1 - $product->price / $product->compare_price) * 100))
                            <span class="detail-sale-badge" data-selected-discount>-{{ $pDiscount }}%</span>
                        @endif
                    </div>
                    <div class="stock-status-wrap">
                        <span class="stock-status {{ $product->stock ? 'in-stock' : 'out-of-stock' }}" data-stock-label>
                            <span class="stock-pulse-dot"></span>
                            <span>{{ $product->stock ? 'Còn hàng · Sẵn sàng giao ngay' : 'Sản phẩm tạm hết hàng' }}</span>
                        </span>
                    </div>
                </div>

                <div class="add-row">
                    <div class="quantity-picker">
                        <span class="qty-label">Số lượng:</span>
                        <div class="qty-stepper">
                            <button type="button" class="qty-btn" data-qty-minus aria-label="Giảm số lượng">−</button>
                            <input type="number" name="quantity" min="1" max="50" value="1" required data-qty-input>
                            <button type="button" class="qty-btn" data-qty-plus aria-label="Tăng số lượng">+</button>
                        </div>
                    </div>
                    <button class="btn btn-primary add-to-cart-btn" data-add-button @disabled(!$product->stock)>
                        @include('jaju.icon', ['name' => 'bag']) <span>Thêm vào giỏ hàng</span>
                    </button>
                </div>
            </form>

            <a class="btn btn-outline full" href="/contact?subject={{ urlencode('Tư vấn: ' . $product->name) }}">
                Nhờ Admin Houston tư vấn ↗
            </a>

            <div class="detail-benefits">
                <p>@include('jaju.icon', ['name' => 'truck']) Phục vụ tại Mỹ & Việt Nam — Vận chuyển an toàn, nhanh chóng</p>
                <p>@include('jaju.icon', ['name' => 'check']) Cam kết 100% chính hãng — Chuẩn chất lượng nội địa Hàn & Mỹ</p>
                <p>@include('jaju.icon', ['name' => 'heart']) Hỗ trợ đổi trả tận tâm theo chính sách cửa hàng</p>
            </div>
        </div>
    </div>

    <div class="product-info">
        <details open>
            <summary>Về sản phẩm & Công dụng</summary>
            <div class="prose">{{ $product->description }}</div>
        </details>

        @if($product->ingredients)
            <details>
                <summary>Thành phần & Nguồn gốc xuất xứ</summary>
                <div class="prose">{{ $product->ingredients }}</div>
            </details>
        @endif

        @if($product->usage)
            <details>
                <summary>Hướng dẫn sử dụng & Liệu trình hiệu quả</summary>
                <div class="prose">{{ $product->usage }}</div>
            </details>
        @endif

        <details>
            <summary>Chính sách vận chuyển & Đổi trả</summary>
            <p>Phí giao hàng được tính toán minh bạch theo khu vực ở bước đặt hàng. Đơn hàng từ Mỹ và Việt Nam được hỗ trợ đối soát chu đáo. <a href="/policies/giao-hang">Xem chính sách giao hàng</a> · <a href="/policies/doi-tra">Xem chính sách đổi trả & hoàn tiền</a>.</p>
        </details>
    </div>

    @if($related->count())
        <div class="section-heading">
            <div>
                <span class="eyebrow">CÓ THỂ BẠN SẼ THÍCH</span>
                <h2>Gợi ý chăm sóc thêm cho bạn</h2>
            </div>
        </div>
        <div class="product-grid">
            @foreach($related as $product)
                @include('jaju.card')
            @endforeach
        </div>
    @endif

    <!-- Mobile Sticky Buy Bar (appears when scrolling) -->
    <div class="mobile-sticky-buy mobile-only" data-sticky-buy>
        <div class="sticky-buy-thumb">
            <img src="{{ $product->image }}" alt="{{ $product->name }}">
        </div>
        <div class="sticky-buy-info">
            <span class="sticky-buy-name">{{ $product->name }}</span>
            <span class="sticky-buy-price" data-selected-price>{{ \App\Support\Shop::money($product->price ?? 0) }}</span>
        </div>
        <button type="button" class="btn btn-primary sticky-buy-btn" data-sticky-trigger @disabled(!$product->stock)>
            @include('jaju.icon', ['name' => 'bag']) <span>Mua ngay</span>
        </button>
    </div>
</div>
@endsection
