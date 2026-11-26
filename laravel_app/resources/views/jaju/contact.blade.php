@extends('jaju.layout')
@section('title', 'Kết nối cùng JaJu')

@section('content')
<section class="page-intro">
    <div class="container">
        <span class="eyebrow">WE'RE HERE FOR YOU</span>
        <h1>JaJu luôn sẵn sàng lắng nghe.</h1>
        <p>Một câu hỏi về cách dùng sản phẩm, lời khuyên chăm sóc da & sức khỏe, hay một điều bạn muốn chia sẻ.</p>
    </div>
</section>

<section class="container section contact-grid">
    <div class="contact-copy">
        <h2>Cùng tìm điều phù hợp<br>nhất với bạn.</h2>
        <p class="muted">
            Admin JaJu là người Việt đang sinh sống tại Mỹ (Houston, Texas). Chúng mình hiểu rõ nhu cầu chăm sóc sức khỏe và làm đẹp của kiều bào tại Mỹ cũng như khách hàng tại Việt Nam.
        </p>

        <div class="contact-detail">
            <span class="eyebrow">HOTLINE MỸ (CALL / TEXT / ZELLE)</span>
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a>
        </div>

        @if($settings['phone_vn'] ?? null)
            <div class="contact-detail">
                <span class="eyebrow">HOTLINE VIỆT NAM (ZALO / CALL)</span>
                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone_vn']) }}">{{ $settings['phone_vn'] }}</a>
            </div>
        @endif

        <div class="contact-detail">
            <span class="eyebrow">GẶP NHAU TRÊN FACEBOOK</span>
            <a href="{{ $settings['facebook'] }}" target="_blank" rel="noopener">JaJu Boutique Fanpage ↗</a>
        </div>

        <p class="muted small">{{ $settings['address'] }}</p>

        <div class="contact-logo">
            <img src="/assets/jaju/brand-floral.png" alt="Thông tin thương hiệu JaJu Boutique">
        </div>
    </div>

    <form method="post" action="/contact" class="panel form-grid">
        @csrf
        <h2 class="span-2">Gửi một lời nhắn riêng</h2>

        <label>
            Họ và tên
            <input name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="120" placeholder="Nguyễn Văn A">
        </label>
        <label>
            Số điện thoại
            <input name="phone" value="{{ old('phone', auth()->user()?->phone) }}" maxlength="30" placeholder="Số điện thoại của bạn">
        </label>
        <label class="span-2">
            Email
            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required maxlength="190" placeholder="email@example.com">
        </label>
        <label class="span-2">
            Bạn cần JaJu hỗ trợ về...
            <input name="subject" value="{{ old('subject', request('subject')) }}" required maxlength="150" placeholder="Tư vấn sản phẩm / Đơn hàng / Đổi trả...">
        </label>
        <label class="span-2">
            Lời nhắn của bạn
            <textarea name="message" rows="6" required minlength="10" maxlength="5000" placeholder="Hãy chia sẻ với JaJu nhu cầu của bạn (tình trạng da, vóc dáng, hoặc câu hỏi về đơn hàng)...">{{ old('message') }}</textarea>
        </label>

        <label class="honeypot" aria-hidden="true">
            Website
            <input name="website" tabindex="-1" autocomplete="off">
        </label>

        <p class="muted small span-2">
            Thông tin của bạn được bảo mật tuyệt đối theo <a href="/policies/quyen-rieng-tu" style="color: var(--plum); text-decoration: underline;">chính sách quyền riêng tư</a>.
        </p>

        <button class="btn span-2">
            Gửi lời nhắn @include('jaju.icon', ['name' => 'arrow'])
        </button>
    </form>
</section>
@endsection
