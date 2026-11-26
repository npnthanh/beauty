@extends('admin.layout')
@section('title', 'Báo cáo')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">NHÌN LẠI ĐỂ CHĂM CHÚT TỐT HƠN</span>
        <h1>Báo cáo kinh doanh</h1>
        <p>Thống kê dữ liệu bán hàng và đối soát doanh thu quy về USD gốc theo ngày tạo đơn.</p>
    </div>
    <a class="btn btn-outline" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">
        Xuất báo cáo CSV ↓
    </a>
</div>

<section class="admin-panel">
    <form method="get" class="report-filters">
        <label>
            Từ ngày
            <input type="date" name="from" value="{{ $from }}">
        </label>
        <label>
            Đến ngày
            <input type="date" name="to" value="{{ $to }}">
        </label>
        <label>
            Thị trường
            <select name="country">
                <option value="">Tất cả thị trường</option>
                <option value="US" @selected(request('country') === 'US')>Mỹ (US)</option>
                <option value="VN" @selected(request('country') === 'VN')>Việt Nam (VN)</option>
            </select>
        </label>
        <button class="btn">Xem báo cáo</button>
    </form>
</section>

<div class="stat-grid">
    <div class="stat-card">
        <span>Tổng đơn được tạo</span>
        <b>{{ $summary->orders }}</b>
        <small>Bao gồm cả đơn đã hủy / đổi trả</small>
    </div>
    <div class="stat-card">
        <span>Tổng số tiền đã thu</span>
        <b style="color: var(--sage-dark);">{{ \App\Support\Shop::money($summary->paid, 'USD', 1) }}</b>
        <small>Các khoản thanh toán đã đối soát</small>
    </div>
    <div class="stat-card">
        <span>Tổng số tiền đã hoàn</span>
        <b style="color: #A33630;">{{ \App\Support\Shop::money($summary->refunded, 'USD', 1) }}</b>
        <small>Khoản hoàn tiền cho khách</small>
    </div>
    <div class="stat-card">
        <span>Thực thu sau hoàn tiền</span>
        <b style="color: var(--plum);">{{ \App\Support\Shop::money($summary->paid - $summary->refunded, 'USD', 1) }}</b>
        <small>Doanh thu thực nhận ròng</small>
    </div>
</div>

<div class="dashboard-middle">
    <section class="admin-panel">
        <div class="panel-heading">
            <div>
                <h2>Sản phẩm theo lượng đặt hàng</h2>
                <p>Loại bỏ các đơn đã hủy và đã hoàn trả</p>
            </div>
        </div>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Số lượng bán</th>
                        <th>Tổng giá trị</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($best as $item)
                        <tr>
                            <td><b>{{ $item->name }}</b></td>
                            <td><span class="badge paid">{{ $item->quantity }}</span></td>
                            <td><b>{{ \App\Support\Shop::money($item->amount, 'USD', 1) }}</b></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty-cell">Chưa có phát sinh đơn hàng trong khoảng thời gian này.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div>
        <section class="admin-panel">
            <div class="panel-heading">
                <h2>Cơ cấu trạng thái đơn hàng</h2>
            </div>
            @foreach($statuses as $status)
                <div class="total-line">
                    <span class="badge {{ $status->status }}">{{ \App\Support\Shop::label($status->status) }}</span>
                    <b>{{ $status->count }} đơn</b>
                </div>
            @endforeach
        </section>

        <section class="admin-panel">
            <div class="panel-heading">
                <h2>Tổng quan kho hàng</h2>
            </div>
            <p>Hiện có: <b>{{ $stock }}</b> sản phẩm đang sẵn sàng giao</p>
            <p>Cảnh báo: <b style="color: #F57F17;">{{ $lowStock }}</b> biến thể đã chạm ngưỡng tồn tối thiểu</p>
            <a href="/admin/inventory" class="text-link" style="margin-top: 8px; display: inline-flex; align-items: center; gap: 4px;">
                <span>Xem chi tiết kho hàng</span>
                <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
            </a>
        </section>
    </div>
</div>
@endsection
