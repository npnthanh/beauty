<?php
namespace App\Http\Controllers;
use App\Services\CheckoutService;
use App\Support\{AdminResources,Shop};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule,ValidationException};

class AdminController extends Controller {
    private function resourceQuery(string $resource,array $config) {
        $q=DB::table($config['table']);if($resource==='customers')$q->where('role','customer');if($resource==='staff')$q->where('role','!=','customer');return $q;
    }
    public function dashboard() {
        return view('admin.dashboard',[
            'orderCount'=>DB::table('jaju_orders')->count(),'pendingCount'=>DB::table('jaju_orders')->whereIn('status',['pending','confirmed','packing'])->count(),
            'revenue'=>DB::table('jaju_orders')->selectRaw('COALESCE(SUM(paid_amount-refunded_amount),0) as total')->value('total'),'customerCount'=>DB::table('users')->where('role','customer')->count(),
            'orders'=>Shop::allowed('orders')?DB::table('jaju_orders')->latest()->limit(7)->get():collect(),'lowStock'=>DB::table('jaju_variants')->whereColumn('stock','<=','low_stock')->orderBy('stock')->limit(5)->get(),
            'daily'=>DB::table('jaju_orders')->selectRaw('DATE(created_at) as day, COUNT(*) as count')->where('created_at','>=',now()->subDays(6)->startOfDay())->groupByRaw('DATE(created_at)')->orderBy('day')->get(),'contactsCount'=>DB::table('jaju_contacts')->where('status','new')->count(),
        ]);
    }
    public function index(Request $r,string $resource) {
        $config=AdminResources::get($resource);$q=$this->resourceQuery($resource,$config);
        if($search=mb_substr(trim((string)$r->query('q','')),0,150))$q->where(function($b)use($config,$search){foreach(array_keys($config['columns']) as $field)$b->orWhere($field,'like','%'.$search.'%');});
        return view('admin.resource',['resource'=>$resource,'config'=>$config,'records'=>$q->orderByDesc('id')->paginate(15)->withQueryString()]);
    }
    public function form(string $resource,?int $id=null) {
        $config=AdminResources::get($resource);abort_if(!$id&&($config['noCreate']??false),403);$record=$id?$this->resourceQuery($resource,$config)->where('id',$id)->first():null;if($id)abort_unless($record,404);
        return view('admin.edit',compact('resource','config','record')+['options'=>['category'=>DB::table('jaju_categories')->pluck('name','id'),'brand'=>DB::table('jaju_brands')->pluck('name','id'),'product'=>DB::table('jaju_products')->pluck('name','id')]]);
    }
    public function save(Request $r,string $resource,?int $id=null) {
        if(in_array($resource,['staff','customers']))$r->merge(['email'=>strtolower(trim((string)$r->input('email')))]);
        if($resource==='coupons')$r->merge(['code'=>strtoupper(trim((string)$r->input('code')))]);
        $config=AdminResources::get($resource);abort_if(!$id&&($config['noCreate']??false),403);$existing=$id?$this->resourceQuery($resource,$config)->where('id',$id)->first():null;if($id)abort_unless($existing,404);$rules=[];
        foreach($config['fields'] as $field=>$spec){
            $rules[$field]=explode('|',$spec[2]);if($spec[1]==='checkbox')$r->merge([$field=>$r->boolean($field)]);
            if(in_array($field,['slug','sku','email','code'])||($field==='name'&&$resource==='brands'))$rules[$field][]=Rule::unique($config['table'],$field)->ignore($id);
            if($spec[1]==='image'){
                $rules['upload_'.$field]='nullable|file|mimes:jpg,jpeg,png,webp|max:5120';
                if($r->hasFile('upload_'.$field)){
                    $rules[$field]=['nullable','string','max:500'];
                } else {
                    $rules[$field]=['nullable','string','max:500'];
                    if(str_contains($spec[2],'required') && empty($r->input($field))){
                        $rules['upload_'.$field]='required|file|mimes:jpg,jpeg,png,webp|max:5120';
                    }
                }
            }
        }
        if($resource==='variants'&&$id){$r->merge(['stock'=>$existing->stock]);if($r->user()->role==='warehouse')$r->merge(['price'=>$existing->price/100,'compare_price'=>$existing->compare_price?$existing->compare_price/100:null,'sku'=>$existing->sku,'product_id'=>$existing->product_id,'name'=>$existing->name,'image'=>$existing->image]);}
        if($resource==='staff'&&!$id)$rules['password']=['required','string','min:10','max:120'];
        $data=$r->validate($rules);
        foreach($config['fields'] as $field=>$spec){
            if($spec[1]==='money'&&isset($data[$field]))$data[$field]=(int)round($data[$field]*100);
            if($spec[1]==='image'){
                if($r->hasFile('upload_'.$field)){$file=$r->file('upload_'.$field);$name=Str::uuid().'.'.$file->extension();$file->move(public_path('uploads'),$name);$data[$field]='/uploads/'.$name;}
                if(!empty($data[$field])&&!Shop::safeUrl($data[$field]))throw ValidationException::withMessages([$field=>'Đường dẫn ảnh phải bắt đầu bằng / hoặc https://.']);unset($data['upload_'.$field]);
            }
        }
        foreach(['link','url'] as $field)if(isset($data[$field])&&!Shop::safeUrl($data[$field]))throw ValidationException::withMessages([$field=>'Liên kết không hợp lệ.']);
        if(!empty($data['gallery']))foreach(preg_split('/\R/',trim($data['gallery'])) as $url)if(!Shop::safeUrl(trim($url)))throw ValidationException::withMessages(['gallery'=>'Một đường dẫn ảnh không hợp lệ.']);
        if($resource==='categories'&&!empty($data['parent_id']))if((int)$data['parent_id']===$id||DB::table('jaju_categories')->where('id',$data['parent_id'])->whereNotNull('parent_id')->exists()||($id&&DB::table('jaju_categories')->where('parent_id',$id)->exists()))throw ValidationException::withMessages(['parent_id'=>'Chỉ hỗ trợ hai cấp danh mục, không được tạo vòng lặp.']);
        if($resource==='coupons'){$data['code']=strtoupper($data['code']);if($data['type']==='percent'&&$data['value']>100)throw ValidationException::withMessages(['value'=>'Phần trăm tối đa là 100.']);if($id&&$data['limit']<$existing->used)throw ValidationException::withMessages(['limit'=>'Giới hạn nhỏ hơn số lượt đã sử dụng.']);}
        if($resource==='staff'){if($id===auth()->id()&&($data['role']!=='admin'||!$data['active']))throw ValidationException::withMessages(['role'=>'Không thể tự khóa hoặc hạ quyền tài khoản đang sử dụng.']);if(!empty($data['password']))$data['password']=Hash::make($data['password']);else unset($data['password']);}
        if(in_array($resource,['staff','customers']))$data['email']=strtolower($data['email']);$data['updated_at']=now();
        DB::transaction(function()use($id,$config,$data,$resource){if($id)DB::table($config['table'])->where('id',$id)->update($data);else{$newId=DB::table($config['table'])->insertGetId($data+['created_at'=>now()]);if($resource==='variants'&&$data['stock']>0)DB::table('jaju_inventory')->insert(['variant_id'=>$newId,'sku'=>$data['sku'],'change'=>$data['stock'],'reason'=>'Tồn kho ban đầu','user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);}Shop::audit($id?'update':'create',$resource.':'.($id??'new'));});
        return redirect('/admin/'.$resource)->with('success','Đã lưu thay đổi.');
    }
    public function destroy(string $resource,int $id) {
        $config=AdminResources::get($resource);abort_if($config['noDelete']??false,403);$record=$this->resourceQuery($resource,$config)->where('id',$id)->first();abort_unless($record,404);
        if($resource==='products'&&DB::table('jaju_order_items')->whereIn('variant_id',DB::table('jaju_variants')->where('product_id',$id)->pluck('id'))->exists())throw ValidationException::withMessages(['delete'=>'Sản phẩm đã có đơn hàng. Hãy chuyển sang Ngừng bán.']);
        if($resource==='variants'&&DB::table('jaju_order_items')->where('variant_id',$id)->exists())throw ValidationException::withMessages(['delete'=>'Biến thể đã có đơn hàng. Không thể xóa.']);
        try{DB::transaction(function()use($config,$id,$resource){DB::table($config['table'])->where('id',$id)->delete();Shop::audit('delete',$resource.':'.$id);});}catch(\Illuminate\Database\QueryException $e){throw ValidationException::withMessages(['delete'=>'Dữ liệu đang được sử dụng. Hãy gỡ liên kết hoặc chuyển trạng thái.']);}
        return back()->with('success','Đã xóa dữ liệu.');
    }
    public function orders(Request $r){$q=DB::table('jaju_orders');if($r->filled('q'))$q->where(fn($b)=>$b->where('number','like','%'.mb_substr($r->query('q'),0,100).'%')->orWhere('name','like','%'.mb_substr($r->query('q'),0,100).'%'));if($r->filled('status'))$q->where('status',$r->query('status'));return view('admin.orders',['orders'=>$q->latest()->paginate(15)->withQueryString()]);}
    public function order(int $id){$order=DB::table('jaju_orders')->find($id);abort_unless($order,404);return view('admin.order',['order'=>$order,'items'=>DB::table('jaju_order_items')->where('order_id',$id)->get(),'transactions'=>DB::table('jaju_transactions')->where('order_id',$id)->latest()->get(),'return'=>DB::table('jaju_returns')->where('order_id',$id)->first()]);}
    public function updateOrder(Request $r,int $id,CheckoutService $service){$data=$r->validate(['status'=>['required',Rule::in(['pending','confirmed','packing','shipped','delivered','cancelled'])],'carrier'=>'nullable|string|max:100','tracking'=>'nullable|string|max:150','internal_note'=>'nullable|string|max:5000']);if($r->user()->role==='warehouse')abort_unless(in_array($data['status'],['packing','shipped','delivered']),403);$service->changeStatus($id,$data['status'],$data);return back()->with('success','Đã cập nhật đơn hàng.');}
    public function payment(Request $r,int $id,CheckoutService $service){abort_unless(in_array($r->user()->role,['admin','manager']),403);$data=$r->validate(['type'=>'required|in:payment,refund','amount'=>'required|numeric|min:0.01|max:1000000','reference'=>'required|string|max:190']);$service->payment($id,$data['type'],(int)round($data['amount']*100),$data['reference']);return back()->with('success','Đã ghi nhận giao dịch đối soát.');}
    public function returns(){return view('admin.returns',['returns'=>DB::table('jaju_returns as r')->join('jaju_orders as o','r.order_id','=','o.id')->select('r.*','o.number','o.name','o.total')->latest('r.created_at')->paginate(15)]);}
    public function updateReturn(Request $r,int $id,CheckoutService $service){$data=$r->validate(['status'=>'required|in:requested,approved,rejected,received','admin_note'=>'nullable|string|max:2000']);$service->processReturn($id,$data['status'],$data['admin_note']??null);return back()->with('success','Đã cập nhật yêu cầu. Hoàn tiền được ghi nhận riêng tại đơn hàng.');}
    public function inventory(){return view('admin.inventory',['variants'=>DB::table('jaju_variants as v')->join('jaju_products as p','p.id','=','v.product_id')->select('v.*','p.name as product_name')->orderBy('v.stock')->get(),'logs'=>DB::table('jaju_inventory')->latest()->paginate(20)]);}
    public function adjust(Request $r){$data=$r->validate(['variant_id'=>'required|exists:jaju_variants,id','change'=>'required|integer|not_in:0|min:-100000|max:100000','reason'=>'required|string|min:5|max:190']);DB::transaction(function()use($data){$v=DB::table('jaju_variants')->where('id',$data['variant_id'])->lockForUpdate()->first();if($v->stock+$data['change']<0)throw ValidationException::withMessages(['change'=>'Tồn kho không thể âm.']);DB::table('jaju_variants')->where('id',$v->id)->update(['stock'=>$v->stock+$data['change'],'updated_at'=>now()]);DB::table('jaju_inventory')->insert($data+['sku'=>$v->sku,'user_id'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);Shop::audit('inventory',$v->sku,(string)$data['change']);});return back()->with('success','Đã điều chỉnh tồn kho và lưu lịch sử.');}
    public function settings(){return view('admin.settings');}
    public function saveSettings(Request $r){
        $rules=[
            'store_name'=>'required|string|max:100',
            'tagline'=>'required|string|max:200',
            'phone'=>'required|string|max:40',
            'phone_vn'=>'nullable|string|max:40',
            'email'=>'required|email|max:190',
            'facebook'=>'required|url:https|max:500',
            'zelle'=>'nullable|string|max:200',
            'venmo'=>'nullable|string|max:100',
            'bank'=>'nullable|string|max:1000',
            'address'=>'nullable|string|max:500',
            'logo'=>'nullable|string|max:500',
            'upload_logo'=>'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:5120',
            'usd_vnd'=>'required|numeric|min:1000|max:100000',
            'shipping_US'=>'required|integer|min:0|max:100000',
            'shipping_VN'=>'required|integer|min:0|max:100000',
            'free_shipping_US'=>'required|integer|min:0|max:1000000',
            'free_shipping_VN'=>'required|integer|min:0|max:1000000'
        ];
        $data=$r->validate($rules);
        if($r->hasFile('upload_logo')){
            $file=$r->file('upload_logo');
            $name=Str::uuid().'.'.$file->extension();
            $file->move(public_path('uploads'),$name);
            $data['logo']='/uploads/'.$name;
        }
        unset($data['upload_logo']);
        if(empty($data['logo'])){
            $data['logo']=DB::table('jaju_settings')->where('key','logo')->value('value') ?: '/assets/jaju/brand-floral.png';
        }
        if(!Shop::safeUrl($data['logo']))throw ValidationException::withMessages(['logo'=>'Đường dẫn logo không hợp lệ.']);
        DB::transaction(function()use($data){foreach($data as $key=>$value)DB::table('jaju_settings')->updateOrInsert(['key'=>$key],['value'=>$value]);Shop::audit('settings','website');});
        return back()->with('success','Đã cập nhật cấu hình.');
    }
    public function reports(Request $r){
        $data=$r->validate(['from'=>'nullable|date','to'=>'nullable|date|after_or_equal:from','country'=>'nullable|in:US,VN']);$from=$data['from']??now()->subDays(30)->toDateString();$to=$data['to']??now()->toDateString();$q=DB::table('jaju_orders')->whereDate('created_at','>=',$from)->whereDate('created_at','<=',$to);if(!empty($data['country']))$q->where('country',$data['country']);
        if($r->query('export')==='csv'){Shop::audit('export','reports',$from.' → '.$to);return response()->streamDownload(function()use($q){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Mã đơn','Ngày','Thị trường','Trạng thái','Tổng USD','Đã thu USD','Đã hoàn USD']);foreach($q->orderBy('id')->cursor() as $o)fputcsv($f,[$o->number,$o->created_at,$o->country,$o->status,$o->total/100,$o->paid_amount/100,$o->refunded_amount/100]);fclose($f);},'jaju-report.csv',['Content-Type'=>'text/csv; charset=UTF-8']);}
        $summary=(clone $q)->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as gross, COALESCE(SUM(paid_amount),0) as paid, COALESCE(SUM(refunded_amount),0) as refunded')->first();
        return view('admin.reports',compact('summary','from','to')+['statuses'=>(clone $q)->selectRaw('status, COUNT(*) as count')->groupBy('status')->get(),'best'=>DB::table('jaju_order_items as i')->joinSub((clone $q)->whereNotIn('status',['cancelled','returned']),'o',fn($j)=>$j->on('o.id','=','i.order_id'))->selectRaw('i.name, SUM(i.quantity) as quantity, SUM(i.quantity*i.price) as amount')->groupBy('i.name')->orderByDesc('quantity')->limit(10)->get(),'stock'=>DB::table('jaju_variants')->sum('stock'),'lowStock'=>DB::table('jaju_variants')->whereColumn('stock','<=','low_stock')->count()]);
    }
    public function audits(){return view('admin.audits',['logs'=>DB::table('jaju_audits as a')->leftJoin('users as u','u.id','=','a.user_id')->select('a.*','u.name as user_name')->latest('a.created_at')->paginate(25)]);}
}
