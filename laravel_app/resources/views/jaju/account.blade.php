@extends('jaju.layout')
@section('title', 'Tài khoản của tôi')

@section('content')
<div class="container section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">YOUR JAJU SPACE</span>
            <h1>Chào {{ auth()->user()->name }}.</h1>
            <p class="muted">Không gian cá nhân: thông tin liên hệ, sổ địa chỉ và lịch sử đơn hàng của bạn.</p>
        </div>
        <div class="inline-actions">
            @if(auth()->user()->role !== 'customer')
                <a class="btn btn-outline" href="/admin">Trang quản trị ↗</a>
            @endif
            <form action="/logout" method="post">
                @csrf
                <button class="text-link" style="display: inline-flex; align-items: center; gap: 4px;">
                    <span>Đăng xuất</span>
                    <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </button>
            </form>
        </div>
    </div>

    <div class="account-grid">
        <div>
            <section class="panel">
                <h2>Thông tin cá nhân</h2>
                <form method="post" action="/account" class="stack-form">
                    @csrf
                    @method('PATCH')
                    <label>
                        Họ và tên
                        <input name="name" value="{{ old('name', auth()->user()->name) }}" required>
                    </label>
                    <label>
                        Email (đăng nhập)
                        <input value="{{ auth()->user()->email }}" disabled style="background: var(--surface-alt); cursor: not-allowed;">
                    </label>
                    <label>
                        Số điện thoại
                        <input name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="Số điện thoại của bạn">
                    </label>

                    <details style="margin-top: 10px;">
                        <summary>Đổi mật khẩu tài khoản</summary>
                        <div style="padding-top: 14px;">
                            <label>
                                Mật khẩu hiện tại
                                <input type="password" name="current_password" autocomplete="current-password">
                            </label>
                            <label>
                                Mật khẩu mới
                                <input type="password" name="password" autocomplete="new-password" minlength="10">
                            </label>
                            <label>
                                Xác nhận mật khẩu mới
                                <input type="password" name="password_confirmation" autocomplete="new-password">
                            </label>
                        </div>
                    </details>

                    <button class="btn" style="margin-top: 8px;">Lưu thông tin</button>
                </form>
            </section>

            <section class="panel">
                <h2>Sổ địa chỉ nhận hàng</h2>
                @foreach($addresses as $address)
                    <div class="address-card">
                        <b style="color: var(--ink); font-size: 14px;">{{ $address->name }} · {{ $address->country }}</b>
                        <p>{{ $address->line1 }}, {{ $address->city }}, {{ $address->region }} {{ $address->postal }}<br>{{ $address->phone }}</p>
                        <form action="/account/addresses/{{ $address->id }}" method="post" data-confirm="Xóa địa chỉ này?">
                            @csrf
                            @method('DELETE')
                            <button class="text-link small" style="color: #A33630;">Xóa địa chỉ</button>
                        </form>
                        @include('jaju.address-edit')
                    </div>
                @endforeach

                <details style="margin-top: 18px;">
                    <summary>+ Thêm địa chỉ mới</summary>
                    <form method="post" action="/account/addresses" class="stack-form" style="margin-top: 14px;">
                        @csrf
                        @foreach(['name' => 'Người nhận', 'phone' => 'Điện thoại', 'line1' => 'Số nhà, tên đường', 'city' => 'Thành phố', 'region' => 'Tiểu bang / tỉnh', 'postal' => 'Mã bưu chính'] as $field => $label)
                            <label>
                                {{ $label }}
                                <input name="{{ $field }}" @required(in_array($field, ['name', 'phone', 'line1', 'city']))>
                            </label>
                        @endforeach
                        <label>
                            Quốc gia
                            <select name="country">
                                <option value="US">Mỹ (United States)</option>
                                <option value="VN">Việt Nam</option>
                            </select>
                        </label>
                        <button class="btn" style="margin-top: 6px;">Lưu địa chỉ</button>
                    </form>
                </details>
            </section>
        </div>

        <section class="panel order-history">
            <h2>Những đơn hàng của bạn</h2>
            @forelse($orders as $order)
                <a class="history-row" href="/orders/{{ $order->number }}">
                    <div>
                        <b style="color: var(--ink);">{{ $order->number }}</b>
                        <small>{{ date('d/m/Y', strtotime($order->created_at)) }} · {{ $order->country }}</small>
                    </div>
                    <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
                    <b>{{ \App\Support\Shop::money($order->total, $order->currency, $order->exchange_rate) }}</b>
                    <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            @empty
                <div class="empty-state">
                    <h3>Chưa có đơn hàng nào</h3>
                    <p>Bắt đầu hành trình chăm sóc sức khỏe & sắc đẹp ngay hôm nay.</p>
                    <a class="text-link" href="/shop" style="display: inline-flex; align-items: center; gap: 4px;">
                        <span>Tìm điều bạn yêu thích</span>
                        <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                    </a>
                </div>
            @endforelse
            {{ $orders->links() }}
        </section>
    </div>
</div>
@endsection
