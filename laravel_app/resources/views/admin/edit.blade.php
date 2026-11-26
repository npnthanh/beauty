@extends('admin.layout')
@section('title', $config['title'])

@section('content')
<div class="admin-heading">
    <div>
        <a class="text-link" href="/admin/{{ $resource }}" style="margin-bottom: 8px; display: inline-flex; align-items: center; gap: 4px;">
            <svg class="btn-arrow-left-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.667 8H3.333M7.333 12L3.333 8l4-4"/></svg>
            <span>Quay lại danh sách {{ mb_strtolower($config['title']) }}</span>
        </a>
        <h1>{{ $record ? 'Chỉnh sửa' : 'Thêm mới' }} {{ mb_strtolower($config['title']) }}</h1>
    </div>
</div>

<form method="post" action="/admin/{{ $resource }}{{ $record ? '/' . $record->id : '' }}" enctype="multipart/form-data" class="admin-panel admin-edit">
    @csrf
    @if($record)
        @method('PUT')
    @endif

    <div class="form-grid">
        @foreach($config['fields'] as $field => $spec)
            @php($value = old($field, $record?->{$field} ?? ($spec[1] === 'checkbox' ? true : (($spec[1] === 'number' || $spec[1] === 'money') && str_contains($spec[2], 'required') ? 0 : ''))))
            @php($required = str_contains($spec[2], 'required'))
            <div @class(['field', 'span-2' => in_array($spec[1], ['textarea', 'image'])])>
                @if($spec[1] === 'checkbox')
                    <label class="check" style="margin-top: 10px;">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked($value)>
                        <span>{{ $spec[0] }}</span>
                    </label>
                @else
                    <label for="field-{{ $field }}">
                        {{ $spec[0] }} @if($required)<span class="required">*</span>@endif
                    </label>

                    @if($spec[1] === 'textarea')
                        <textarea id="field-{{ $field }}" name="{{ $field }}" rows="{{ in_array($field, ['description', 'body']) ? 10 : 4 }}" @required($required)>{{ $value }}</textarea>
                    @elseif(in_array($spec[1], ['category', 'brand', 'product', 'select']))
                        <select id="field-{{ $field }}" name="{{ $field }}" @required($required)>
                            @unless($spec[1] === 'select')
                                <option value="">— Chọn {{ mb_strtolower($spec[0]) }} —</option>
                            @endunless
                            @foreach($spec[1] === 'select' ? array_combine($spec[3], array_map(fn($s) => \App\Support\Shop::label($s), $spec[3])) : $options[$spec[1]] as $key => $label)
                                <option value="{{ $key }}" @selected((string)$value === (string)$key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @elseif($spec[1] === 'image')
                        <input type="hidden" name="{{ $field }}" id="hidden-{{ $field }}" value="{{ $value }}">
                        
                        <div class="admin-upload-widget" data-upload-widget="{{ $field }}">
                            <div class="upload-dropzone" onclick="document.getElementById('upload_{{ $field }}').click()">
                                <input type="file" 
                                       name="upload_{{ $field }}" 
                                       id="upload_{{ $field }}" 
                                       accept="image/png,image/jpeg,image/webp" 
                                       class="sr-only upload-file-input" 
                                       data-preview-target="preview-box-{{ $field }}"
                                       onchange="window.handleAdminImageSelect && window.handleAdminImageSelect(this, 'preview-box-{{ $field }}', 'hidden-{{ $field }}')">
                                <div class="upload-dropzone-content">
                                    <div class="upload-icon-circle">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <polyline points="21 15 16 10 5 21"/>
                                        </svg>
                                    </div>
                                    <div class="upload-text">
                                        <b class="upload-title">Bấm để chọn ảnh</b> hoặc kéo thả tệp vào đây
                                        <span class="upload-hint">Định dạng hỗ trợ: JPG, PNG, WebP · Dung lượng tối đa: 5 MB</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline btn-choose-file">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                        <span>Tải ảnh từ máy</span>
                                    </button>
                                </div>
                            </div>

                            <div class="upload-preview-container @if(!$value) is-empty @endif" id="preview-box-{{ $field }}">
                                <div class="preview-card">
                                    <div class="preview-img-wrap">
                                        <img src="{{ $value ?: '' }}" class="upload-preview-img" alt="Xem trước ảnh" @if(!$value) style="display: none;" @endif>
                                    </div>
                                    <div class="preview-info">
                                        <div class="preview-info-header">
                                            <span class="preview-status-badge @if($value) is-current @endif">
                                                {{ $value ? 'Ảnh hiện tại' : 'Chưa có ảnh' }}
                                            </span>
                                            <span class="preview-file-name" title="{{ $value }}">{{ $value ? basename($value) : 'Chưa chọn tệp ảnh mới' }}</span>
                                        </div>
                                        <button type="button" class="btn-change-image" onclick="document.getElementById('upload_{{ $field }}').click()">
                                            <span>Đổi ảnh khác</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <input id="field-{{ $field }}" 
                               name="{{ $field }}" 
                               type="{{ $spec[1] === 'money' ? 'number' : $spec[1] }}" 
                               @if($spec[1] === 'money')step="0.01" min="0"@endif 
                               value="{{ $spec[1] === 'password' ? '' : ($spec[1] === 'money' && $record && !old() && $value !== null ? $value / 100 : $value) }}" 
                               @required($required) 
                               @if(in_array($field, ['name', 'title']))data-slug-source @endif 
                               @if($field === 'stock' && $record)readonly style="background: var(--surface-alt); cursor: not-allowed;" @endif>
                    @endif
                @endif

                @error($field)
                    <p class="error-text">{{ $message }}</p>
                @enderror
                @error('upload_'.$field)
                    <p class="error-text">{{ $message }}</p>
                @enderror
            </div>
        @endforeach
    </div>

    <div class="edit-actions">
        <a class="btn btn-outline" href="/admin/{{ $resource }}">Quay lại</a>
        <button class="btn">
            Lưu thay đổi @include('jaju.icon', ['name' => 'check'])
        </button>
    </div>

    @if($resource === 'products' && $record)
        <p class="muted small" style="margin-top: 12px;">
            ✦ Giá và tồn kho nằm tại <a class="table-link" href="/admin/variants">Biến thể & giá bán</a>. Hãy tạo ít nhất một biến thể để khách có thể mua sản phẩm.
        </p>
    @endif
    @if($resource === 'staff')
        <p class="muted small" style="margin-top: 12px;">
            ✦ Phân quyền vai trò: <b>Quản lý</b> (sản phẩm, kho, đơn, khách, báo cáo); <b>Biên tập</b> (nội dung bài viết, banner, menu); <b>Kho</b> (điều chỉnh tồn kho, quy trình giao hàng); <b>Quản trị viên</b> (toàn quyền).
        </p>
    @endif
</form>

@if($resource === 'customers' && $record)
    @include('admin.customer-detail')
@endif
@endsection
