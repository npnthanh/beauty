@extends('admin.layout')
@section('title', 'Cấu hình website')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">THÔNG TIN & VẬN HÀNH</span>
        <h1>Cấu hình website</h1>
        <p>Thông tin thương hiệu hiển thị cho khách và quy tắc vận chuyển theo thị trường Mỹ & Việt Nam.</p>
    </div>
</div>

<form action="/admin/settings" method="post" enctype="multipart/form-data" class="admin-panel admin-edit">
    @csrf
    <div class="form-grid">
        @foreach(['store_name' => 'Tên cửa hàng', 'tagline' => 'Thông điệp thương hiệu', 'phone' => 'Hotline Mỹ (Zelle / Call)', 'phone_vn' => 'Hotline Việt Nam', 'email' => 'Email hỗ trợ', 'facebook' => 'Đường dẫn Facebook Fanpage', 'address' => 'Địa chỉ / khu vực phục vụ', 'zelle' => 'Hướng dẫn thanh toán Zelle (Mỹ)', 'venmo' => 'Hướng dẫn thanh toán Venmo (Mỹ)', 'bank' => 'Hướng dẫn thanh toán ngân hàng (Việt Nam)', 'usd_vnd' => 'Tỷ giá 1 USD → VND', 'shipping_US' => 'Phí giao hàng tại Mỹ (cent USD)', 'free_shipping_US' => 'Miễn phí giao tại Mỹ từ (cent USD)', 'shipping_VN' => 'Phí giao tại Việt Nam (cent USD)', 'free_shipping_VN' => 'Miễn phí giao tại Việt Nam từ (cent USD)'] as $key => $label)
            <label @class(['span-2' => in_array($key, ['bank', 'address', 'zelle', 'venmo', 'tagline'])])>
                {{ $label }}
                <input name="{{ $key }}" 
                       value="{{ old($key, $settings[$key] ?? '') }}" 
                       type="{{ str_starts_with($key, 'shipping') || str_starts_with($key, 'free_shipping') || $key === 'usd_vnd' ? 'number' : ($key === 'email' ? 'email' : 'text') }}">
            </label>
        @endforeach

        <div class="field span-2">
            <label>Logo thương hiệu</label>
            <input type="hidden" name="logo" id="hidden-logo" value="{{ old('logo', $settings['logo'] ?? '') }}">
            
            <div class="admin-upload-widget" data-upload-widget="logo">
                <div class="upload-dropzone" onclick="document.getElementById('upload_logo').click()">
                    <input type="file" 
                           name="upload_logo" 
                           id="upload_logo" 
                           accept="image/png,image/jpeg,image/webp,image/svg+xml" 
                           class="sr-only upload-file-input" 
                           data-preview-target="preview-box-logo"
                           onchange="window.handleAdminImageSelect && window.handleAdminImageSelect(this, 'preview-box-logo', 'hidden-logo')">
                    <div class="upload-dropzone-content">
                        <div class="upload-icon-circle">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                        </div>
                        <div class="upload-text">
                            <b class="upload-title">Bấm để tải Logo mới</b> hoặc kéo thả tệp vào đây
                            <span class="upload-hint">Định dạng hỗ trợ: PNG, JPG, WebP, SVG · Dung lượng tối đa: 5 MB</span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline btn-choose-file">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            <span>Chọn tệp Logo</span>
                        </button>
                    </div>
                </div>

                <div class="upload-preview-container @if(empty($settings['logo'])) is-empty @endif" id="preview-box-logo">
                    <div class="preview-card">
                        <div class="preview-img-wrap logo-preview-wrap">
                            <img src="{{ $settings['logo'] ?? '' }}" class="upload-preview-img" alt="Logo hiện tại" @if(empty($settings['logo'])) style="display: none;" @endif>
                        </div>
                        <div class="preview-info">
                            <div class="preview-info-header">
                                <span class="preview-status-badge @if(!empty($settings['logo'])) is-current @endif">
                                    {{ !empty($settings['logo']) ? 'Logo hiện tại' : 'Chưa có logo' }}
                                </span>
                                <span class="preview-file-name">{{ !empty($settings['logo']) ? basename($settings['logo']) : 'Chưa chọn tệp mới' }}</span>
                            </div>
                            <button type="button" class="btn-change-image" onclick="document.getElementById('upload_logo').click()">
                                <span>Đổi Logo khác</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @error('logo') <p class="error-text">{{ $message }}</p> @enderror
            @error('upload_logo') <p class="error-text">{{ $message }}</p> @enderror
        </div>

        <p class="muted small span-2" style="line-height: 1.7; margin-top: 10px;">
            ✦ Giá gốc và ngưỡng giao hàng lưu theo cent USD (100 cent = $1.00 USD). VND được quy đổi theo tỷ giá quản trị thiết lập tại đây. Đơn hàng cũ lưu giữ nguyên tỷ giá thời điểm tạo đơn.
        </p>
    </div>

    <div class="edit-actions">
        <button class="btn">Lưu cấu hình website</button>
    </div>
</form>
@endsection
