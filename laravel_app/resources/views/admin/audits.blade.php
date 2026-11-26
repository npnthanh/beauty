@extends('admin.layout')
@section('title', 'Nhật ký hoạt động')

@section('content')
<div class="admin-heading">
    <div>
        <span class="eyebrow">LỊCH SỬ VẬN HÀNH</span>
        <h1>Nhật ký hoạt động hệ thống</h1>
        <p>Ghi nhận minh bạch người thực hiện và các thay đổi dữ liệu quan trọng.</p>
    </div>
</div>

<section class="admin-panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Thời gian</th>
                    <th>Người thực hiện</th>
                    <th>Hành động</th>
                    <th>Đối tượng</th>
                    <th>Chi tiết thay đổi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td><small>{{ $log->created_at }}</small></td>
                        <td><b>{{ $log->user_name ?? 'Hệ thống' }}</b></td>
                        <td><span class="badge">{{ $log->action }}</span></td>
                        <td><code>{{ $log->subject }}</code></td>
                        <td>{{ $log->detail }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-cell">Chưa có nhật ký hoạt động nào được ghi nhận.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</section>
@endsection
