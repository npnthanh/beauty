<?php
namespace App\Services;

use App\Support\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    private function fail(string $message): never { throw ValidationException::withMessages(['cart'=>$message]); }

    public function cart(): array
    {
        $cart = session('cart', []); $items = []; $subtotal = 0;
        if ($cart) {
            $variants = DB::table('jaju_variants as v')->join('jaju_products as p','p.id','=','v.product_id')->join('jaju_categories as c','c.id','=','p.category_id')
                ->whereIn('v.id', array_keys($cart))->select('v.*','p.name as product_name','p.slug','p.image as product_image','p.status','c.active as category_active')->get();
            foreach ($variants as $v) {
                $v->quantity = (int) $cart[$v->id]; $v->image = $v->image ?: $v->product_image;
                $items[] = $v; $subtotal += $v->quantity * $v->price;
            }
        }
        $coupon = null; $discount = 0; $couponError = null;
        if ($code = session('coupon')) {
            $coupon = DB::table('jaju_coupons')->where('code',$code)->first();
            if (!$this->validCoupon($coupon, $subtotal)) { $couponError = 'Mã giảm giá đã hết hạn, hết lượt hoặc đơn chưa đủ điều kiện.'; $coupon = null; }
            else $discount = min($subtotal, $coupon->type === 'percent' ? (int) floor($subtotal*$coupon->value/100) : $coupon->value);
        }
        $market = Shop::country();
        $threshold = (int) Shop::setting('free_shipping_'.$market, $market === 'US' ? 10000 : 4000);
        $shipping = !$items || $subtotal-$discount >= $threshold ? 0 : (int) Shop::setting('shipping_'.$market, $market === 'US' ? 695 : 200);
        return compact('items','subtotal','discount','shipping','coupon','couponError') + ['total'=>$subtotal-$discount+$shipping];
    }

    public function validCoupon($coupon, int $subtotal): bool
    {
        return $coupon && $coupon->active && $coupon->used < $coupon->limit && $subtotal >= $coupon->min_order
            && (!$coupon->starts_at || $coupon->starts_at <= now()->toDateString()) && (!$coupon->ends_at || $coupon->ends_at >= now()->toDateString());
    }

    public function place(array $data, string $token): object
    {
        return DB::transaction(function () use ($data,$token) {
            if ($existing = DB::table('jaju_orders')->where('checkout_token',$token)->first()) return $existing;
            $cart = $this->cart();
            if (!$cart['items']) $this->fail('Giỏ hàng đang trống.');
            if (count($cart['items']) !== count(session('cart', []))) $this->fail('Một sản phẩm không còn tồn tại. Vui lòng cập nhật giỏ hàng.');
            if ($cart['couponError']) $this->fail($cart['couponError']);
            if ($cart['coupon']) {
                $coupon = DB::table('jaju_coupons')->where('id',$cart['coupon']->id)->lockForUpdate()->first();
                if (!$this->validCoupon($coupon,$cart['subtotal'])) $this->fail('Mã giảm giá đã hết lượt sử dụng.');
                DB::table('jaju_coupons')->where('id',$coupon->id)->increment('used');
            }
            // Lock the variants in a stable order; calculate each price again inside the transaction.
            usort($cart['items'], fn($a,$b)=>$a->id <=> $b->id);
            foreach ($cart['items'] as $item) {
                $current = DB::table('jaju_variants')->where('id',$item->id)->lockForUpdate()->first();
                $product = DB::table('jaju_products')->where('id',$item->product_id)->lockForUpdate()->first();
                $categoryActive = $product && DB::table('jaju_categories')->where('id',$product->category_id)->value('active');
                if (!$current || !$product || $product->status !== 'active' || !$categoryActive || $current->stock < $item->quantity) $this->fail('Sản phẩm '.$item->product_name.' không đủ hàng hoặc đã ngừng bán.');
                if ($current->price !== $item->price) $this->fail('Giá sản phẩm vừa thay đổi. Vui lòng kiểm tra lại giỏ hàng.');
                if (!DB::table('jaju_variants')->where('id',$item->id)->where('stock','>=',$item->quantity)->decrement('stock',$item->quantity)) $this->fail('Sản phẩm vừa hết hàng.');
                DB::table('jaju_inventory')->insert(['variant_id'=>$item->id,'sku'=>$item->sku,'change'=>-$item->quantity,'reason'=>'Giữ hàng cho đơn mua','user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
            }
            $id = DB::table('jaju_orders')->insertGetId([
                'number'=>'JJ-'.now()->format('ymd').'-'.Str::upper(Str::random(6)), 'user_id'=>auth()->id(),'checkout_token'=>$token,
                'name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone'],
                'address'=>implode(', ',array_filter([$data['line1'],$data['city'],$data['region']??'',$data['postal']??''])),
                'country'=>Shop::country(),'currency'=>Shop::currency(),'exchange_rate'=>Shop::rate(),
                'subtotal'=>$cart['subtotal'],'discount'=>$cart['discount'],'shipping'=>$cart['shipping'],'total'=>$cart['total'],
                'coupon_code'=>$cart['coupon']->code??null,'payment_method'=>$data['payment_method'],'status'=>'pending','payment_status'=>'unpaid',
                'note'=>$data['note']??null,'created_at'=>now(),'updated_at'=>now(),
            ]);
            foreach ($cart['items'] as $item) DB::table('jaju_order_items')->insert([
                'order_id'=>$id,'variant_id'=>$item->id,'name'=>$item->product_name,'variant'=>$item->name,'sku'=>$item->sku,
                'image'=>$item->image,'price'=>$item->price,'quantity'=>$item->quantity,
            ]);
            return DB::table('jaju_orders')->find($id);
        }, 3);
    }

    public function changeStatus(int $id, string $status, array $data = []): void
    {
        DB::transaction(function () use ($id,$status,$data) {
            $order = DB::table('jaju_orders')->where('id',$id)->lockForUpdate()->first(); abort_unless($order,404);
            $transitions = ['pending'=>['confirmed','cancelled'],'confirmed'=>['packing','cancelled'],'packing'=>['shipped','cancelled'],'shipped'=>['delivered'],'delivered'=>[],'cancelled'=>[],'returned'=>[]];
            if ($status !== $order->status && !in_array($status,$transitions[$order->status]??[],true)) $this->fail('Không thể chuyển trạng thái đơn hàng theo trình tự này.');
            if ($status === 'shipped' && empty($data['tracking']) && !$order->tracking) $this->fail('Cần mã vận đơn trước khi giao hàng.');
            if ($status !== $order->status && $status === 'cancelled') {
                if ($order->paid_amount > $order->refunded_amount) $this->fail('Hãy ghi nhận hoàn đủ tiền trước khi hủy đơn đã thanh toán.');
                foreach (DB::table('jaju_order_items')->where('order_id',$id)->get() as $item) {
                    if ($item->variant_id) {
                        DB::table('jaju_variants')->where('id',$item->variant_id)->increment('stock',$item->quantity);
                        DB::table('jaju_inventory')->insert(['variant_id'=>$item->variant_id,'sku'=>$item->sku,'change'=>$item->quantity,'reason'=>'Hủy đơn '.$order->number,'user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
                    }
                }
            }
            DB::table('jaju_orders')->where('id',$id)->update(array_merge(['status'=>$status,'updated_at'=>now()],array_intersect_key($data,array_flip(['carrier','tracking','internal_note']))));
            Shop::audit('order_status',$order->number,$order->status.' → '.$status);
        });
    }

    public function payment(int $id, string $type, int $amount, ?string $reference): void
    {
        DB::transaction(function () use ($id,$type,$amount,$reference) {
            $order = DB::table('jaju_orders')->where('id',$id)->lockForUpdate()->first(); abort_unless($order,404);
            if ($amount <= 0 || ($type === 'payment' && ($order->status === 'cancelled' || $order->status === 'returned' || $order->paid_amount+$amount > $order->total)) || ($type === 'refund' && $amount > $order->paid_amount-$order->refunded_amount)) $this->fail('Số tiền không hợp lệ hoặc vượt số tiền có thể thu/hoàn.');
            $paid = $order->paid_amount+($type === 'payment' ? $amount : 0); $refunded = $order->refunded_amount+($type === 'refund' ? $amount : 0);
            $status = $refunded > 0 ? ($refunded === $paid ? 'refunded' : 'partial_refund') : ($paid >= $order->total ? 'paid' : 'unpaid');
            DB::table('jaju_orders')->where('id',$id)->update(['paid_amount'=>$paid,'refunded_amount'=>$refunded,'payment_status'=>$status,'updated_at'=>now()]);
            DB::table('jaju_transactions')->insert(['order_id'=>$id,'type'=>$type,'amount'=>$amount,'reference'=>$reference,'user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
            Shop::audit($type,$order->number,(string)$amount.' cents USD');
        });
    }

    public function processReturn(int $id, string $status, ?string $note): void
    {
        DB::transaction(function () use ($id,$status,$note) {
            $return = DB::table('jaju_returns')->where('id',$id)->lockForUpdate()->first(); abort_unless($return,404);
            $order = DB::table('jaju_orders')->where('id',$return->order_id)->lockForUpdate()->first();
            $next = ['requested'=>['approved','rejected'],'approved'=>['received'],'rejected'=>[],'received'=>[]];
            if ($status !== $return->status && !in_array($status,$next[$return->status]??[],true)) $this->fail('Trạng thái đổi trả không hợp lệ.');
            if ($status === 'received' && !$return->restocked) {
                foreach (DB::table('jaju_order_items')->where('order_id',$return->order_id)->get() as $item) if ($item->variant_id) {
                    DB::table('jaju_variants')->where('id',$item->variant_id)->increment('stock',$item->quantity);
                    DB::table('jaju_inventory')->insert(['variant_id'=>$item->variant_id,'sku'=>$item->sku,'change'=>$item->quantity,'reason'=>'Nhận trả đơn '.$order->number,'user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);
                }
                DB::table('jaju_orders')->where('id',$order->id)->update(['status'=>'returned','updated_at'=>now()]);
            }
            DB::table('jaju_returns')->where('id',$id)->update(['status'=>$status,'admin_note'=>$note,'restocked'=>$return->restocked||$status==='received','updated_at'=>now()]);
            Shop::audit('return',$order->number,$status);
        });
    }
}
