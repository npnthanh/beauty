@extends('jaju.layout')
@section('title', $category->name ?? 'Bộ sưu tập')

@section('content')
<section class="page-intro">
    <div class="container">
        <div class="breadcrumb"><a href="/">Trang chủ</a> / {{ $category->name ?? 'Bộ sưu tập' }}</div>
        <span class="eyebrow desktop-only">CURATED WITH CARE</span>
        <div class="page-intro-title-wrap">
            <h1>{{ $category->name ?? (request('sale') ? 'Ưu đãi dành cho bạn' : 'Bộ sưu tập JaJu') }}</h1>
            <span class="product-count-chip mobile-only">{{ $products->total() }} sản phẩm</span>
        </div>
        <p class="desktop-only">{{ $category->description ?? 'Tuyển chọn những sản phẩm thời trang, làm đẹp và chăm sóc sức khỏe chuẩn Hàn Quốc & Mỹ dành riêng cho bạn.' }}</p>
    </div>
</section>

<!-- Shopee-Style Mobile Sort & Filter Bar (Sticky on Mobile) -->
<div class="shopee-toolbar-wrap mobile-only">
    <div class="shopee-sort-bar">
        @php
            $currentSort = request('sort');
            $priceNextSort = $currentSort === 'price_asc' ? 'price_desc' : 'price_asc';
            $activeFilters = (request('brand') ? 1 : 0) + (request('min') || request('max') ? 1 : 0) + (request('in_stock') ? 1 : 0) + (request('sale') ? 1 : 0) + (request('q') ? 1 : 0);
        @endphp
        <div class="sort-tabs">
            <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page' => null]) }}" 
               @class(['sort-tab', 'active' => empty($currentSort)])>
                <span>Phổ biến</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['sort' => 'new', 'page' => null]) }}" 
               @class(['sort-tab', 'active' => $currentSort === 'new'])>
                <span>Mới nhất</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['sort' => $priceNextSort, 'page' => null]) }}" 
               @class(['sort-tab', 'sort-tab-price', 'active' => in_array($currentSort, ['price_asc', 'price_desc'])])>
                <span>Giá</span>
                <span class="sort-arrows">
                    <svg class="sort-arrow arrow-up @if($currentSort === 'price_asc') active @endif" viewBox="0 0 8 5" width="8" height="5"><path d="M4 0L0 5h8z" fill="currentColor"/></svg>
                    <svg class="sort-arrow arrow-down @if($currentSort === 'price_desc') active @endif" viewBox="0 0 8 5" width="8" height="5"><path d="M4 5L0 0h8z" fill="currentColor"/></svg>
                </span>
            </a>
        </div>

        <button type="button" class="sort-filter-btn" data-open-filter aria-label="Mở bộ lọc">
            <span>Lọc</span>
            <svg class="filter-icon-svg" width="13" height="13" viewBox="0 0 16 16" fill="none"><path d="M2 3h12M4 8h8M6 13h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            @if($activeFilters > 0)
                <span class="filter-badge-dot">{{ $activeFilters }}</span>
            @endif
        </button>
    </div>

    <!-- Shopee-Style Quick Category & Status Chips (Horizontal Swipe) -->
    <div class="shopee-quick-chips" data-swipe-chips>
        <a href="/shop" @class(['chip-item', 'active' => !request('sale') && !request('in_stock') && !($category->id ?? null)])>
            Tất cả ({{ $products->total() }})
        </a>
        <a href="{{ request()->fullUrlWithQuery(['sale' => request('sale') ? null : 1, 'page' => null]) }}" 
           @class(['chip-item', 'chip-sale', 'active' => request('sale') == '1'])>
            🔥 Giảm giá
        </a>
        <a href="{{ request()->fullUrlWithQuery(['in_stock' => request('in_stock') ? null : 1, 'page' => null]) }}" 
           @class(['chip-item', 'active' => request('in_stock') == '1'])>
            ✓ Còn hàng
        </a>
        @foreach($categories as $cat)
            <a href="/collections/{{ $cat->slug }}" 
               @class(['chip-item', 'active' => ($category->id ?? null) === $cat->id])>
                {{ $cat->name }}
            </a>
        @endforeach
    </div>
</div>

<div class="container shop-layout section">

    <!-- Desktop Aside Filter Panel -->
    <aside class="filter-panel desktop-only">
        <form action="{{ url()->current() }}" method="get">
            <div class="filter-title">
                <h2>Bộ lọc</h2>
                <a href="{{ url()->current() }}">Đặt lại</a>
            </div>

            <label for="q">Tìm sản phẩm</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Tên sản phẩm, thương hiệu...">

            <h3>Danh mục</h3>
            <a class="category-option" href="/shop">Tất cả sản phẩm</a>
            @foreach($categories as $cat)
                <a @class(['category-option', 'child' => !!$cat->parent_id, 'selected' => ($category->id ?? null) === $cat->id]) href="/collections/{{ $cat->slug }}">
                    {{ $cat->name }}
                </a>
            @endforeach

            <label for="brand">Thương hiệu</label>
            <select id="brand" name="brand">
                <option value="">Tất cả thương hiệu</option>
                @foreach($brands as $brand)
                    <option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </select>

            <label>Khoảng giá ({{ \App\Support\Shop::currency() }})</label>
            <div class="price-inputs">
                <input aria-label="Giá từ" name="min" type="number" min="0" value="{{ request('min') }}" placeholder="Từ">
                <span>–</span>
                <input aria-label="Giá đến" name="max" type="number" min="0" value="{{ request('max') }}" placeholder="Đến">
            </div>

            <label class="check">
                <input type="checkbox" name="in_stock" value="1" @checked(request('in_stock'))>
                <span>Chỉ hiện còn hàng</span>
            </label>
            <label class="check">
                <input type="checkbox" name="sale" value="1" @checked(request('sale'))>
                <span>Sản phẩm ưu đãi</span>
            </label>

            <label for="sort">Sắp xếp</label>
            <select id="sort" name="sort">
                <option value="new">Mới nhất</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá tăng dần</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá giảm dần</option>
                <option value="name" @selected(request('sort') === 'name')>Tên A → Z</option>
            </select>

            <button class="btn full">Áp dụng bộ lọc</button>
        </form>
    </aside>

    <!-- Mobile Filter Bottom Sheet / Modal -->
    <div class="mobile-filter-overlay" data-filter-overlay></div>
    <div class="mobile-filter-drawer" data-filter-drawer>
        <div class="filter-drawer-header">
            <h3>Bộ Lọc Sản Phẩm</h3>
            <button class="filter-drawer-close" data-close-filter aria-label="Đóng bộ lọc">✕</button>
        </div>
        <form action="{{ url()->current() }}" method="get" class="filter-drawer-body">
            <div class="drawer-filter-group">
                <label for="mobile-filter-q">Tìm kiếm</label>
                <input id="mobile-filter-q" name="q" value="{{ request('q') }}" placeholder="Nhập tên sản phẩm...">
            </div>

            <div class="drawer-filter-group">
                <label>Danh mục</label>
                <div class="drawer-category-list">
                    <a href="/shop" @class(['drawer-cat-item', 'active' => !($category->id ?? null)])>Tất cả</a>
                    @foreach($categories as $cat)
                        <a href="/collections/{{ $cat->slug }}" @class(['drawer-cat-item', 'active' => ($category->id ?? null) === $cat->id])>
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="drawer-filter-group">
                <label for="mobile-filter-brand">Thương hiệu</label>
                <select id="mobile-filter-brand" name="brand">
                    <option value="">Tất cả thương hiệu</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected(request('brand') == $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="drawer-filter-group">
                <label>Khoảng giá ({{ \App\Support\Shop::currency() }})</label>
                <div class="price-inputs">
                    <input aria-label="Giá từ" name="min" type="number" min="0" value="{{ request('min') }}" placeholder="Từ">
                    <span>–</span>
                    <input aria-label="Giá đến" name="max" type="number" min="0" value="{{ request('max') }}" placeholder="Đến">
                </div>
            </div>

            <div class="drawer-filter-group">
                <label class="check">
                    <input type="checkbox" name="in_stock" value="1" @checked(request('in_stock'))>
                    <span>Chỉ hiện sản phẩm còn hàng</span>
                </label>
                <label class="check" style="margin-top: 10px;">
                    <input type="checkbox" name="sale" value="1" @checked(request('sale'))>
                    <span>Chỉ hiện sản phẩm giảm giá 🔥</span>
                </label>
            </div>

            <div class="drawer-filter-group">
                <label for="mobile-filter-sort">Sắp xếp theo</label>
                <select id="mobile-filter-sort" name="sort">
                    <option value="new">Mới nhất</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá tăng dần</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá giảm dần</option>
                    <option value="name" @selected(request('sort') === 'name')>Tên A → Z</option>
                </select>
            </div>

            <div class="filter-drawer-actions">
                <a href="{{ url()->current() }}" class="btn btn-outline">Xoá lọc</a>
                <button type="submit" class="btn btn-primary">Áp dụng</button>
            </div>
        </form>
    </div>

    <section class="shop-main-content">
        <div class="results-heading">
            <p><b>{{ $products->total() }}</b> lựa chọn dành cho bạn @if(request('q')) · “{{ request('q') }}” @endif</p>
            <span class="eyebrow small desktop-only">K-FASHION · BEAUTY · WELLNESS</span>
        </div>

        @if($products->count())
            <div class="product-grid shop-products">
                @foreach($products as $product)
                    @include('jaju.card')
                @endforeach
            </div>
            {{ $products->links() }}
        @else
            <div class="empty-state">
                @include('jaju.icon', ['name' => 'search'])
                <h2>Chưa tìm thấy lựa chọn phù hợp</h2>
                <p>Thử thay đổi từ khóa hoặc xóa bớt tiêu chí lọc nhé.</p>
                <a class="btn" href="/shop">Khám phá tất cả sản phẩm</a>
            </div>
        @endif
    </section>
</div>
@endsection
