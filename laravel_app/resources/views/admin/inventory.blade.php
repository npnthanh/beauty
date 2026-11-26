@extends('admin.layout')
@section('title', 'Kho hàng')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">MỌI THAY ĐỔI ĐỀU ĐƯỢC GHI NHẬN</span>
        <h1>Quản lý kho hàng</h1>
        <p>Theo dõi mức tồn, cảnh báo hết hàng và điều chỉnh số lượng theo từng SKU.</p>
    </div>
</div>

<section class="admin-panel">
    <div class="panel-heading">
        <h2>Nhập / điều chỉnh tồn kho</h2>
        <p>Ghi nhận tăng/giảm tồn kho kèm lý do cụ thể</p>
    </div>
    <form action="/admin/inventory" method="post" class="form-grid">
        @csrf
        <label class="span-2">
            Chọn biến thể / SKU
            <select name="variant_id">
                @foreach($variants as $v)
                    <option value="{{ $v->id }}">{{ $v->sku }} · {{ $v->product_name }} · {{ $v->name }} (Hiện có: {{ $v->stock }})</option>
                @endforeach
            </select>
        </label>
        <label>
            Số lượng thay đổi
            <input name="change" type="number" required placeholder="Ví dụ: 10 (nhập thêm) hoặc -2 (giảm)">
        </label>
        <label>
            Lý do điều chỉnh
            <input name="reason" required minlength="5" maxlength="190" placeholder="Nhập thêm hàng từ Hàn Quốc / Kiểm kê định kỳ...">
        </label>
        <button class="btn" style="margin-top: 8px;">Lưu điều chỉnh kho</button>
    </form>
</section>

<section class="admin-panel">
    <div class="panel-heading">
        <h2>Tồn kho hiện tại</h2>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Sản phẩm</th>
                    <th>Biến thể</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                @foreach($variants as $v)
                    <tr>
                        <td><code>{{ $v->sku }}</code></td>
                        <td><b>{{ $v->product_name }}</b></td>
                        <td>{{ $v->name }}</td>
                        <td><b style="font-size: 14px;">{{ $v->stock }}</b></td>
                        <td>
                            @if($v->stock <= $v->low_stock)
                                <span class="badge pending">{{ $v->stock ? 'Sắp hết hàng' : 'Hết hàng' }}</span>
                            @else
                                <span class="badge paid">Còn hàng an toàn</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<section class="admin-panel">
    <div class="panel-heading">
        <h2>Nhật ký biến động kho</h2>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>SKU</th>
                    <th>Số lượng</th>
                    <th>Lý do</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td><small>{{ $log->created_at }}</small></td>
                        <td><code>{{ $log->sku }}</code></td>
                        <td>
                            <b style="color: {{ $log->change > 0 ? 'var(--sage-dark)' : '#A33630' }};">
                                {{ $log->change > 0 ? '+' : '' }}{{ $log->change }}
                            </b>
                        </td>
                        <td>{{ $log->reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</section>
@endsection
