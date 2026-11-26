@extends('admin.layout')
@section('title', 'Đổi trả & hoàn tiền')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">CHĂM SÓC SAU MUA</span>
        <h1>Đổi trả & hoàn tiền</h1>
        <p>Phê duyệt yêu cầu đổi trả, tiếp nhận hàng về kho và xử lý hoàn tiền minh bạch.</p>
    </div>
</div>

@forelse($returns as $return)
    <section class="admin-panel">
        <div class="panel-heading">
            <h2>
                <a href="/admin/orders/{{ $return->order_id }}" class="table-link" style="display: inline-flex; align-items: center; gap: 4px;">
                    <span>Đơn hàng #{{ $return->number }}</span>
                    <svg class="btn-arrow-svg" width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4"/></svg>
                </a>
            </h2>
            <span class="badge {{ $return->status }}">{{ \App\Support\Shop::label($return->status) }}</span>
        </div>
        <p><b>Khách hàng: {{ $return->name }}</b> · Thời gian gửi yêu cầu: {{ $return->created_at }}</p>
        <p style="background: var(--surface-alt); padding: 14px; border-radius: var(--radius-sm); border: 1px solid var(--line-subtle);">
            <strong>Lý do yêu cầu:</strong> {{ $return->reason }}
        </p>

        <form method="post" action="/admin/returns/{{ $return->id }}" class="form-grid" style="margin-top: 20px;">
            @csrf
            @method('PATCH')
            <label>
                Trạng thái xử lý
                <select name="status">
                    @foreach(['requested', 'approved', 'rejected', 'received'] as $status)
                        <option value="{{ $status }}" @selected($return->status === $status)>{{ \App\Support\Shop::label($status) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Ghi chú phản hồi cho khách
                <input name="admin_note" value="{{ $return->admin_note }}" placeholder="Lưu ý hướng dẫn đóng gói hoặc lý do từ chối...">
            </label>
            <p class="muted small span-2">
                ✦ Khi chuyển sang "Đã nhận hàng" (received), hệ thống tự động nhập lại kho toàn bộ số lượng sản phẩm trong đơn đúng một lần. Chỉ xác nhận khi đã kiểm tra kiện hàng đạt chuẩn.
            </p>
            <button class="btn" style="margin-top: 8px;">Lưu xử lý yêu cầu</button>
        </form>
    </section>
@empty
    <section class="admin-panel empty-state">
        <h2>Chưa có yêu cầu đổi trả nào</h2>
        <p>Các yêu cầu đổi hàng hoặc hoàn tiền từ khách hàng sẽ hiển thị tại đây.</p>
    </section>
@endforelse

{{ $returns->links() }}
@endsection
