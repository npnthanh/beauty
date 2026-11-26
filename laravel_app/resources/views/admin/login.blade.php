<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập Cổng Quản Trị · JaJu Boutique</title>
    <link rel="icon" href="/assets/jaju/brand-floral.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/inter.css">
    <link rel="stylesheet" href="/assets/jaju/shop.css">
    <link rel="stylesheet" href="/assets/jaju/admin.css">
</head>
<body class="admin-login-body">
    <div class="admin-login-wrap">
        <div class="admin-login-card">
            <div class="admin-login-header">
                <div class="admin-login-logo">
                    <img src="/assets/jaju/brand-floral.png" alt="JaJu Boutique Logo">
                </div>
                <h1>JaJu <span>BOUTIQUE</span></h1>
                <div class="admin-portal-badge">
                    <span class="badge-dot"></span>
                    <span>CỔNG QUẢN TRỊ HỆ THỐNG · ADMIN PORTAL</span>
                </div>
                <p class="admin-portal-subtitle">Dành riêng cho Quản trị viên &amp; Nhân sự vận hành JaJu Boutique tại Mỹ &amp; Việt Nam.</p>
            </div>

            @include('jaju.messages')

            <form action="/admin/login" method="post" class="admin-login-form">
                @csrf
                <div class="form-group">
                    <label for="admin-email">Email quản trị</label>
                    <div class="input-icon-wrap">
                        <input id="admin-email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@jaju.test" required autofocus autocomplete="username">
                    </div>
                </div>

                <div class="form-group">
                    <label for="admin-password">Mật khẩu</label>
                    <div class="input-icon-wrap">
                        <input id="admin-password" name="password" type="password" placeholder="••••••••••••" required autocomplete="current-password">
                    </div>
                </div>

                <div class="form-row-between">
                    <label class="remember-check">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>Ghi nhớ phiên đăng nhập</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-admin-login">
                    <span>Đăng nhập hệ thống</span>
                    <svg class="btn-arrow-svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </form>

            <div class="admin-credentials-hint">
                <div class="hint-title">✦ Tài khoản thử nghiệm (Demo Credentials):</div>
                <div class="hint-list">
                    <div class="hint-item">
                        <b>Quản trị viên (Admin):</b> <code>admin@jaju.test</code> / <code>JaJu@Demo2026!</code>
                    </div>
                    <div class="hint-item">
                        <b>Quản lý kho (Warehouse):</b> <code>warehouse@jaju.test</code> / <code>JaJu@Demo2026!</code>
                    </div>
                    <div class="hint-item">
                        <b>Biên tập viên (Editor):</b> <code>editor@jaju.test</code> / <code>JaJu@Demo2026!</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
