@extends('admin.layout')
@section('title', 'Tổng quan')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">KHÔNG GIAN LÀM VIỆC JAJU BOUTIQUE</span>
        <h1>Bảng điều khiển kinh doanh</h1>
        <p>Xin chào <b>{{ auth()->user()->name }}</b>, theo dõi chỉ số kinh doanh, nhịp mua sắm và các đơn hàng cần xử lý hôm nay.</p>
    </div>
    <div class="admin-heading-actions">
        <span class="date-chip">
            <span class="dot-live"></span>
            <span>Hôm nay: {{ now()->format('d/m/Y') }}</span>
        </span>
    </div>
</div>

<!-- Modern Stat Grid with Dual Market Indicators -->
<div class="stat-grid">
    <div class="stat-card luxury-card">
        <div class="stat-card-top">
            <div class="stat-icon green">@include('jaju.icon', ['name' => 'chart'])</div>
            <span class="stat-trend-tag positive">Đã đối soát</span>
        </div>
        <div class="stat-card-body">
            <span class="stat-label">Doanh thu thực tế (USD)</span>
            <b class="stat-number">{{ \App\Support\Shop::money($revenue, 'USD', 1) }}</b>
            <div class="stat-sub-info">
                <span>Tương đương: <b>{{ \App\Support\Shop::money($revenue, 'VND') }}</b></span>
            </div>
        </div>
    </div>

    <div class="stat-card luxury-card">
        <div class="stat-card-top">
            <div class="stat-icon purple">@include('jaju.icon', ['name' => 'bag'])</div>
            <span class="stat-trend-tag neutral">Mỹ &amp; VN</span>
        </div>
        <div class="stat-card-body">
            <span class="stat-label">Tổng số đơn hàng</span>
            <b class="stat-number">{{ number_format($orderCount) }}</b>
            <div class="stat-sub-info">
                <span>Toàn bộ giao dịch hệ thống</span>
            </div>
        </div>
    </div>

    <div class="stat-card luxury-card {{ $pendingCount > 0 ? 'highlight-warning' : '' }}">
        <div class="stat-card-top">
            <div class="stat-icon amber">@include('jaju.icon', ['name' => 'box'])</div>
            @if($pendingCount > 0)
                <span class="stat-trend-tag warning">Cần xử lý</span>
            @else
                <span class="stat-trend-tag positive">Đã hoàn tất</span>
            @endif
        </div>
        <div class="stat-card-body">
            <span class="stat-label">Đơn hàng chờ xử lý</span>
            <b class="stat-number">{{ $pendingCount }}</b>
            <div class="stat-sub-info">
                @if($pendingCount > 0)
                    <a href="/admin/orders?status=pending" class="urgent-link">
                        <span>Xử lý ngay</span>
                        <svg class="btn-arrow-svg" width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                    </a>
                @else
                    <span>Không có đơn tồn đọng</span>
                @endif
            </div>
        </div>
    </div>

    <div class="stat-card luxury-card">
        <div class="stat-card-top">
            <div class="stat-icon rose">@include('jaju.icon', ['name' => 'user'])</div>
            @if($contactsCount > 0)
                <span class="stat-trend-tag info">{{ $contactsCount }} yêu cầu</span>
            @endif
        </div>
        <div class="stat-card-body">
            <span class="stat-label">Khách hàng thành viên</span>
            <b class="stat-number">{{ $customerCount }}</b>
            <div class="stat-sub-info">
                @if($contactsCount > 0)
                    <a href="/admin/contacts" class="urgent-link">{{ $contactsCount }} tin nhắn mới</a>
                @else
                    <span>Tài khoản khách hàng</span>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="dashboard-middle">
    <!-- Interactive 7-Day Orders Chart -->
    <section class="admin-panel chart-panel">
        <div class="panel-heading">
            <div>
                <h2>Nhịp độ đơn hàng 7 ngày qua</h2>
                <p>Số lượng đơn hàng được khách tạo trên hệ thống</p>
            </div>
            <div class="chart-legend-box">
                <span class="legend-dot"></span>
                <span>Số đơn theo ngày</span>
            </div>
        </div>

        <div class="interactive-chart-wrap">
            @php($max = max(1, $daily->max('count')))
            <div class="chart-bars-track">
                @foreach(range(6, 0) as $offset)
                    @php($date = now()->subDays($offset))
                    @php($count = $daily->firstWhere('day', $date->toDateString())->count ?? 0)
                    @php($percent = max(6, ($count / $max) * 100))
                    <div class="chart-col-group" data-tooltip="{{ $date->format('d/m/Y') }}: {{ $count }} đơn hàng">
                        <span class="col-count-bubble">{{ $count }}</span>
                        <div class="col-track">
                            <div class="col-bar" style="height: {{ $percent }}%">
                                <div class="col-bar-glow"></div>
                            </div>
                        </div>
                        <span class="col-day-label">{{ $date->format('d/m') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Quick Management Shortcuts -->
    <section class="admin-panel quick-actions-panel">
        <div class="panel-heading">
            <div>
                <h2>Thao tác nhanh</h2>
                <p>Phím tắt nghiệp vụ thường dùng</p>
            </div>
        </div>
        <div class="quick-shortcuts-grid">
            @if(\App\Support\Shop::allowed('products'))
                <a class="shortcut-card" href="/admin/products/create">
                    <span class="shortcut-icon plus">✦</span>
                    <div class="shortcut-meta">
                        <b>Thêm sản phẩm mới</b>
                        <small>Cập nhật mô tả, biến thể & giá</small>
                    </div>
                </a>
            @endif
            @if(\App\Support\Shop::allowed('orders'))
                <a class="shortcut-card" href="/admin/orders">
                    <span class="shortcut-icon orders">📦</span>
                    <div class="shortcut-meta">
                        <b>Quản lý đơn hàng</b>
                        <small>Kiểm tra &amp; xuất mã vận đơn</small>
                    </div>
                </a>
            @endif
            @if(\App\Support\Shop::allowed('inventory'))
                <a class="shortcut-card" href="/admin/inventory">
                    <span class="shortcut-icon inventory">📊</span>
                    <div class="shortcut-meta">
                        <b>Điều chỉnh kho</b>
                        <small>Nhập hàng &amp; đối soát tồn</small>
                    </div>
                </a>
            @endif
            @if(\App\Support\Shop::allowed('reports'))
                <a class="shortcut-card" href="/admin/reports">
                    <span class="shortcut-icon reports">📈</span>
                    <div class="shortcut-meta">
                        <b>Báo cáo &amp; Xuất CSV</b>
                        <small>Xuất file đối soát tài chính</small>
                    </div>
                </a>
            @endif
        </div>
    </section>
</div>

<div class="dashboard-bottom">
    <!-- Recent Orders Table -->
    <section class="admin-panel recent-orders-panel">
        <div class="panel-heading">
            <div>
                <h2>Đơn hàng mới phát sinh</h2>
                <p>Các giao dịch mua sắm mới nhất tại Mỹ và Việt Nam</p>
            </div>
            @if(\App\Support\Shop::allowed('orders'))
                <a class="text-link" href="/admin/orders">
                    <span>Xem tất cả đơn</span>
                    <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            @endif
        </div>

        <div class="table-scroll">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th>Thị trường</th>
                        <th>Trạng thái</th>
                        <th>Tổng tiền</th>
                        <th style="text-align: right; min-width: 100px;">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <a class="table-order-id" href="/admin/orders/{{ $order->id }}">{{ $order->number }}</a>
                                <small class="table-time-text">{{ date('d/m H:i', strtotime($order->created_at)) }}</small>
                            </td>
                            <td>
                                <div class="table-cust-name">{{ $order->name }}</div>
                                <small class="table-cust-sub">{{ $order->email }}</small>
                            </td>
                            <td>
                                <span class="badge-country {{ $order->country }}">
                                    {{ $order->country === 'US' ? '🇺🇸 Mỹ' : '🇻🇳 VN' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
                            </td>
                            <td>
                                <b class="table-price-text">{{ \App\Support\Shop::money($order->total, $order->currency, $order->exchange_rate) }}</b>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <a class="admin-btn-action btn-action-view" href="/admin/orders/{{ $order->id }}" title="Xem chi tiết đơn">
                                    <span>Chi tiết</span>
                                    <svg class="btn-arrow-svg" width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-cell">Chưa có giao dịch đơn hàng nào được ghi nhận.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Low Stock Monitor -->
    <section class="admin-panel low-stock-panel">
        <div class="panel-heading">
            <div>
                <h2>Cảnh báo tồn kho</h2>
                <p>Các biến thể chạm ngưỡng sắp hết</p>
            </div>
            @if(\App\Support\Shop::allowed('inventory'))
                <a href="/admin/inventory" class="text-link small">
                    <span>Quản lý kho</span>
                    <svg class="btn-arrow-svg" width="13" height="13" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            @endif
        </div>

        <div class="stock-alerts-list">
            @forelse($lowStock as $v)
                <div class="stock-alert-row">
                    <div class="stock-badge-box {{ $v->stock <= 0 ? 'out' : 'low' }}">
                        <span class="stock-num">{{ $v->stock }}</span>
                        <small>{{ $v->stock <= 0 ? 'Hết' : 'Còn' }}</small>
                    </div>
                    <div class="stock-info-box">
                        <b class="stock-sku">{{ $v->sku }}</b>
                        <span class="stock-prod-name">{{ $v->name }}</span>
                    </div>
                    <a href="/admin/inventory" class="stock-restock-btn" title="Nhập thêm hàng">+</a>
                </div>
            @empty
                <div class="empty-stock-state">
                    <span>✓ Tất cả sản phẩm đều đảm bảo lượng tồn an toàn.</span>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
