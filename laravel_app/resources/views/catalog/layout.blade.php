<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'THABERO LLC')</title>
    <link rel="icon" href="/assets/Thank_you_32x32.png">
    <link rel="stylesheet" href="/assets/theme.scss.css">
    <link rel="stylesheet" href="/assets/host.css">
</head>
<body>
<header class="host-header wrapper">
    <a href="/"><img src="/assets/Thabero_d_i_mau_180x.jpg" alt="THABERO LLC" width="110"></a>
    <nav aria-label="Điều hướng"><a href="/">Trang chủ</a><a href="/collections">Danh mục</a><a href="/search">Sản phẩm</a><a href="/pages/contact-us">Liên hệ</a></nav>
</header>
<main class="wrapper main-content">@yield('content')</main>
<footer class="wrapper host-footer">THABERO LLC · <a href="/pages/contact-us">Liên hệ cửa hàng</a></footer>
</body>
</html>
