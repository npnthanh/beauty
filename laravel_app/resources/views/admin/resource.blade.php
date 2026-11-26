@extends('admin.layout')
@section('title', $config['title'])

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">QUẢN LÝ CỬA HÀNG</span>
        <h1>{{ $config['title'] }}</h1>
        <p>{{ $records->total() }} bản ghi · Quản lý dữ liệu hệ thống tại đây.</p>
    </div>
    @unless($config['noCreate'] ?? false)
        <a class="btn" href="/admin/{{ $resource }}/create">+ Thêm mới</a>
    @endunless
</div>

<section class="admin-panel">
    <form class="admin-search-bar-wrap" method="get">
        <div class="admin-search-input-group">
            <span class="search-icon">🔍</span>
            <input name="q" value="{{ request('q') }}" placeholder="Tìm kiếm trong {{ mb_strtolower($config['title']) }}..." aria-label="Tìm dữ liệu">
            @if(request('q'))
                <a class="search-clear-btn" href="/admin/{{ $resource }}" title="Xóa tìm kiếm">✕</a>
            @endif
        </div>
        <button class="btn btn-outline btn-filter">Tìm kiếm</button>
        @if(request('q'))
            <a class="btn-reset-filters" href="/admin/{{ $resource }}">Đặt lại</a>
        @endif
    </form>

    <div class="table-scroll">
        <table class="modern-table">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    @if(isset($config['fields']['image']))
                        <th style="width: 50px;">Ảnh</th>
                    @endif
                    @foreach($config['columns'] as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th style="text-align: right; min-width: 140px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                    <tr>
                        <td class="muted">#{{ $record->id }}</td>
                        @if(isset($config['fields']['image']))
                            <td>
                                @if(!empty($record->image))
                                    <img src="{{ $record->image }}" class="table-thumb" alt="" loading="lazy">
                                @else
                                    <div class="table-thumb empty">—</div>
                                @endif
                            </td>
                        @endif
                        @foreach($config['columns'] as $field => $label)
                            <td>
                                @if(in_array($field, ['active', 'published']))
                                    <span class="badge {{ $record->{$field} ? 'paid' : 'cancelled' }}">
                                        {{ $record->{$field} ? 'Hoạt động' : 'Tạm ẩn' }}
                                    </span>
                                @elseif(in_array($field, ['status', 'role', 'type']))
                                    <span class="badge {{ $record->{$field} }}">
                                        {{ \App\Support\Shop::label($record->{$field}) }}
                                    </span>
                                @elseif(in_array($field, ['price', 'min_order']))
                                    <b class="table-price-text">{{ \App\Support\Shop::money($record->{$field}, 'USD', 1) }}</b>
                                @elseif($field === 'category_id')
                                    <span class="category-chip">{{ \Illuminate\Support\Facades\DB::table('jaju_categories')->where('id', $record->{$field})->value('name') }}</span>
                                @elseif($field === 'name' || $field === 'title')
                                    <b class="table-item-name">{{ $record->{$field} }}</b>
                                @else
                                    <span class="table-cell-text">{{ \Illuminate\Support\Str::limit((string)$record->{$field}, 85) }}</span>
                                @endif
                            </td>
                        @endforeach
                        <td style="text-align: right; white-space: nowrap;">
                            <div class="admin-action-group">
                                <a class="admin-btn-action btn-action-edit" href="/admin/{{ $resource }}/{{ $record->id }}/edit" title="{{ $resource === 'contacts' ? 'Xử lý' : 'Chỉnh sửa' }}">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    <span>{{ $resource === 'contacts' ? 'Xử lý' : 'Sửa' }}</span>
                                </a>
                                @unless($config['noDelete'] ?? false)
                                    <form method="post" action="/admin/{{ $resource }}/{{ $record->id }}" class="admin-action-form" data-confirm="Bạn có chắc chắn muốn xóa bản ghi này?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn-action btn-action-delete" title="Xóa bản ghi">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                            <span>Xóa</span>
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($config['columns']) + (isset($config['fields']['image']) ? 3 : 2) }}" class="empty-cell">
                            Chưa có dữ liệu nào phù hợp.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="table-pagination-footer">
        {{ $records->links() }}
    </div>
</section>
@endsection
