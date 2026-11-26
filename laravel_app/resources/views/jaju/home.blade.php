@extends('jaju.layout')

@section('content')
@php($hero = $banners->first())

<!-- Hero Banner (Thabero Commerce Style) -->
<section class="commerce-hero">
    <div class="container hero-inner">
        <div class="hero-content-box">
            <div class="hero-badge">
                <span class="badge-dot"></span>
                <span>K-BEAUTY &amp; HEALTHCARE CHÍNH HÃNG HÀN QUỐC</span>
            </div>
            <h1 class="hero-headline">{!! nl2br(e($hero->title ?? "Thời Trang · Sắc Đẹp\n& Chăm Sóc Sức Khỏe")) !!}</h1>
            <p class="hero-subtext">{{ $hero->subtitle ?? 'Mỹ phẩm cao cấp, thời trang định hình và thực phẩm bổ sung sức khỏe chuẩn nội địa Hàn. Tuyển chọn trực tiếp từ Houston TX, vận chuyển nhanh chóng tại Mỹ và Việt Nam.' }}</p>
            
            <div class="hero-coupon-pill">
                <span class="pill-label">Ưu đãi chào mừng:</span>
                <span class="pill-code">WELCOME10</span>
                <span class="pill-desc">Giảm ngay 10% cho đơn hàng đầu tiên</span>
            </div>

            <div class="hero-cta-group">
                <a class="btn btn-primary" href="{{ $hero->link ?? '/shop' }}">
                    <span>{{ $hero->button ?? 'Mua sắm ngay' }}</span>
                    <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
                <a class="btn btn-outline" href="/shop?sale=1">
                    <span>Xem sản phẩm Sale 🔥</span>
                </a>
            </div>
        </div>

        <div class="hero-media-box">
            <div class="hero-image-card">
                <img src="{{ $hero->image ?? '/assets/jaju/brand-floral.png' }}" alt="{{ $hero->title ?? 'JaJu Boutique' }}" fetchpriority="high">
                <div class="hero-floating-badge">
                    <span class="badge-icon">✦</span>
                    <div>
                        <b>100% Nội Địa Hàn</b>
                        <small>Chính hãng · Giao US &amp; VN</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Quick Category Story Bar (Mobile Only) -->
<div class="mobile-story-categories mobile-only">
    <div class="story-scroll-track">
        <a href="/shop?sale=1" class="story-item hot-story">
            <div class="story-avatar fire-glow">
                <span>🔥</span>
            </div>
            <span class="story-label">Hot SALE</span>
        </a>
        @foreach($categories as $cat)
            <a href="/collections/{{ $cat->slug }}" class="story-item">
                <div class="story-avatar">
                    <img src="{{ $cat->image }}" alt="{{ $cat->name }}" loading="lazy">
                </div>
                <span class="story-label">{{ Str::limit($cat->name, 14) }}</span>
            </a>
        @endforeach
    </div>
</div>

<!-- Category Showcase: Shop By Category (Thabero Style) -->
<section class="section category-showcase container">
    <div class="section-header-row">
        <div>
            <h2 class="section-title">Danh Mục Nổi Bật</h2>
            <p class="section-subtitle">Lựa chọn giải pháp phù hợp nhất cho làn da và sức khỏe của bạn</p>
        </div>
        <a class="section-more-link" href="/shop">
            <span>Xem tất cả danh mục</span>
            <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </a>
    </div>

    <div class="category-cards-grid">
        @foreach($categories as $i => $category)
            <a href="/collections/{{ $category->slug }}" class="category-tile">
                <div class="category-tile-image">
                    <img src="{{ $category->image }}" alt="{{ $category->name }}" loading="lazy">
                </div>
                <div class="category-tile-info">
                    <h3 class="category-tile-name">{{ $category->name }}</h3>
                    <p class="category-tile-desc">{{ $category->description }}</p>
                    <span class="category-tile-action">
                        <span>Xem bộ sưu tập</span>
                        <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </div>
            </a>
        @endforeach
    </div>
</section>

<!-- Featured Deals & Products (Thabero Supply Grid Style) -->
<section class="section featured-products-section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <div class="section-pre-title">SẢN PHẨM TUYỂN CHỌN</div>
                <h2 class="section-title">Sản Phẩm Bán Chạy &amp; Ưu Đãi Hot</h2>
            </div>
            <a class="section-more-link" href="/shop">
                <span>Xem toàn bộ sản phẩm</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>

        <div class="product-grid">
            @foreach($products as $product)
                @include('jaju.card')
            @endforeach
        </div>
    </div>
</section>

<!-- Promotional Mid Banners (If any exist) -->
@if($banners->count() > 1)
    <section class="container promo-banners-section">
        <div class="promo-banners-grid">
            @foreach($banners->skip(1) as $banner)
                <a href="{{ $banner->link }}" class="promo-banner-card">
                    <img src="{{ $banner->image }}" alt="{{ $banner->title }}" loading="lazy">
                    <div class="promo-banner-overlay">
                        <h3>{{ $banner->title }}</h3>
                        <p>{{ $banner->subtitle }}</p>
                        <span class="promo-btn">
                            <span>{{ $banner->button }}</span>
                            <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

<!-- Authentic Story & Houston Admin Connection (Thabero Real E-Commerce Style) -->
<section class="section container">
    <div class="about-feature-box">
        <div class="about-feature-image">
            <img src="/assets/jaju/brand-original.png" alt="JaJu Boutique Houston" loading="lazy">
        </div>
        <div class="about-feature-content">
            <span class="about-badge">VỀ JAJU BOUTIQUE</span>
            <h2>Mang Giá Trị Sức Khỏe &amp; Sắc Đẹp Chuẩn Hàn Đến Gia Đình Bạn</h2>
            <p>JaJu Boutique ra đời từ sự thấu hiểu sâu sắc của người Việt định cư tại Houston, Texas. Chúng mình hiểu rằng vẻ đẹp rạng rỡ của người phụ nữ luôn bắt nguồn từ một cơ thể khỏe khoắn và tinh thần yêu đời.</p>
            <p>Mỗi hộp trà thảo mộc, collagen thủy phân, hũ kem dưỡng Ohui/Whoo/Sulwhasoo hay từng chiếc áo định hình tại JaJu đều được trải nghiệm và kiểm nghiệm thực tế trước khi gửi đến tay khách hàng tại cả Mỹ và Việt Nam.</p>
            <div class="about-highlights">
                <div class="highlight-item">
                    <b>🇺🇸 Trực tiếp tại Houston, TX</b>
                    <span>Tư vấn qua điện thoại 832-419-9799, hỗ trợ Zelle &amp; Venmo nhanh gọn.</span>
                </div>
                <div class="highlight-item">
                    <b>🇻🇳 Kết nối quê nhà trọn vẹn</b>
                    <span>Giao hàng tận nơi tại Việt Nam, chuyển khoản ngân hàng và COD thuận tiện.</span>
                </div>
            </div>
            <a class="btn btn-primary" href="/contact">
                <span>Liên hệ tư vấn cùng Admin</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>
    </div>
</section>

<!-- Blog & Wellness Guides (Thabero Style) -->
<section class="section blog-section">
    <div class="container">
        <div class="section-header-row">
            <div>
                <div class="section-pre-title">GÓC CHIA SẺ</div>
                <h2 class="section-title">Bí Quyết Làm Đẹp &amp; Sống Khỏe</h2>
            </div>
            <a class="section-more-link" href="/journal">
                <span>Xem tất cả bài viết</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
        </div>

        <div class="journal-grid">
            @foreach($posts as $post)
                <article class="journal-card">
                    <a href="/journal/{{ $post->slug }}" class="journal-thumb">
                        <img src="{{ $post->image }}" alt="{{ $post->title }}" loading="lazy">
                    </a>
                    <div class="journal-content">
                        <span class="journal-date">{{ date('d/m/Y', strtotime($post->created_at)) }} · Góc JaJu</span>
                        <h3 class="journal-title">
                            <a href="/journal/{{ $post->slug }}">{{ $post->title }}</a>
                        </h3>
                        <p class="journal-excerpt">{{ $post->excerpt }}</p>
                        <a href="/journal/{{ $post->slug }}" class="journal-read-more">
                            <span>Đọc tiếp</span>
                            <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- Quick Consultation CTA Strip -->
<section class="consultation-banner">
    <div class="container consultation-inner">
        <div class="consultation-text">
            <h2>Bạn Cần Tư Vấn Sản Phẩm Phù Hợp Với Làn Da &amp; Cơ Địa?</h2>
            <p>Đội ngũ chuyên viên JaJu tại Mỹ luôn sẵn sàng đồng hành, tư vấn liệu trình phù hợp và hướng dẫn chi tiết 24/7.</p>
        </div>
        <div class="consultation-actions">
            <a class="btn btn-white" href="/contact">
                <span>Nhận tư vấn miễn phí</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a class="btn btn-trans" href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">Gọi ngay: {{ $settings['phone'] }}</a>
        </div>
    </div>
</section>
@endsection
