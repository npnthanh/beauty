<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Thời trang · Sắc đẹp · Sức khỏe') — {{ $settings['store_name'] ?? 'JaJu Boutique' }}</title>
    <meta name="description" content="@yield('description', 'JaJu Boutique — Thời trang, sắc đẹp và sức khỏe. Khám phá những lựa chọn chăm sóc bản thân phong cách Hàn Quốc tại Mỹ và Việt Nam.')">
    <link rel="icon" href="{{ $settings['logo'] }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/inter.css">
    <link rel="stylesheet" href="/assets/jaju/shop.css?v={{ @filemtime(public_path('assets/jaju/shop.css')) ?: time() }}">
    <script src="/assets/jaju/shop.js?v={{ @filemtime(public_path('assets/jaju/shop.js')) ?: time() }}" defer></script>
</head>
<body>
<a class="skip" href="#main">Đến nội dung</a>

@if(View::hasSection('auth_layout'))
<!-- Clean Minimalist Auth Header (No distraction, logo + back link) -->
<header class="auth-minimal-header">
    <div class="container auth-minimal-inner">
        <a class="wordmark auth-minimal-brand" href="/" aria-label="JaJu Boutique trang chủ">
            <img src="{{ $settings['logo'] }}" alt="Logo JaJu Boutique">
            <span class="brand-text">
                <span class="brand-name">JaJu</span>
                <small class="brand-sub">BOUTIQUE</small>
            </span>
        </a>
        <a href="/" class="auth-minimal-back-btn">
            <svg class="btn-arrow-left-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M12.667 8H3.333M7.333 12L3.333 8l4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Quay về cửa hàng</span>
        </a>
    </div>
</header>
@else
<!-- Top Announcement Ribbon (Modern Luxury Style) -->
<div class="announcement">
    <div class="container announcement-inner">
        <div class="announcement-left">
            <span class="announcement-badge">FREESHIP</span>
            <span class="announcement-msg">
                @if(\App\Support\Shop::country() === 'US')
                    <span class="mobile-only">Đơn từ <b>$100</b> · Ship nhanh</span>
                    <span class="desktop-only">Miễn phí giao hàng nội địa Mỹ từ <b>$100</b> · Ship nhanh trong ngày</span>
                @else
                    <span class="mobile-only">Đơn từ <b>1.000.000 ₫</b> · Đồng kiểm</span>
                    <span class="desktop-only">Miễn phí giao hàng toàn quốc từ <b>1.000.000 ₫</b> · Đồng kiểm khi nhận</span>
                @endif
            </span>
        </div>
        <div class="announcement-right">
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}" class="announcement-phone desktop-only">
                @include('jaju.icon', ['name' => 'phone'])
                <span>Hotline: <b>{{ $settings['phone'] }}</b></span>
            </a>
            <!-- Custom Luxury Market Dropdown (No native select) -->
            <div class="custom-market-dropdown" data-market-dropdown>
                <button type="button" class="market-dropdown-toggle" data-market-toggle aria-expanded="false" aria-label="Chọn thị trường và tiền tệ">
                    <span class="flag-icon">{{ \App\Support\Shop::country()==='US' ? '🇺🇸' : '🇻🇳' }}</span>
                    <span class="market-current-label">
                        <span class="mobile-only">{{ \App\Support\Shop::country()==='US' ? 'USD' : 'VND' }}</span>
                        <span class="desktop-only">{{ \App\Support\Shop::country()==='US' ? 'Mỹ (USD $)' : 'Việt Nam (VND ₫)' }}</span>
                    </span>
                    <svg class="chevron-arrow" width="10" height="6" viewBox="0 0 10 6" fill="none"><path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <div class="market-dropdown-menu" data-market-menu aria-hidden="true">
                    <div class="dropdown-menu-header">Thị trường &amp; Tiền tệ</div>
                    <form action="/market" method="post" class="market-dropdown-form">
                        @csrf
                        <button type="submit" name="market" value="US" @class(['market-option-btn', 'active' => \App\Support\Shop::country()==='US'])>
                            <span class="option-flag">🇺🇸</span>
                            <div class="option-meta">
                                <b>Hoa Kỳ (Mỹ)</b>
                                <small>Đô la Mỹ · USD ($)</small>
                            </div>
                            @if(\App\Support\Shop::country()==='US')
                                <span class="option-check">✓</span>
                            @endif
                        </button>
                        <button type="submit" name="market" value="VN" @class(['market-option-btn', 'active' => \App\Support\Shop::country()==='VN'])>
                            <span class="option-flag">🇻🇳</span>
                            <div class="option-meta">
                                <b>Việt Nam</b>
                                <small>Đồng Việt Nam · VND (₫)</small>
                            </div>
                            @if(\App\Support\Shop::country()==='VN')
                                <span class="option-check">✓</span>
                            @endif
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Header -->
<header class="site-header" data-site-header>
    <div class="container header-main">
        <!-- Mobile Left: Hamburger Button -->
        <button class="mobile-toggle mobile-only" aria-label="Mở menu điều hướng" aria-expanded="false" data-drawer-open>
            @include('jaju.icon', ['name' => 'menu'])
        </button>

        <!-- Brand Wordmark / Logo -->
        <a class="wordmark" href="/" aria-label="JaJu Boutique trang chủ">
            <img src="{{ $settings['logo'] }}" alt="Logo JaJu Boutique">
            <span class="brand-text">
                <span class="brand-name">JaJu</span>
                <small class="brand-sub">BOUTIQUE</small>
            </span>
        </a>

        <!-- Desktop Search Form with Live Search Dropdown -->
        <div class="search-form-wrapper desktop-only">
            <form class="header-search desktop-search" action="/shop" role="search" data-search-form autocomplete="off">
                <label class="sr-only" for="header-q">Tìm sản phẩm</label>
                <input id="header-q" name="q" placeholder="Tìm kiếm sản phẩm (kem dưỡng, collagen, chống nắng, thời trang...)" value="{{ request('q') }}" data-search-input>
                <button aria-label="Tìm kiếm">
                    @include('jaju.icon', ['name' => 'search'])
                    <span class="search-btn-text">Tìm kiếm</span>
                </button>
            </form>
            <!-- Live Search Autocomplete Dropdown -->
            <div class="live-search-dropdown" data-live-search-dropdown aria-hidden="true"></div>
        </div>

        <!-- Actions: Contact, Account, Cart -->
        <div class="header-actions">
            <div class="header-contact desktop-only">
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">
                    <div class="contact-icon-bubble">
                        @include('jaju.icon', ['name' => 'phone'])
                    </div>
                    <div class="action-text">
                        <small>Tư vấn trực tiếp</small>
                        <b>{{ $settings['phone'] }}</b>
                    </div>
                </a>
            </div>

            <a href="{{ auth()->check() ? '/account' : '/login' }}" class="action-item desktop-only" aria-label="Tài khoản">
                <div class="user-icon-bubble">
                    @include('jaju.icon', ['name' => 'user'])
                </div>
                <div class="action-text">
                    <small>{{ auth()->check() ? 'Thành viên' : 'Tài khoản' }}</small>
                    <b>{{ auth()->check() ? explode(' ', auth()->user()->name)[0] : 'Đăng nhập' }}</b>
                </div>
            </a>

            <!-- Mobile Search Icon Trigger -->
            <button class="mobile-search-btn mobile-only" aria-label="Mở tìm kiếm" data-toggle-search>
                @include('jaju.icon', ['name' => 'search'])
            </button>

            <!-- Cart Link (triggers Cart Drawer on click) -->
            <a href="/cart" class="cart-link" aria-label="Giỏ hàng" data-open-cart-drawer>
                <div class="cart-icon-wrap">
                    @include('jaju.icon', ['name' => 'bag'])
                    <b class="cart-count" data-cart-count-badge>{{ array_sum(session('cart', [])) }}</b>
                </div>
                <div class="action-text cart-text-info desktop-only">
                    <small>Giỏ hàng</small>
                    <b class="cart-title">Xem giỏ</b>
                </div>
            </a>
        </div>
    </div>

    <!-- Mobile Quick Search Box with Live Search Dropdown -->
    <div class="mobile-search-wrap" data-mobile-search>
        <form class="mobile-search-form" action="/shop" role="search" data-search-form autocomplete="off">
            <label class="sr-only" for="mobile-q">Tìm kiếm sản phẩm</label>
            <div class="mobile-search-inner">
                @include('jaju.icon', ['name' => 'search'])
                <input id="mobile-q" name="q" placeholder="Tìm kem dưỡng, collagen, áo định hình..." value="{{ request('q') }}" data-search-input>
                @if(request('q'))
                    <a href="/shop" class="mobile-search-clear" aria-label="Xoá tìm kiếm">✕</a>
                @endif
                <button type="submit" class="mobile-search-submit">Tìm</button>
            </div>
            <!-- Mobile Live Search Autocomplete Dropdown -->
            <div class="live-search-dropdown mobile" data-live-search-dropdown aria-hidden="true"></div>
        </form>
    </div>

    <!-- Desktop Navigation Menu Bar -->
    <div class="nav-bar-wrapper desktop-only">
        <nav class="container main-nav" aria-label="Điều hướng chính">
            @foreach(\Illuminate\Support\Facades\DB::table('jaju_menus')->where('active', true)->orderBy('sort')->get() as $menu)
                <a href="{{ $menu->url }}" @class(['nav-link', 'active' => request()->getPathInfo() === parse_url($menu->url, PHP_URL_PATH)])>{{ $menu->name }}</a>
            @endforeach
            <a href="/shop?sale=1" class="nav-link sale-link">
                <span>Ưu đãi hôm nay</span>
                <span class="sale-badge">SALE</span>
            </a>
        </nav>
    </div>
</header>

<!-- Mobile Navigation Drawer (Offcanvas Menu) -->
<div class="mobile-drawer-overlay" data-drawer-overlay></div>
<aside class="mobile-drawer" data-drawer aria-hidden="true">
    <div class="drawer-header">
        <a class="wordmark drawer-wordmark" href="/">
            <img src="{{ $settings['logo'] }}" alt="JaJu Logo">
            <span class="brand-text">
                <span class="brand-name">JaJu</span>
                <small class="brand-sub">BOUTIQUE</small>
            </span>
        </a>
        <button class="drawer-close" aria-label="Đóng menu" data-drawer-close>✕</button>
    </div>

    <!-- Drawer User Greeting -->
    <div class="drawer-user-card">
        <div class="drawer-user-avatar">
            @include('jaju.icon', ['name' => 'user'])
        </div>
        <div class="drawer-user-meta">
            @if(auth()->check())
                <span class="drawer-greeting">Xin chào,</span>
                <b>{{ auth()->user()->name }}</b>
                <a href="/account" class="drawer-account-link">
                    <span>Quản lý tài khoản</span>
                    <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            @else
                <span class="drawer-greeting">Chào mừng bạn đến với JaJu,</span>
                <div class="drawer-auth-btns">
                    <a href="/login" class="drawer-auth-btn primary">Đăng nhập</a>
                    <a href="/register" class="drawer-auth-btn outline">Đăng ký</a>
                </div>
            @endif
        </div>
    </div>

    <!-- Drawer Market / Currency Selector -->
    <div class="drawer-section">
        <div class="drawer-section-title">Thị trường mua hàng</div>
        <form action="/market" method="post" class="drawer-market-selector">
            @csrf
            <button type="submit" name="market" value="US" @class(['market-pill', 'active' => \App\Support\Shop::country()==='US'])>
                <span class="flag">🇺🇸</span>
                <span>Hoa Kỳ · USD ($)</span>
            </button>
            <button type="submit" name="market" value="VN" @class(['market-pill', 'active' => \App\Support\Shop::country()==='VN'])>
                <span class="flag">🇻🇳</span>
                <span>Việt Nam · VND (₫)</span>
            </button>
        </form>
    </div>

    <!-- Drawer Main Navigation Links -->
    <div class="drawer-section">
        <div class="drawer-section-title">Khám phá JaJu Boutique</div>
        <nav class="drawer-nav">
            <a href="/" @class(['drawer-link', 'active' => request()->is('/')])>
                <span class="drawer-icon">🏠</span>
                <span>Trang chủ</span>
            </a>
            <a href="/shop" @class(['drawer-link', 'active' => request()->is('shop') && !request('sale')])>
                <span class="drawer-icon">🛍️</span>
                <span>Tất cả sản phẩm</span>
            </a>
            <a href="/shop?sale=1" @class(['drawer-link', 'sale', 'active' => request('sale') == '1'])>
                <span class="drawer-icon">🔥</span>
                <span>Ưu đãi Hot hôm nay</span>
                <span class="sale-badge">SALE</span>
            </a>
            @foreach(\Illuminate\Support\Facades\DB::table('jaju_categories')->where('active', true)->whereNull('parent_id')->orderBy('sort')->get() as $cat)
                <a href="/collections/{{ $cat->slug }}" @class(['drawer-link', 'active' => request()->is('collections/'.$cat->slug)])>
                    <span class="drawer-icon">✦</span>
                    <span>{{ $cat->name }}</span>
                </a>
            @endforeach
            <a href="/journal" @class(['drawer-link', 'active' => request()->is('journal*')])>
                <span class="drawer-icon">📝</span>
                <span>Góc làm đẹp &amp; Sức khỏe</span>
            </a>
            <a href="/contact" @class(['drawer-link', 'active' => request()->is('contact')])>
                <span class="drawer-icon">💌</span>
                <span>Liên hệ tư vấn cùng Admin</span>
            </a>
        </nav>
    </div>

    <!-- Drawer Hotline & Support -->
    <div class="drawer-footer-contact">
        <div class="drawer-support-title">Tư vấn trực tiếp 24/7</div>
        <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}" class="drawer-phone-btn">
            @include('jaju.icon', ['name' => 'phone'])
            <span>Hotline Mỹ: <b>{{ $settings['phone'] }}</b></span>
        </a>
        @if($settings['phone_vn'] ?? null)
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone_vn']) }}" class="drawer-phone-btn vn">
                @include('jaju.icon', ['name' => 'phone'])
                <span>Hotline VN: <b>{{ $settings['phone_vn'] }}</b></span>
            </a>
        @endif
        <div class="drawer-address-text">{{ $settings['address'] }}</div>
    </div>
</aside>
@endif

@if(($settings['demo'] ?? false) && !View::hasSection('auth_layout'))
    <div class="demo-bar">✦ Bản trải nghiệm JaJu Boutique — Thời trang, Sắc đẹp & Sức khỏe Hàn Quốc phục vụ tại Mỹ & Việt Nam.</div>
@endif

<main id="main">
    @include('jaju.messages')
    @yield('content')
</main>

@if(View::hasSection('auth_layout'))
<!-- Minimalist Auth Footer -->
<footer class="auth-minimal-footer">
    <div class="container auth-minimal-footer-inner">
        <span>© {{ date('Y') }} {{ $settings['store_name'] }}. Bảo mật thông tin chuẩn SSL 256-bit.</span>
        <div class="auth-minimal-links">
            <a href="/policies/quyen-rieng-tu">Chính sách bảo mật</a>
            <span class="dot">·</span>
            <a href="/policies/giao-hang">Chính sách vận chuyển</a>
            <span class="dot">·</span>
            <a href="/contact">Liên hệ hỗ trợ</a>
        </div>
    </div>
</footer>
@else
<!-- 4-Pillar Trust & Service Guarantee Strip (Thabero Style) -->
<section class="care-strip">
    <div class="container care-grid">
        <div class="care-item">
            <div class="care-icon">
                @include('jaju.icon', ['name' => 'truck'])
            </div>
            <div class="care-content">
                <b>Giao hàng Mỹ &amp; Việt Nam</b>
                <small>Freeship từ $150 tại Mỹ · Giao hàng toàn quốc VN</small>
            </div>
        </div>
        <div class="care-item">
            <div class="care-icon">
                @include('jaju.icon', ['name' => 'shield'])
            </div>
            <div class="care-content">
                <b>100% Chính hãng Hàn Quốc</b>
                <small>Nguồn gốc rõ ràng từ các thương hiệu K-Beauty uy tín</small>
            </div>
        </div>
        <div class="care-item">
            <div class="care-icon">
                @include('jaju.icon', ['name' => 'heart'])
            </div>
            <div class="care-content">
                <b>Tư vấn tận tâm 24/7</b>
                <small>Admin người Việt tại Houston TX hỗ trợ chu đáo</small>
            </div>
        </div>
        <div class="care-item">
            <div class="care-icon">
                @include('jaju.icon', ['name' => 'check'])
            </div>
            <div class="care-content">
                <b>Đổi trả 14 ngày</b>
                <small>Chính sách minh bạch, bảo vệ tối đa quyền lợi khách hàng</small>
            </div>
        </div>
    </div>
</section>

<!-- Footer (Thabero Style) -->
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <a class="wordmark footer-brand" href="/">
                <img src="{{ $settings['logo'] }}" alt="Logo JaJu Boutique">
                <span class="brand-text">
                    <span class="brand-name">JaJu</span>
                    <small class="brand-sub">BOUTIQUE</small>
                </span>
            </a>
            <p class="footer-tagline">{{ $settings['tagline'] }}</p>
            <p class="footer-desc">Thời trang định hình, mỹ phẩm và thực phẩm chăm sóc sức khỏe chuẩn Hàn. Được sáng lập và chọn lọc bởi người Việt tại Mỹ, mang lại trải nghiệm an tâm trọn vẹn.</p>
            <div class="footer-contact-info">
                <p><strong>Hotline Mỹ:</strong> <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></p>
                @if($settings['phone_vn'] ?? null)
                    <p><strong>Hotline VN:</strong> <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone_vn']) }}">{{ $settings['phone_vn'] }}</a></p>
                @endif
                <p><strong>Địa chỉ:</strong> {{ $settings['address'] }}</p>
            </div>
        </div>

        <div class="footer-col">
            <h3>Danh mục sản phẩm</h3>
            <a href="/collections/thoi-trang">Thời trang &amp; Vóc dáng</a>
            <a href="/collections/sac-dep">Sắc đẹp &amp; K-Beauty</a>
            <a href="/collections/suc-khoe">Sức khỏe &amp; Dinh dưỡng</a>
            <a href="/shop?sale=1">Sản phẩm khuyến mãi</a>
            <a href="/journal">Góc làm đẹp &amp; Sức khỏe</a>
        </div>

        <div class="footer-col">
            <h3>Chăm sóc khách hàng</h3>
            <a href="/policies/giao-hang">Chính sách vận chuyển</a>
            <a href="/policies/doi-tra">Chính sách đổi trả 14 ngày</a>
            <a href="/policies/quyen-rieng-tu">Chính sách bảo mật</a>
            <a href="/account">Tra cứu đơn hàng</a>
            <a href="/contact">Liên hệ tư vấn</a>
        </div>

        <div class="footer-col footer-newsletter-col">
            <h3>Đăng ký nhận ưu đãi</h3>
            <p>Nhận ngay mã giảm giá <b>10%</b> cho đơn hàng đầu tiên cùng thông tin ưu đãi mới nhất.</p>
            <form action="/contact" method="post" class="footer-newsletter-form">
                @csrf
                <input type="hidden" name="name" value="Khách nhận ưu đãi">
                <input type="hidden" name="subject" value="Đăng ký nhận tin &amp; mã giảm giá">
                <input type="hidden" name="message" value="Đăng ký nhận thông tin khuyến mãi và mã giảm giá 10% từ JaJu Boutique.">
                <div class="newsletter-input-group">
                    <input type="email" name="email" placeholder="Nhập địa chỉ email của bạn..." required>
                    <button type="submit" aria-label="Đăng ký">Đăng ký</button>
                </div>
            </form>
            <div class="footer-social">
                <span>Kết nối cùng JaJu:</span>
                <a href="{{ $settings['facebook'] }}" target="_blank" rel="noopener" class="social-badge">Facebook Fanpage ↗</a>
            </div>
        </div>
    </div>

    <div class="footer-payment-strip">
        <div class="container footer-payment-inner">
            <span class="payment-title">Phương thức thanh toán chấp nhận:</span>
            <div class="payment-pills">
                <span class="pay-pill">🇺🇸 Zelle (832-419-9799)</span>
                <span class="pay-pill">🇺🇸 Venmo (@Van-Than-1)</span>
                <span class="pay-pill">🇻🇳 Chuyển khoản Vietcombank</span>
                <span class="pay-pill">🇻🇳 Ship COD toàn quốc</span>
                <span class="pay-pill">💳 Visa / Mastercard</span>
                <span class="pay-pill">🍎 Apple Pay / Google Pay</span>
            </div>
        </div>
    </div>

    <div class="container footer-bottom">
        <span>© {{ date('Y') }} {{ $settings['store_name'] }}. All rights reserved. Thương mại điện tử K-Fashion, K-Beauty &amp; Wellness chuẩn Hàn.</span>
        <span>Phục vụ khách hàng tại Hoa Kỳ &amp; Việt Nam</span>
    </div>
</footer>

<a class="floating-contact" href="/contact" aria-label="Liên hệ tư vấn">
    @include('jaju.icon', ['name' => 'mail'])
    <span>Tư vấn 24/7 ✦</span>
</a>

<!-- Mobile Bottom Navigation Bar (App-like standard) -->
<nav class="mobile-bottom-nav" aria-label="Thanh điều hướng dưới">
    <a href="/" @class(['bottom-nav-item', 'active' => request()->is('/')])>
        <span class="nav-icon-wrap">
            @include('jaju.icon', ['name' => 'leaf'])
        </span>
        <span class="nav-label">Trang chủ</span>
    </a>
    <a href="/shop" @class(['bottom-nav-item', 'active' => (request()->is('shop') || request()->is('collections*')) && !request('sale')])>
        <span class="nav-icon-wrap">
            @include('jaju.icon', ['name' => 'grid'])
        </span>
        <span class="nav-label">Cửa hàng</span>
    </a>
    <a href="/shop?sale=1" @class(['bottom-nav-item', 'sale-item', 'active' => request('sale') == '1'])>
        <span class="nav-icon-wrap">
            @include('jaju.icon', ['name' => 'star'])
            <span class="sale-dot"></span>
        </span>
        <span class="nav-label">Ưu đãi</span>
    </a>
    <a href="/cart" @class(['bottom-nav-item', 'active' => request()->is('cart')]) data-open-cart-drawer>
        <span class="nav-icon-wrap">
            @include('jaju.icon', ['name' => 'bag'])
            @if(array_sum(session('cart', [])) > 0)
                <span class="bottom-cart-badge" data-cart-count-badge>{{ array_sum(session('cart', [])) }}</span>
            @endif
        </span>
        <span class="nav-label">Giỏ hàng</span>
    </a>
    <a href="{{ auth()->check() ? '/account' : '/login' }}" @class(['bottom-nav-item', 'active' => request()->is('account') || request()->is('login') || request()->is('register')])>
        <span class="nav-icon-wrap">
            @include('jaju.icon', ['name' => 'user'])
        </span>
        <span class="nav-label">{{ auth()->check() ? 'Cá nhân' : 'Tài khoản' }}</span>
    </a>
</nav>

<!-- Mini Cart Slide-over Drawer -->
<div class="cart-drawer-overlay" data-cart-drawer-overlay></div>
<aside class="cart-drawer" data-cart-drawer aria-hidden="true">
    <div class="cart-drawer-header">
        <div class="cart-drawer-title-wrap">
            <span class="cart-drawer-icon">@include('jaju.icon', ['name' => 'bag'])</span>
            <h3>Giỏ hàng (<span data-cart-drawer-count>{{ array_sum(session('cart', [])) }}</span>)</h3>
        </div>
        <button class="cart-drawer-close" aria-label="Đóng giỏ hàng" data-cart-drawer-close>✕</button>
    </div>

    <!-- Free Shipping Progress Tracker -->
    <div class="cart-free-shipping-bar" data-free-shipping-wrap>
        <div class="free-shipping-text" data-free-shipping-text>
            <span class="shipping-icon">🚚</span>
            <span>Đang tính toán mức miễn phí vận chuyển...</span>
        </div>
        <div class="free-shipping-track">
            <div class="free-shipping-fill" data-free-shipping-fill style="width: 0%"></div>
        </div>
    </div>

    <!-- Cart Items List / Empty Container -->
    <div class="cart-drawer-body" data-cart-drawer-items>
        <div class="cart-drawer-empty" data-cart-drawer-empty>
            <div class="cart-empty-icon">🛍️</div>
            <h4>Giỏ hàng của bạn đang trống</h4>
            <p>Khám phá ngay các bộ sưu tập mỹ phẩm, thời trang & thực phẩm sức khỏe chính hãng Hàn Quốc.</p>
            <a href="/shop" class="btn btn-primary" data-cart-drawer-close>Khám phá sản phẩm</a>
        </div>
    </div>

    <!-- Cart Drawer Footer -->
    <div class="cart-drawer-footer" data-cart-drawer-footer>
        <div class="cart-drawer-summary">
            <div class="drawer-summary-row">
                <span>Tạm tính:</span>
                <b data-cart-drawer-subtotal>{{ \App\Support\Shop::money(0) }}</b>
            </div>
            <div class="drawer-shipping-note">
                <small>Phí vận chuyển và khuyến mãi áp dụng tại bước thanh toán.</small>
            </div>
        </div>
        <div class="cart-drawer-actions">
            <a href="/checkout" class="btn btn-primary full btn-drawer-checkout">
                <span>Tiến hành đặt hàng</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </a>
            <a href="/cart" class="btn btn-outline full btn-drawer-viewcart">Xem toàn bộ giỏ hàng</a>
        </div>
    </div>
</aside>
@endif

<!-- Global Toast Notification Container -->
<div class="toast-container" data-toast-container aria-live="polite"></div>
</body>
</html>
