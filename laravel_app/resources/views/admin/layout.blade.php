<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tổng quan') · JaJu Admin</title>
    <link rel="icon" href="/assets/jaju/brand-floral.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/inter.css">
    <link rel="stylesheet" href="/assets/jaju/shop.css">
    <link rel="stylesheet" href="/assets/jaju/admin.css">
    <script src="/assets/jaju/shop.js" defer></script>
</head>
<body class="admin-body">
<aside class="admin-sidebar no-print" data-admin-sidebar>
    <div class="sidebar-top">
        <a href="/admin" class="admin-brand">
            <img src="{{ $settings['logo'] }}" alt="JaJu">
            <span class="brand-info">
                <span class="brand-title">JaJu</span>
                <small class="brand-tag">BOUTIQUE / ADMIN</small>
            </span>
        </a>
        <button class="sidebar-toggle-btn desktop-only" data-toggle-sidebar aria-label="Thu gọn sidebar" title="Thu gọn / Mở rộng">
            <span>‹</span>
        </button>
        <button class="sidebar-close-btn mobile-only" data-toggle-sidebar aria-label="Đóng menu" title="Đóng menu">
            <span>✕</span>
        </button>
    </div>

    @php
        $navGroups = [
            'BÁN HÀNG & KHÁCH HÀNG' => [
                'orders' => ['Đơn hàng', 'bag', '/admin/orders', \App\Support\Shop::pendingOrdersCount(), 'pending-badge'],
                'returns' => ['Đổi trả & hoàn tiền', 'truck', '/admin/returns', 0, ''],
                'customers' => ['Khách hàng', 'user', '/admin/customers', 0, ''],
            ],
            'KHO & SẢN PHẨM' => [
                'products' => ['Sản phẩm', 'box', '/admin/products', 0, ''],
                'variants' => ['Biến thể & giá bán', 'box', '/admin/variants', 0, ''],
                'inventory' => ['Kho hàng', 'box', '/admin/inventory', \App\Support\Shop::lowStockCount(), 'alert-badge'],
                'categories' => ['Danh mục', 'grid', '/admin/categories', 0, ''],
                'brands' => ['Thương hiệu', 'star', '/admin/brands', 0, ''],
            ],
            'MARKETING & NỘI DUNG' => [
                'coupons' => ['Khuyến mãi', 'heart', '/admin/coupons', 0, ''],
                'banners' => ['Banner', 'grid', '/admin/banners', 0, ''],
                'posts' => ['Bài viết & chính sách', 'edit', '/admin/posts', 0, ''],
                'menus' => ['Menu điều hướng', 'menu', '/admin/menus', 0, ''],
            ],
            'HỆ THỐNG & VẬN HÀNH' => [
                'dashboard' => ['Tổng quan', 'grid', '/admin', 0, ''],
                'reports' => ['Báo cáo', 'chart', '/admin/reports', 0, ''],
                'contacts' => ['Yêu cầu tư vấn', 'mail', '/admin/contacts', \App\Support\Shop::newContactsCount(), 'info-badge'],
                'staff' => ['Nhân viên & phân quyền', 'user', '/admin/staff', 0, ''],
                'settings' => ['Cấu hình website', 'settings', '/admin/settings', 0, ''],
                'audits' => ['Nhật ký hoạt động', 'edit', '/admin/audits', 0, ''],
            ],
        ];
    @endphp

    <nav aria-label="Chức năng quản trị" class="sidebar-nav">
        @foreach($navGroups as $groupLabel => $items)
            <div class="nav-group">
                <span class="sidebar-label">{{ $groupLabel }}</span>
                @foreach($items as $section => $nav)
                    @if(\App\Support\Shop::allowed($section))
                        @php($isActive = ($nav[2] === '/admin' ? request()->getPathInfo() === '/admin' : (request()->getPathInfo() === $nav[2] || str_starts_with(request()->getPathInfo(), $nav[2] . '/'))))
                        <a href="{{ $nav[2] }}" @class(['sidebar-link', 'active' => $isActive]) title="{{ $nav[0] }}">
                            <span class="sidebar-icon">@include('jaju.icon', ['name' => $nav[1]])</span>
                            <span class="sidebar-text">{{ $nav[0] }}</span>
                            @if(!empty($nav[3]) && $nav[3] > 0)
                                <span class="nav-badge {{ $nav[4] }}">{{ $nav[3] }}</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="sidebar-bottom">
        <span class="sidebar-version-tag">JaJu Admin v2.0 · Phục vụ Mỹ &amp; VN</span>
    </div>
</aside>
<div class="admin-sidebar-backdrop mobile-only" data-sidebar-backdrop></div>

<div class="admin-shell">
    <header class="admin-topbar no-print">
        <div class="topbar-left">
            <button class="mobile-sidebar-toggle mobile-only" data-toggle-sidebar aria-label="Menu">
                @include('jaju.icon', ['name' => 'menu'])
            </button>
            <div class="admin-breadcrumb-wrap">
                <span class="admin-breadcrumb">JaJu Boutique <span>/</span> <b>@yield('title', 'Tổng quan')</b></span>
            </div>
        </div>

        <div class="topbar-right">
            <span class="topbar-date-chip desktop-only">
                <span class="date-icon">📅</span>
                <span>{{ now()->format('d/m/Y') }}</span>
            </span>
            <div class="admin-user-card">
                <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                <div class="user-meta desktop-only">
                    <b>{{ auth()->user()->name }}</b>
                    <small>{{ \App\Support\Shop::label(auth()->user()->role) }}</small>
                </div>
                <form action="/logout" method="post" class="logout-form">
                    @csrf
                    <button class="topbar-logout-btn" aria-label="Đăng xuất" title="Đăng xuất">
                        @include('jaju.icon', ['name' => 'logout'])
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="admin-content">
        @include('jaju.messages')
        @yield('content')
    </main>

    <div class="admin-bottom no-print">
        <span>JaJu Boutique · Không gian quản trị thông minh</span>
        <span>Mỹ / Việt Nam · Quản lý tập trung USD / VND</span>
    </div>
</div>
</body>
</html>
