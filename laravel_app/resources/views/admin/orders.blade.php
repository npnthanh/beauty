@extends('admin.layout')
@section('title', 'Đơn hàng')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">QUẢN TRỊ KINH DOANH JAJU</span>
        <h1>Quản lý đơn hàng</h1>
        <p>Theo dõi tiến trình xử lý, đóng gói, xuất mã vận đơn và đối soát thanh toán tại Mỹ &amp; Việt Nam.</p>
    </div>
    <div class="admin-heading-actions">
        <span class="date-chip">Tổng số: <b>{{ $orders->total() }}</b> đơn hàng</span>
    </div>
</div>

<!-- 1-Click Status Filter Tabs -->
<div class="admin-tabs-nav">
    <a href="/admin/orders" @class(['admin-tab-item', 'active' => !request('status')])>
        <span>Tất cả</span>
    </a>
    <a href="/admin/orders?status=pending" @class(['admin-tab-item', 'active' => request('status') === 'pending'])>
        <span>Chờ xác nhận</span>
        @if(\App\Support\Shop::pendingOrdersCount() > 0)
            <span class="tab-badge warning">{{ \App\Support\Shop::pendingOrdersCount() }}</span>
        @endif
    </a>
    <a href="/admin/orders?status=confirmed" @class(['admin-tab-item', 'active' => request('status') === 'confirmed'])>
        <span>Đã xác nhận</span>
    </a>
    <a href="/admin/orders?status=packing" @class(['admin-tab-item', 'active' => request('status') === 'packing'])>
        <span>Đang đóng gói</span>
    </a>
    <a href="/admin/orders?status=shipped" @class(['admin-tab-item', 'active' => request('status') === 'shipped'])>
        <span>Đang giao</span>
    </a>
    <a href="/admin/orders?status=delivered" @class(['admin-tab-item', 'active' => request('status') === 'delivered'])>
        <span>Đã giao thành công</span>
    </a>
    <a href="/admin/orders?status=cancelled" @class(['admin-tab-item', 'active' => request('status') === 'cancelled'])>
        <span>Đã hủy</span>
    </a>
</div>

<section class="admin-panel">
    <form method="get" class="admin-search-bar-wrap">
        <div class="admin-search-input-group">
            <span class="search-icon">🔍</span>
            <input name="q" value="{{ request('q') }}" placeholder="Tìm theo mã đơn (JJ-...), tên khách, số điện thoại..." aria-label="Tìm đơn">
            @if(request('q'))
                <a href="/admin/orders{{ request('status') ? '?status='.request('status') : '' }}" class="search-clear-btn" title="Xóa tìm kiếm">✕</a>
            @endif
        </div>
        <select name="status" class="admin-select-filter" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            @foreach(['pending', 'confirmed', 'packing', 'shipped', 'delivered', 'cancelled', 'returned'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ \App\Support\Shop::label($status) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline btn-filter">Lọc</button>
        @if(request('q') || request('status'))
            <a href="/admin/orders" class="btn-reset-filters">Đặt lại</a>
        @endif
    </form>

    <div class="table-scroll">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Mã đơn &amp; Thời gian</th>
                    <th>Khách hàng</th>
                    <th>Thị trường</th>
                    <th>Tiến độ giao</th>
                    <th>Thanh toán</th>
                    <th>Tổng thanh toán</th>
                    <th style="text-align: right;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>
                            <a class="table-order-id" href="/admin/orders/{{ $order->id }}">{{ $order->number }}</a>
                            <small class="table-time-text">{{ date('d/m/Y · H:i', strtotime($order->created_at)) }}</small>
                        </td>
                        <td>
                            <div class="table-cust-name">{{ $order->name }}</div>
                            <small class="table-cust-sub">{{ $order->phone ?: $order->email }}</small>
                        </td>
                        <td>
                            <span class="badge-country {{ $order->country }}">
                                {{ $order->country === 'US' ? '🇺🇸 Mỹ' : '🇻🇳 VN' }}
                            </span>
                            <small class="table-currency-tag">{{ $order->currency }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $order->payment_status }}">{{ \App\Support\Shop::label($order->payment_status) }}</span>
                        </td>
                        <td>
                            <b class="table-price-text">{{ \App\Support\Shop::money($order->total, $order->currency, $order->exchange_rate) }}</b>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a class="admin-btn-action btn-action-view" href="/admin/orders/{{ $order->id }}" title="Xem chi tiết đơn hàng">
                                <span>Chi tiết</span>
                                <svg class="btn-arrow-svg" width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-cell">Không tìm thấy đơn hàng nào phù hợp với điều kiện tìm kiếm.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-pagination-footer">
        {{ $orders->links() }}
    </div>
</section>
@endsection
