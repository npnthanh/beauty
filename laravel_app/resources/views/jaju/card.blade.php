<article class="product-card">
    <div class="product-badge-wrap">
        @if(!$product->stock)
            <span class="product-tag sold-tag">Tạm hết</span>
        @elseif($product->compare_price > $product->price)
            @php($discount = round((1 - $product->price / $product->compare_price) * 100))
            <span class="product-tag sale-tag">@if($discount > 0)-{{ $discount }}%@else SALE @endif</span>
        @endif
        @if($product->featured ?? false)
            <span class="product-tag hot-tag">HOT</span>
        @endif
    </div>

    <a href="/products/{{ $product->slug }}" class="product-photo" aria-label="{{ $product->name }}">
        <div class="photo-inner">
            <img src="{{ $product->image }}" alt="{{ $product->name }}" loading="lazy" width="440" height="440">
        </div>
    </a>

    <div class="product-copy">
        <div class="product-brand">{{ $product->brand_name ?? $product->category_name }}</div>
        <h3 class="product-title">
            <a href="/products/{{ $product->slug }}" title="{{ $product->name }}">{{ $product->name }}</a>
        </h3>
        
        <div class="product-rating">
            <span class="stars">★★★★★</span>
            <span class="rating-count">5.0</span>
            <span class="rating-badge">Chính hãng</span>
        </div>

        <div class="product-price-row">
            <span class="price-current">{{ \App\Support\Shop::money($product->price ?? 0) }}</span>
            @if($product->compare_price > $product->price)
                <del class="price-compare">{{ \App\Support\Shop::money($product->compare_price) }}</del>
            @endif
        </div>

        <a href="/products/{{ $product->slug }}" class="btn-card-action">
            <span class="card-btn-text">Xem chi tiết</span>
            <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </div>
</article>
