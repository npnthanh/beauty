@extends('jaju.layout')
@section('title', 'Đơn hàng ' . $order->number)

@section('content')
@php($money = fn($value) => \App\Support\Shop::money($value, $order->currency, $order->exchange_rate))
<div class="container section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">THANK YOU FOR CHOOSING JAJU</span>
            <h1>Đơn hàng {{ $order->number }}</h1>
            <p class="muted">Ngày đặt: {{ date('d/m/Y H:i', strtotime($order->created_at)) }} · Thị trường: {{ $order->country }} ({{ $order->currency }})</p>
        </div>
        <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
    </div>

    @if(!in_array($order->status, ['cancelled', 'returned']))
        <div class="order-progress">
            @foreach(['pending' => 'Đã tiếp nhận', 'confirmed' => 'Xác nhận', 'packing' => 'Đóng gói', 'shipped' => 'Đang giao', 'delivered' => 'Hoàn thành'] as $step => $label)
                <div @class(['done' => array_search($step, ['pending', 'confirmed', 'packing', 'shipped', 'delivered']) <= array_search($order->status, ['pending', 'confirmed', 'packing', 'shipped', 'delivered'])])>
                    <span>@include('jaju.icon', ['name' => 'check'])</span>
                    {{ $label }}
                </div>
            @endforeach
        </div>
    @endif

    <div class="checkout-grid">
        <div>
            <section class="panel">
                <h2>Sản phẩm trong đơn</h2>
                @foreach($items as $item)
                    <div class="mini-item order-item">
                        <img src="{{ $item->image }}" alt="{{ $item->name }}">
                        <div>
                            <b>{{ $item->name }}</b>
                            <small>{{ $item->variant }} × {{ $item->quantity }}</small>
                        </div>
                        <b>{{ $money($item->price * $item->quantity) }}</b>
                    </div>
                @endforeach

                <div class="total-line">
                    <span>Tạm tính</span>
                    <span>{{ $money($order->subtotal) }}</span>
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

            <section class="panel">
                <h2>Giao đến bạn</h2>
                <p>
                    <b style="font-size: 15px;">{{ $order->name }}</b><br>
                    <span class="muted">{{ $order->phone }} · {{ $order->email }}</span><br>
                    <span>{{ $order->address }}, {{ $order->country }}</span>
                </p>

                @if($order->tracking)
                    <div class="notice success" style="margin-top: 18px;">
                        <b>Đơn vị vận chuyển: {{ $order->carrier }}</b> · Mã vận đơn: <code style="font-weight: 700;">{{ $order->tracking }}</code>
                    </div>
                @endif

                @if($order->note)
                    <p style="margin-top: 14px; font-style: italic; color: var(--muted);">Ghi chú đơn hàng: “{{ $order->note }}”</p>
                @endif
            </section>

            @if($return)
                <section class="panel">
                    <h2>Yêu cầu đổi trả</h2>
                    <span class="badge">{{ \App\Support\Shop::label($return->status) }}</span>
                    <p style="margin-top: 12px;"><strong>Lý do:</strong> {{ $return->reason }}</p>
                    @if($return->admin_note)
                        <p style="color: var(--sage-dark);"><strong>Phản hồi từ JaJu:</strong> {{ $return->admin_note }}</p>
                    @endif
                </section>
            @elseif($order->status === 'delivered')
                <section class="panel">
                    <details>
                        <summary>Bạn cần hỗ trợ đổi trả đơn hàng này?</summary>
                        <form action="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('order.return', now()->addHour(), ['number' => $order->number]) }}" method="post" class="stack-form" style="margin-top: 18px;">
                            @csrf
                            <label>
                                Lý do yêu cầu đổi trả
                                <textarea name="reason" required minlength="10" maxlength="2000" placeholder="Vui lòng mô tả chi tiết tình trạng sản phẩm hoặc nhu cầu đổi quy cách..."></textarea>
                            </label>
                            <button class="btn btn-outline">Gửi yêu cầu đổi trả</button>
                        </form>
                    </details>
                </section>
            @endif
        </div>

        <aside class="summary-card">
            <h2>Thông tin thanh toán</h2>
            <p>
                Trạng thái: 
                <span class="badge {{ $order->payment_status }}">{{ \App\Support\Shop::label($order->payment_status) }}</span>
            </p>
            <p>Phương thức: <b>{{ \App\Support\Shop::label($order->payment_method) }}</b></p>
            
            <div class="total-line">
                <span>Đã thu (đối soát)</span>
                <b>{{ $money($order->paid_amount) }}</b>
            </div>
            <div class="total-line">
                <span>Đã hoàn tiền</span>
                <span>{{ $money($order->refunded_amount) }}</span>
            </div>

            @if($order->payment_status !== 'paid' && !in_array($order->status, ['cancelled', 'returned']))
                <div class="payment-instructions">
                    @if(in_array($order->payment_method, ['zelle', 'venmo', 'bank']))
                        <h3>Hướng dẫn chuyển khoản</h3>
                        <p style="margin-bottom: 8px;">{{ $settings[$order->payment_method] ?? '' }}</p>
                        <p>Nội dung chuyển khoản: <b style="color: var(--plum); font-size: 15px;">{{ $order->number }}</b></p>
                        <p class="small muted" style="margin-top: 10px;">
                            Quý khách vui lòng ghi đúng mã đơn hàng trong nội dung. Nhân viên JaJu sẽ kiểm tra và xác nhận trạng thái ngay khi nhận được tiền.
                        </p>
                    @else
                        <p>Vui lòng chuẩn bị đúng số tiền để thanh toán cho shipper khi nhận hàng (COD).</p>
                    @endif
                </div>
            @endif

            <p class="small muted" style="margin-top: 20px;">
                ✦ Vui lòng lưu lại liên kết trang này để tra cứu đơn hàng của bạn bất cứ lúc nào.
            </p>

            <a class="btn btn-outline full" href="/contact?subject={{ urlencode('Hỗ trợ đơn ' . $order->number) }}" style="margin-top: 12px;">
                Nhờ JaJu hỗ trợ đơn này
            </a>
        </aside>
    </div>
</div>
@endsection
