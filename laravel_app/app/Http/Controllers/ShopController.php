<?php
namespace App\Http\Controllers;

use App\Support\Shop;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopController extends Controller
{
    public function home() {
        return view('jaju.home',[
            'products'=>Shop::productQuery()->where('p.featured',true)->orderBy('p.sort')->limit(8)->get(),
            'categories'=>DB::table('jaju_categories')->where('active',true)->whereNull('parent_id')->orderBy('sort')->get(),
            'banners'=>DB::table('jaju_banners')->where('active',true)->orderBy('sort')->get(),
            'posts'=>DB::table('jaju_posts')->where('published',true)->where('type','article')->latest()->limit(3)->get(),
        ]);
    }
    public function shop(Request $r, ?string $slug = null) {
        $r->validate(['q'=>'nullable|string|max:150','min'=>'nullable|numeric|min:0|max:100000000','max'=>'nullable|numeric|min:0|max:100000000','brand'=>'nullable|integer','sort'=>['nullable',Rule::in(['new','price_asc','price_desc','name'])]]);
        $category = $slug ? DB::table('jaju_categories')->where('slug',$slug)->where('active',true)->first() : null; if ($slug) abort_unless($category,404);
        $query = Shop::productQuery();
        if ($q = trim($r->query('q',''))) $query->where(function($b) use($q){$b->where('p.name','like','%'.$q.'%')->orWhere('p.excerpt','like','%'.$q.'%')->orWhere('b.name','like','%'.$q.'%');});
        if ($category) $query->whereIn('p.category_id',DB::table('jaju_categories')->where('id',$category->id)->orWhere('parent_id',$category->id)->pluck('id'));
        if ($brand=$r->query('brand')) $query->where('p.brand_id',$brand);
        $factor = Shop::currency() === 'VND' ? 100/Shop::rate() : 100;
        if($r->filled('min')||$r->filled('max')) $query->whereExists(function($v)use($r,$factor){$v->selectRaw('1')->from('jaju_variants')->whereColumn('product_id','p.id');foreach(['min'=>'>=','max'=>'<='] as $key=>$op)if($r->filled($key))$v->where('price',$op,(int)round($r->query($key)*$factor));});
        if ($r->boolean('in_stock')) $query->whereExists(fn($v)=>$v->selectRaw('1')->from('jaju_variants')->whereColumn('product_id','p.id')->where('stock','>',0));
        if ($r->boolean('sale')) $query->whereExists(fn($v)=>$v->selectRaw('1')->from('jaju_variants')->whereColumn('product_id','p.id')->whereColumn('compare_price','>','price'));
        match($r->query('sort')) { 'price_asc'=>$query->orderBy('price'), 'price_desc'=>$query->orderByDesc('price'), 'name'=>$query->orderBy('p.name'), default=>$query->orderByDesc('p.created_at')->orderBy('p.sort') };
        if ($r->wantsJson() || $r->ajax()) {
            $items = (clone $query)->limit(6)->get()->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'image' => $p->image,
                'brand' => $p->brand_name ?? $p->category_name,
                'price' => Shop::money($p->price),
                'compare_price' => $p->compare_price > $p->price ? Shop::money($p->compare_price) : null,
                'stock' => (int) $p->stock,
            ]);
            return response()->json(['products' => $items]);
        }
        return view('jaju.shop',['products'=>$query->paginate(12)->withQueryString(),'category'=>$category,'categories'=>DB::table('jaju_categories')->where('active',true)->orderBy('sort')->get(),'brands'=>DB::table('jaju_brands')->orderBy('name')->get()]);
    }
    public function product(string $slug) {
        $product=Shop::productQuery()->where('p.slug',$slug)->first(); abort_unless($product,404);
        return view('jaju.product',['product'=>$product,'variants'=>DB::table('jaju_variants')->where('product_id',$product->id)->get(),'related'=>Shop::productQuery()->where('p.category_id',$product->category_id)->where('p.id','!=',$product->id)->limit(4)->get()]);
    }
    public function market(Request $r) { $data=$r->validate(['market'=>['required',Rule::in(['US','VN'])]]); session(['market'=>$data['market']]); return back(); }
    public function cart(CheckoutService $service) {
        $cartData = $service->cart();
        if (request()->wantsJson() || request()->ajax()) {
            $threshold = (int) Shop::setting('free_shipping_'.Shop::country(), Shop::country() === 'US' ? 10000 : 4000);
            return response()->json([
                'count' => array_sum(session('cart', [])),
                'items' => collect($cartData['items'])->map(fn($item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product_name,
                    'variant_name' => $item->name,
                    'slug' => $item->slug,
                    'image' => $item->image,
                    'price' => Shop::money($item->price),
                    'quantity' => $item->quantity,
                    'stock' => $item->stock,
                ]),
                'subtotal' => Shop::money($cartData['subtotal']),
                'raw_subtotal' => $cartData['subtotal'],
                'threshold' => $threshold,
                'threshold_money' => Shop::money($threshold),
                'total' => Shop::money($cartData['total']),
                'shipping' => Shop::money($cartData['shipping']),
                'discount' => Shop::money($cartData['discount']),
            ]);
        }
        return view('jaju.cart', $cartData);
    }
    public function addCart(Request $r, CheckoutService $service) {
        $data=$r->validate(['variant_id'=>'required|integer','quantity'=>'required|integer|min:1|max:50']);
        $v=DB::table('jaju_variants as v')->join('jaju_products as p','p.id','=','v.product_id')->join('jaju_categories as c','p.category_id','=','c.id')->where('v.id',$data['variant_id'])->where('p.status','active')->where('c.active',true)->select('v.*')->first(); abort_unless($v,404);
        $cart=session('cart',[]); $qty=($cart[$v->id]??0)+$data['quantity'];
        if ($qty>$v->stock || $qty>50) {
            if ($r->wantsJson() || $r->ajax()) {
                return response()->json(['error' => 'Số lượng vượt tồn kho hoặc tối đa 50 sản phẩm.'], 422);
            }
            throw ValidationException::withMessages(['quantity'=>'Số lượng vượt tồn kho hoặc tối đa 50 sản phẩm.']);
        }
        $cart[$v->id]=$qty; session(['cart'=>$cart]); session()->forget('checkout_token');
        if ($r->wantsJson() || $r->ajax()) {
            $cartData = $service->cart();
            $threshold = (int) Shop::setting('free_shipping_'.Shop::country(), Shop::country() === 'US' ? 10000 : 4000);
            return response()->json([
                'success' => true,
                'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                'count' => array_sum($cart),
                'cart' => [
                    'count' => array_sum($cart),
                    'items' => collect($cartData['items'])->map(fn($item) => [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'name' => $item->product_name,
                        'variant_name' => $item->name,
                        'slug' => $item->slug,
                        'image' => $item->image,
                        'price' => Shop::money($item->price),
                        'quantity' => $item->quantity,
                        'stock' => $item->stock,
                    ]),
                    'subtotal' => Shop::money($cartData['subtotal']),
                    'raw_subtotal' => $cartData['subtotal'],
                    'threshold' => $threshold,
                    'threshold_money' => Shop::money($threshold),
                    'total' => Shop::money($cartData['total']),
                    'shipping' => Shop::money($cartData['shipping']),
                    'discount' => Shop::money($cartData['discount']),
                ]
            ]);
        }
        return back()->with('success','Đã thêm sản phẩm vào giỏ hàng.');
    }
    public function updateCart(Request $r, CheckoutService $service) {
        $data=$r->validate(['quantities'=>'required|array','quantities.*'=>'required|integer|min:0|max:50']); $cart=session('cart',[]);
        foreach ($data['quantities'] as $id=>$qty) if (array_key_exists($id,$cart)) { if ((int)$qty===0) unset($cart[$id]); else $cart[$id]=(int)$qty; }
        session(['cart'=>$cart]);
        if ($r->wantsJson() || $r->ajax()) {
            $cartData = $service->cart();
            $threshold = (int) Shop::setting('free_shipping_'.Shop::country(), Shop::country() === 'US' ? 10000 : 4000);
            return response()->json([
                'success' => true,
                'count' => array_sum($cart),
                'items' => collect($cartData['items'])->map(fn($item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'name' => $item->product_name,
                    'variant_name' => $item->name,
                    'slug' => $item->slug,
                    'image' => $item->image,
                    'price' => Shop::money($item->price),
                    'quantity' => $item->quantity,
                    'stock' => $item->stock,
                ]),
                'subtotal' => Shop::money($cartData['subtotal']),
                'raw_subtotal' => $cartData['subtotal'],
                'threshold' => $threshold,
                'threshold_money' => Shop::money($threshold),
                'total' => Shop::money($cartData['total']),
                'shipping' => Shop::money($cartData['shipping']),
                'discount' => Shop::money($cartData['discount']),
            ]);
        }
        return back()->with('success','Đã cập nhật giỏ hàng.');
    }
    public function coupon(Request $r, CheckoutService $service) {
        if ($r->boolean('remove')) { session()->forget('coupon'); return back(); }
        $r->validate(['code'=>'required|string|max:40']); $code=Str::upper(trim($r->input('code')));
        if (!$service->validCoupon(DB::table('jaju_coupons')->where('code',$code)->first(),$service->cart()['subtotal'])) throw ValidationException::withMessages(['code'=>'Mã không hợp lệ, hết lượt hoặc chưa đủ giá trị đơn tối thiểu.']);
        session(['coupon'=>$code]); return back()->with('success','Đã áp dụng mã '.$code.'.');
    }
    public function checkout(CheckoutService $service) {
        $cart=$service->cart(); if (!$cart['items']) return redirect('/cart');
        if (!session('checkout_token')) session(['checkout_token'=>Str::random(48)]);
        return view('jaju.checkout',$cart+['addresses'=>auth()->check()?DB::table('jaju_addresses')->where('user_id',auth()->id())->where('country',Shop::country())->get():collect()]);
    }
    public function place(Request $r, CheckoutService $service) {
        $data=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:190','phone'=>'required|string|max:30','line1'=>'required|string|max:250','city'=>'required|string|max:100','region'=>'nullable|string|max:100','postal'=>'nullable|string|max:20',
            'payment_method'=>['required',Rule::in(Shop::country()==='US'?['zelle','venmo']:['bank','cod'])],'note'=>'nullable|string|max:1500','terms'=>'accepted','checkout_token'=>'required|string|size:48']);
        abort_unless(session('checkout_token') && hash_equals(session('checkout_token'),$data['checkout_token']),419);
        $order=$service->place($data,$data['checkout_token']);
        session()->forget(['cart','coupon']);
        // Preserve the last token until the next cart addition: a retried POST returns the same order.
        session(['last_order'=>$order->id]);
        return redirect(URL::temporarySignedRoute('order.show',now()->addDays(30),['number'=>$order->number]))->with('success','Đã tiếp nhận đơn hàng. Cửa hàng sẽ xác nhận và hướng dẫn thanh toán.');
    }
    private function accessibleOrder(Request $r,string $number): object {
        $order=DB::table('jaju_orders')->where('number',$number)->first(); abort_unless($order,404);
        abort_unless(($r->user() && $r->user()->active && $order->user_id===$r->user()->id) || $r->hasValidSignature(),403,'Liên kết không hợp lệ hoặc đã hết hạn.'); return $order;
    }
    public function order(Request $r,string $number) {
        $order=$this->accessibleOrder($r,$number);
        return view('jaju.order',['order'=>$order,'items'=>DB::table('jaju_order_items')->where('order_id',$order->id)->get(),'return'=>DB::table('jaju_returns')->where('order_id',$order->id)->first(),'transactions'=>DB::table('jaju_transactions')->where('order_id',$order->id)->get()]);
    }
    public function returnRequest(Request $r,string $number) {
        $order=$this->accessibleOrder($r,$number); $data=$r->validate(['reason'=>'required|string|min:10|max:2000']);
        if ($order->status!=='delivered' || DB::table('jaju_returns')->where('order_id',$order->id)->exists()) throw ValidationException::withMessages(['reason'=>'Đơn chưa giao thành công hoặc đã có yêu cầu đổi trả.']);
        DB::table('jaju_returns')->insert(['order_id'=>$order->id,'reason'=>$data['reason'],'status'=>'requested','created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Đã gửi yêu cầu đổi trả. Cửa hàng sẽ liên hệ với bạn.');
    }
    public function posts() { return view('jaju.posts',['posts'=>DB::table('jaju_posts')->where('published',true)->where('type','article')->latest()->paginate(9)]); }
    public function post(string $slug) { $post=DB::table('jaju_posts')->where('slug',$slug)->where('published',true)->first(); abort_unless($post,404); return view('jaju.post',compact('post')); }
    public function contact() { return view('jaju.contact'); }
    public function sendContact(Request $r) {
        $data=$r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:190','phone'=>'nullable|string|max:30','subject'=>'required|string|max:150','message'=>'required|string|min:10|max:5000','website'=>'nullable|max:0']); unset($data['website']);
        DB::table('jaju_contacts')->insert($data+['status'=>'new','created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Đã nhận yêu cầu tư vấn. JaJu sẽ liên hệ với bạn qua thông tin đã cung cấp.');
    }
}
