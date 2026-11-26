@extends('jaju.layout')
@section('title', 'Đặt hàng')

@section('content')
<div class="container section">
    <div class="breadcrumb"><a href="/cart">Giỏ hàng</a> / <span>Đặt hàng</span></div>
    
    <div class="section-heading" style="margin-bottom: 24px;">
        <div>
            <span class="eyebrow">THANH TOÁN AN TOÀN</span>
            <h1 style="font-size: 30px;">Thông tin đặt hàng &amp; Thanh toán</h1>
        </div>
    </div>

    <div class="checkout-grid">
        <form action="/checkout" method="post" class="panel form-grid" id="checkout-form">
            @csrf
            <input type="hidden" name="checkout_token" value="{{ session('checkout_token') }}">

            <h2 class="span-2" style="font-size: 22px; margin-bottom: 4px;">Thông tin giao hàng</h2>
            @guest
                <p class="span-2 muted small" style="margin-top: -6px;">
                    Bạn có thể đặt hàng nhanh không cần tài khoản, hoặc <a href="/login" style="color: var(--plum); font-weight: 600;">đăng nhập</a> để tự động lưu địa chỉ & lịch sử đơn hàng.
                </p>
            @endguest

            @if($addresses->count())
                <label class="span-2">
                    Dùng địa chỉ đã lưu
                    <select data-address-select>
                        <option value="">Nhập địa chỉ mới</option>
                        @foreach($addresses as $address)
                            <option value="{{ $address->id }}" data-address="{{ json_encode($address, JSON_UNESCAPED_UNICODE) }}">
                                {{ $address->name }} · {{ $address->line1 }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif

            @foreach(['name' => 'Họ và tên', 'email' => 'Email nhận thông tin đơn', 'phone' => 'Số điện thoại', 'line1' => 'Số nhà, tên đường', 'city' => 'Thành phố', 'region' => 'Tiểu bang / tỉnh', 'postal' => 'Mã bưu chính'] as $field => $label)
                <label @class(['span-2' => $field === 'line1'])>
                    {{ $label }}
                    <input name="{{ $field }}" 
                           type="{{ $field === 'email' ? 'email' : 'text' }}" 
                           value="{{ old($field, auth()->user()?->{$field} ?? '') }}" 
                           @required(in_array($field, ['name', 'email', 'phone', 'line1', 'city'])) 
                           maxlength="{{ $field === 'line1' ? 250 : 190 }}" 
                           autocomplete="{{ ['name' => 'name', 'email' => 'email', 'phone' => 'tel', 'line1' => 'address-line1', 'city' => 'address-level2', 'region' => 'address-level1', 'postal' => 'postal-code'][$field] }}">
                </label>
            @endforeach

            <label>
                Quốc gia giao hàng
                <input value="{{ \App\Support\Shop::country() === 'US' ? 'Mỹ (United States)' : 'Việt Nam' }}" disabled style="background: var(--surface-alt); cursor: not-allowed;">
            </label>

            <p class="muted small span-2" style="margin-top: -8px;">
                Đổi thị trường ở thanh đầu trang nếu bạn muốn giao đến quốc gia khác.
            </p>

            <label class="span-2">
                Ghi chú cho JaJu Boutique
                <textarea name="note" rows="3" maxlength="1500" placeholder="Lưu ý về giờ nhận hàng, quy cách đóng gói hoặc lời nhắn riêng...">{{ old('note') }}</textarea>
            </label>

            <h2 class="span-2" style="font-size: 22px; margin-top: 14px; margin-bottom: 4px;">Phương thức thanh toán</h2>
            @foreach(\App\Support\Shop::country() === 'US' ? ['zelle', 'venmo'] : ['bank', 'cod'] as $method)
                <label class="payment-option span-2">
                    <input type="radio" name="payment_method" value="{{ $method }}" @checked(old('payment_method', \App\Support\Shop::country() === 'US' ? 'zelle' : 'bank') === $method)>
                    <span>
                        <b style="font-size: 14px;">{{ \App\Support\Shop::label($method) }}</b>
                        <small>
                            @if($method === 'zelle')
                                Chuyển khoản qua Zelle (Mỹ): 832-419-9799 (JaJu Boutique). Nhận hướng dẫn chi tiết ngay sau khi đặt hàng.
                            @elseif($method === 'venmo')
                                Thanh toán qua Venmo: @Van-Than-1. Cửa hàng sẽ xác nhận ngay sau khi đối soát chuyển khoản.
                            @elseif($method === 'bank')
                                Chuyển khoản ngân hàng nội địa Việt Nam. Hướng dẫn số tài khoản và cú pháp sẽ hiển thị sau khi tạo đơn.
                            @else
                                Thanh toán tiền mặt (COD) trực tiếp với nhân viên giao hàng khi nhận và kiểm tra kiện hàng.
                            @endif
                        </small>
                    </span>
                </label>
            @endforeach

            <label class="check span-2" style="margin-top: 12px;">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                <span>Tôi đồng ý với <a href="/policies/giao-hang" target="_blank" style="color: var(--plum); text-decoration: underline;">điều kiện giao hàng</a> và <a href="/policies/quyen-rieng-tu" target="_blank" style="color: var(--plum); text-decoration: underline;">chính sách quyền riêng tư</a> của JaJu Boutique.</span>
            </label>

            <button class="btn full span-2" data-submit-once style="margin-top: 8px;">
                <span>Xác nhận đặt hàng</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>

        <aside class="summary-card">
            <h2>Những lựa chọn của bạn</h2>
            @foreach($items as $item)
                <div class="mini-item">
                    <img src="{{ $item->image }}" alt="{{ $item->product_name }}">
                    <div>
                        <b>{{ $item->product_name }}</b>
                        <small>{{ $item->name }} × {{ $item->quantity }}</small>
                    </div>
                    <span>{{ \App\Support\Shop::money($item->price * $item->quantity) }}</span>
                </div>
            @endforeach

            @include('jaju.totals')
            @include('jaju.coupon')

            <div style="margin-top: 18px; text-align: center;">
                <a href="/cart" class="text-link small">← Chỉnh sửa giỏ hàng</a>
            </div>
        </aside>
    </div>
</div>
@endsection
