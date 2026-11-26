@php($customerOrders = \Illuminate\Support\Facades\DB::table('jaju_orders')->where('user_id', $record->id)->latest()->get())
<section class="admin-panel">
    <div class="panel-heading">
        <h2>Lịch sử mua hàng · {{ $record->name }}</h2>
        <span class="date-chip">{{ $customerOrders->count() }} đơn hàng</span>
    </div>
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th>Tổng cộng</th>
                    <th>Thanh toán</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customerOrders as $order)
                    <tr>
                        <td>
                            <a class="table-link" href="/admin/orders/{{ $order->id }}">{{ $order->number }}</a>
                        </td>
                        <td><small>{{ $order->created_at }}</small></td>
                        <td>
                            <span class="badge {{ $order->status }}">{{ \App\Support\Shop::label($order->status) }}</span>
                        </td>
                        <td>
                            <b>{{ \App\Support\Shop::money($order->total, $order->currency, $order->exchange_rate) }}</b>
                        </td>
                        <td>
                            <span class="badge {{ $order->payment_status }}">{{ \App\Support\Shop::label($order->payment_status) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty-cell">Khách hàng chưa phát sinh đơn hàng nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="admin-panel">
    <div class="panel-heading">
        <h2>Địa chỉ nhận hàng đã lưu</h2>
    </div>
    @foreach(\Illuminate\Support\Facades\DB::table('jaju_addresses')->where('user_id', $record->id)->get() as $address)
        <div class="address-card">
            <b>{{ $address->name }} · {{ $address->phone }}</b>
            <p>{{ $address->line1 }}, {{ $address->city }}, {{ $address->region }} {{ $address->postal }}, {{ $address->country }}</p>
        </div>
    @endforeach
</section>
