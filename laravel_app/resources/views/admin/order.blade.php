@extends('admin.layout')
@section('title', 'Chi tiết đơn ' . $order->number)

@section('content')
@php($money = fn($value) => \App\Support\Shop::money($value, $order->currency, $order->exchange_rate))
<div class="admin-heading">
    <div>
        <a href="/admin/orders" class="text-link no-print" style="margin-bottom: 8px; display: inline-flex; align-items: center; gap: 4px;">
            <svg class="btn-arrow-left-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.667 8H3.333M7.333 12L3.333 8l4-4"/></svg>
            <span>Danh sách đơn hàng</span>
        </a>
        <h1>Đơn hàng {{ $order->number }}</h1>
        <p>{{ date('d/m/Y H:i', strtotime($order->created_at)) }} · Thị trường: {{ $order->country }} · Tiền tệ: {{ $order->currency }}</p>
    </div>
    <div class="inline-actions">
        <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
        <button class="btn btn-outline no-print" data-print>In phiếu đơn hàng</button>
    </div>
</div>

<div class="admin-order-grid">
    <div>
        <section class="admin-panel">
            <div class="panel-heading">
                <h2>Sản phẩm trong đơn</h2>
            </div>
            @foreach($items as $item)
                <div class="mini-item order-item">
                    <img src="{{ $item->image }}" alt="{{ $item->name }}">
                    <div>
                        <b>{{ $item->name }}</b>
                        <small>{{ $item->variant }} · SKU: {{ $item->sku }} × {{ $item->quantity }}</small>
                    </div>
                    <b>{{ $money($item->price * $item->quantity) }}</b>
                </div>
            @endforeach

            <div class="total-line">
                <span>Tạm tính</span>
                <b>{{ $money($order->subtotal) }}</b>
            </div>
            <div class="total-line">
                <span>Giảm giá {{ $order->coupon_code ? '(' . $order->coupon_code . ')' : '' }}</span>
                <span>− {{ $money($order->discount) }}</span>
            </div>
            <div class="total-line">
                <span>Phí vận chuyển</span>
                <span>{{ $money($order->shipping) }}</span>
            </div>
            <div class="total-line grand-total">
                <b>Tổng cộng</b>
                <b>{{ $money($order->total) }}</b>
            </div>
        </section>

        <section class="admin-panel">
            <h2>Thông tin người nhận hàng</h2>
            <p>
                <b style="font-size: 15px;">{{ $order->name }}</b><br>
                <span class="muted">{{ $order->phone }} · {{ $order->email }}</span><br>
                <span>{{ $order->address }}, {{ $order->country }}</span>
            </p>
            @if($order->note)
                <p style="margin-top: 12px; font-style: italic; color: var(--muted);">Ghi chú của khách: “{{ $order->note }}”</p>
            @endif
        </section>

        <section class="admin-panel">
            <div class="panel-heading">
                <h2>Thanh toán & đối soát sổ sách</h2>
                <span class="badge {{ $order->payment_status }}">{{ \App\Support\Shop::label($order->payment_status) }}</span>
            </div>
            <p class="small">
                Phương thức: <b>{{ \App\Support\Shop::label($order->payment_method) }}</b> · 
                Đã thu: <b style="color: var(--sage-dark);">{{ $money($order->paid_amount) }}</b> · 
                Đã hoàn: <b style="color: #A33630;">{{ $money($order->refunded_amount) }}</b>
            </p>

            <div class="table-scroll" style="margin-top: 14px;">
                <table>
                    <thead>
                        <tr>
                            <th>Loại</th>
                            <th>Số tiền</th>
                            <th>Mã tham chiếu / đối soát</th>
                            <th>Thời gian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td>
                                    <span class="badge {{ $tx->type === 'payment' ? 'paid' : 'cancelled' }}">
                                        {{ $tx->type === 'payment' ? 'Thu tiền' : 'Hoàn tiền' }}
                                    </span>
                                </td>
                                <td><b>{{ $money($tx->amount) }}</b></td>
                                <td><code>{{ $tx->reference }}</code></td>
                                <td><small>{{ $tx->created_at }}</small></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty-cell">Chưa có bản ghi thu hoặc hoàn tiền nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(in_array(auth()->user()->role, ['admin', 'manager']))
                <details class="no-print" style="margin-top: 20px;">
                    <summary>+ Ghi nhận thu / hoàn tiền thủ công</summary>
                    <p class="muted small" style="margin: 10px 0;">
                        Chỉ ghi nhận sau khi đã kiểm tra giao dịch thực tế trên tài khoản Zelle / Venmo / Ngân hàng. Hệ thống không tự động trừ tiền qua API.
                    </p>
                    <form method="post" action="/admin/orders/{{ $order->id }}/payment" class="form-grid" data-confirm="Bạn đã đối soát giao dịch thực tế và muốn lưu?">
                        @csrf
                        <label>
                            Loại giao dịch
                            <select name="type">
                                <option value="payment">Thu tiền</option>
                                <option value="refund">Hoàn tiền</option>
                            </select>
                        </label>
                        <label>
                            Số tiền (USD gốc)
                            <input name="amount" type="number" step="0.01" min="0.01" required placeholder="0.00">
                        </label>
                        <label class="span-2">
                            Mã giao dịch / bằng chứng đối soát
                            <input name="reference" required maxlength="190" placeholder="ZELLE-REF-12345...">
                        </label>
                        <p class="small muted span-2">
                            Đơn VND lưu tỷ giá {{ number_format($order->exchange_rate) }} tại thời điểm đặt. Quy đổi số tiền thực thu / hoàn về USD theo tỷ giá này.
                        </p>
                        <button class="btn span-2">Ghi nhận giao dịch</button>
                    </form>
                </details>
            @endif
        </section>

        @if($return)
            <section class="admin-panel">
                <h2>Yêu cầu đổi trả hàng</h2>
                <span class="badge">{{ \App\Support\Shop::label($return->status) }}</span>
                <p style="margin-top: 10px;">{{ $return->reason }}</p>
                <a class="text-link no-print" href="/admin/returns" style="display: inline-flex; align-items: center; gap: 4px;">
                    <span>Xử lý tại mục đổi trả & hoàn tiền</span>
                    <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            </section>
        @endif
    </div>

    <aside class="no-print">
        <section class="admin-panel">
            <h2>Xử lý tiến trình đơn</h2>
            <form action="/admin/orders/{{ $order->id }}" method="post" class="stack-form">
                @csrf
                @method('PATCH')
                <label>
                    Trạng thái đơn hàng
                    <select name="status">
                        @foreach(array_unique(array_merge([$order->status], auth()->user()->role === 'warehouse' ? ['packing', 'shipped', 'delivered'] : ['pending', 'confirmed', 'packing', 'shipped', 'delivered', 'cancelled'])) as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ \App\Support\Shop::label($status) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    Đơn vị giao hàng
                    <input name="carrier" value="{{ $order->carrier }}" placeholder="USPS / UPS / GHTK...">
                </label>
                <label>
                    Mã vận đơn
                    <input name="tracking" value="{{ $order->tracking }}" placeholder="Nhập mã theo dõi...">
                </label>
                <label>
                    Ghi chú nội bộ (Staff only)
                    <textarea name="internal_note" rows="4" placeholder="Ghi chú nội bộ cho quản lý kho / nhân viên...">{{ $order->internal_note }}</textarea>
                </label>
                <button class="btn full">Cập nhật đơn hàng</button>
            </form>
            <p class="muted small" style="margin-top: 16px; line-height: 1.6;">
                Tiến trình chuẩn: Chờ xác nhận → Xác nhận → Đóng gói → Đang giao → Đã giao. Chỉ hủy trước khi giao; đơn đã thu tiền cần hoàn đủ trước khi hủy.
            </p>
        </section>
    </aside>
</div>
@endsection
