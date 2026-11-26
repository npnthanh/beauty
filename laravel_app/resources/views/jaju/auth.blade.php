@extends('jaju.layout')
@section('title', ['login' => 'Đăng nhập', 'register' => 'Tạo tài khoản', 'forgot' => 'Quên mật khẩu', 'reset' => 'Đặt lại mật khẩu'][$mode])
@section('auth_layout', true)

@section('content')
<section class="auth-section container">
    <div class="auth-art">
        <img src="/assets/jaju/brand-original.png" alt="JaJu Boutique">
        <span class="eyebrow">A LITTLE CARE, EVERY DAY</span>
        <h2>Chào bạn,<br>mừng bạn đến với JaJu.</h2>
        <p class="muted small" style="margin-top: 10px;">Thời trang · Sắc đẹp · Sức khỏe Hàn Quốc phục vụ tại Mỹ & Việt Nam.</p>
    </div>

    <div class="auth-panel">
        <span class="eyebrow">YOUR JAJU SPACE</span>
        <h1>{{ ['login' => 'Thật vui khi gặp lại bạn.', 'register' => 'Bắt đầu cùng JaJu.', 'forgot' => 'Tìm lại kết nối.', 'reset' => 'Mật khẩu mới, khởi đầu mới.'][$mode] }}</h1>
        <p class="muted">
            {{ $mode === 'login' ? 'Đăng nhập để xem lịch sử mua sắm, theo dõi tiến trình đơn hàng và nhận tư vấn riêng.' : ($mode === 'forgot' ? 'Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu an toàn.' : 'Tạo tài khoản để đồng hành cùng JaJu trong hành trình chăm sóc sức khỏe & sắc đẹp.') }}
        </p>

        <form method="post" action="{{ ['login' => '/login', 'register' => '/register', 'forgot' => '/forgot-password', 'reset' => '/reset-password'][$mode] }}" class="stack-form">
            @csrf
            @if($mode === 'reset')
                <input type="hidden" name="token" value="{{ $token }}">
            @endif

            @if($mode === 'register')
                <label>
                    Họ và tên
                    <input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="Nguyễn Văn A">
                </label>
            @endif

            <label>
                Email
                <input name="email" type="email" value="{{ old('email', $email ?? '') }}" required maxlength="190" autocomplete="email" placeholder="example@gmail.com">
            </label>

            @if($mode !== 'forgot')
                <label>
                    Mật khẩu
                    <input name="password" type="password" required minlength="{{ $mode === 'login' ? 1 : 10 }}" autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" placeholder="••••••••">
                </label>
            @endif

            @if(in_array($mode, ['register', 'reset']))
                <label>
                    Xác nhận mật khẩu
                    <input name="password_confirmation" type="password" required autocomplete="new-password" placeholder="••••••••">
                </label>
                <p class="muted small" style="margin-top: -6px;">Ít nhất 10 ký tự, gồm cả chữ và số để bảo mật.</p>
            @endif

            @if($mode === 'login')
                <div class="form-between">
                    <label class="check">
                        <input type="checkbox" name="remember" value="1">
                        <span>Ghi nhớ đăng nhập</span>
                    </label>
                    <a href="/forgot-password" class="small" style="color: var(--plum); font-weight: 500;">Quên mật khẩu?</a>
                </div>
            @endif

            <button class="btn full" style="margin-top: 8px;">
                <span>{{ ['login' => 'Đăng nhập', 'register' => 'Tạo tài khoản', 'forgot' => 'Gửi hướng dẫn đặt lại', 'reset' => 'Lưu mật khẩu mới'][$mode] }}</span>
                <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>

        <p class="auth-switch">
            @if($mode === 'login')
                Chưa có tài khoản? <a href="/register">Đăng ký cùng JaJu</a>
            @else
                <a href="/login" style="display: inline-flex; align-items: center; gap: 4px;">
                    <svg class="btn-arrow-left-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.667 8H3.333M7.333 12L3.333 8l4-4"/></svg>
                    <span>Quay lại đăng nhập</span>
                </a>
            @endif
        </p>
    </div>
</section>
@endsection
