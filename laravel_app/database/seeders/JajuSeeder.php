<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB,Hash};
use Illuminate\Support\Str;

class JajuSeeder extends Seeder {
    public function run(): void {
        if(app()->environment('production')&&!env('JAJU_ALLOW_DEMO_SEED',false))throw new \RuntimeException('Demo seed bị chặn trên production. Dùng database local hoặc cho phép JAJU_ALLOW_DEMO_SEED có chủ đích.');
        if(DB::table('jaju_products')->exists()) { $this->command?->warn('JaJu đã có dữ liệu, bỏ qua seed để giữ nguyên thay đổi.');return; }
        DB::transaction(function(){
            $now=now();$stamp=['created_at'=>$now,'updated_at'=>$now];
            $settings=[
                'store_name'=>'JaJu Boutique','tagline'=>'Đẹp mỗi ngày. Khỏe từ bên trong.','phone'=>'832-863-2592','phone_vn'=>'','email'=>'hello@jaju.example',
                'facebook'=>'https://www.facebook.com/huongthuyxom8binhnghia','logo'=>'/assets/jaju/brand-floral.png','address'=>'Phục vụ khách hàng tại Mỹ & Việt Nam',
                'zelle'=>'JaJu Boutique · 832-419-9799','venmo'=>'Van-Than-1','bank'=>'Vui lòng liên hệ cửa hàng để nhận thông tin chuyển khoản đã xác nhận.',
                'usd_vnd'=>'25000','shipping_US'=>'695','shipping_VN'=>'200','free_shipping_US'=>'10000','free_shipping_VN'=>'4000','demo'=>'1',
            ];
            foreach($settings as $key=>$value)DB::table('jaju_settings')->updateOrInsert(['key'=>$key],['value'=>$value]);
            $admin=DB::table('users')->insertGetId(['name'=>'Quản trị JaJu','email'=>'admin@jaju.test','password'=>Hash::make('JaJu@Demo2026!'),'role'=>'admin','active'=>true]+$stamp);
            foreach(['manager'=>'Quản lý cửa hàng','editor'=>'Biên tập nội dung','warehouse'=>'Nhân viên kho'] as $role=>$name) DB::table('users')->insert(['name'=>$name,'email'=>$role.'@jaju.test','password'=>Hash::make('JaJu@Demo2026!'),'role'=>$role,'active'=>true]+$stamp);
            $customer=DB::table('users')->insertGetId(['name'=>'Nguyễn Minh Anh','email'=>'customer@jaju.test','phone'=>'0900000001','password'=>Hash::make('JaJu@Demo2026!'),'role'=>'customer','active'=>true]+$stamp);
            foreach(['Trần Ngọc Mai','Lê Thanh Hà','Phạm Khánh Linh','Đỗ Thu Trang','Vũ Minh Tâm'] as $i=>$name) DB::table('users')->insert(['name'=>$name,'email'=>'khach'.($i+1).'@example.test','phone'=>'090000001'.$i,'password'=>Hash::make(Str::random(30)),'role'=>'customer','active'=>true]+$stamp);
            DB::table('jaju_addresses')->insert(['user_id'=>$customer,'name'=>'Nguyễn Minh Anh','phone'=>'0900000001','line1'=>'12 Đường Mẫu','city'=>'TP. Hồ Chí Minh','region'=>'Phường Mẫu','postal'=>'700000','country'=>'VN']+$stamp);
            DB::table('jaju_addresses')->insert(['user_id'=>$customer,'name'=>'Minh Anh Nguyen','phone'=>'202-555-0147','line1'=>'123 Example Street','city'=>'Houston','region'=>'TX','postal'=>'77001','country'=>'US']+$stamp);
            $cats=[];
            foreach([
                ['Thời trang','thoi-trang','Phong cách nhẹ nhàng, tự tin theo cách riêng.','/assets/jaju/brand-original.png'],
                ['Sắc đẹp','sac-dep','Chăm chút làn da, nâng niu vẻ đẹp tự nhiên.','/assets/nh_ch_p_Man_hinh_skincare_580x.png'],
                ['Sức khỏe','suc-khoe','Những lựa chọn cho thói quen sống cân bằng.','/assets/nh_ch_p_Man_hinh_health_diet_580x.png'],
            ] as $i=>$c)$cats[$c[1]]=DB::table('jaju_categories')->insertGetId(['name'=>$c[0],'slug'=>$c[1],'description'=>$c[2],'image'=>$c[3],'sort'=>$i,'active'=>true]+$stamp);
            foreach([['Chăm sóc da','cham-soc-da','sac-dep'],['Trang điểm','trang-diem','sac-dep'],['Chăm sóc cơ thể','cham-soc-co-the','sac-dep'],['Dinh dưỡng','dinh-duong','suc-khoe'],['Phụ kiện & định hình','phu-kien','thoi-trang']] as $i=>$c)$cats[$c[1]]=DB::table('jaju_categories')->insertGetId(['name'=>$c[0],'slug'=>$c[1],'parent_id'=>$cats[$c[2]],'sort'=>$i+3,'active'=>true]+$stamp);
            $brands=[];foreach(['THE WHOO'=>'Hàn Quốc','OHUI'=>'Hàn Quốc','SU:M37'=>'Hàn Quốc','JaJu Selection'=>'Bộ sưu tập minh họa','Khác'=>'Theo nhãn sản phẩm'] as $name=>$origin)$brands[$name]=DB::table('jaju_brands')->insertGetId(['name'=>$name,'origin'=>$origin,'description'=>'Thông tin thương hiệu dùng trong bộ dữ liệu minh họa.']+$stamp);
            $assets=json_decode(file_get_contents(database_path('seed-data/jaju-assets.json')),true);
            if(isset($assets['products']))$assets=$assets['products'];if(isset($assets['items']))$assets=$assets['items'];
            $variantIds=[];
            foreach($assets as $i=>$asset){
                if(!is_array($asset)||!isset($asset['image_path']))continue;
                $original=$asset['original_title']??$asset['title'];$industry=$asset['industry']??'sac-dep';
                $category=str_contains(mb_strtolower($industry),'thời')||str_contains($industry,'fashion')||$industry==='thoi-trang'?'phu-kien':(str_contains(mb_strtolower($industry),'sức')||str_contains($industry,'health')||$industry==='suc-khoe'?'dinh-duong':'cham-soc-da');
                $brand='Khác';foreach(['WHOO'=>'THE WHOO','OHUI'=>'OHUI','SU:M'=>'SU:M37'] as $needle=>$value)if(str_contains(strtoupper($original),$needle))$brand=$value;
                $name=mb_substr($original,0,180);$price=max(500,(int)($asset['price_cents']??2000));
                $pid=DB::table('jaju_products')->insertGetId(['name'=>$name,'slug'=>Str::slug($name).'-'.($i+1),'category_id'=>$cats[$category],'brand_id'=>$brands[$brand],
                    'excerpt'=>'Lựa chọn chăm sóc bản thân trong bộ sưu tập JaJu. Sản phẩm và giá đang dùng để minh họa.',
                    'description'=>"Sản phẩm thuộc bộ sưu tập mẫu của JaJu Boutique.\n\nHình ảnh được kế thừa từ website mẫu; thông tin, giá và tồn kho chỉ phục vụ trải nghiệm thử. Vui lòng liên hệ cửa hàng để xác nhận sản phẩm trước khi mua.\n\nQuy cách chi tiết được hiển thị tại phần lựa chọn sản phẩm.",
                    'ingredients'=>'Xem thành phần hoặc chất liệu trên nhãn gốc. Cửa hàng sẽ bổ sung thông tin đã xác minh trước khi mở bán.',
                    'usage'=>'Đọc hướng dẫn và lưu ý trên bao bì. Với mỹ phẩm, thử trên vùng da nhỏ trước khi dùng. Với sản phẩm dinh dưỡng, hỏi người có chuyên môn khi có tình trạng sức khỏe đặc biệt.',
                    'image'=>$asset['image_path'],'status'=>'active','featured'=>$i<8,'sort'=>$i]+$stamp);
                $stock=$i===5?0:($i%6===0?3:15+$i);
                $vid=DB::table('jaju_variants')->insertGetId(['product_id'=>$pid,'name'=>'Quy cách tiêu chuẩn','sku'=>'JJ-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'price'=>$price,'compare_price'=>$price+500,'stock'=>$stock,'low_stock'=>5]+$stamp);$variantIds[]=$vid;
                if($i%4===0)DB::table('jaju_variants')->insert(['product_id'=>$pid,'name'=>'Bộ 2 sản phẩm','sku'=>'JJ-'.($i+1).'-DUO','price'=>$price*2-200,'compare_price'=>($price+500)*2,'stock'=>8,'low_stock'=>3]+$stamp);
                DB::table('jaju_inventory')->insert(['variant_id'=>$vid,'sku'=>'JJ-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'change'=>$stock,'reason'=>'Khởi tạo dữ liệu mẫu','user_id'=>$admin]+$stamp);
            }
            DB::table('jaju_coupons')->insert(['code'=>'WELCOME10','type'=>'percent','value'=>10,'min_order'=>2000,'limit'=>100,'used'=>0,'starts_at'=>$now->copy()->subDay()->toDateString(),'ends_at'=>$now->copy()->addYear()->toDateString(),'active'=>true]+$stamp);
            DB::table('jaju_coupons')->insert(['code'=>'JAJU5','type'=>'fixed','value'=>500,'min_order'=>5000,'limit'=>50,'used'=>0,'active'=>true]+$stamp);
            foreach([
                ['Một chút yêu thương, dành cho chính mình','yeu-thuong-ban-than','Sắc đẹp bắt đầu từ những thói quen nhỏ.','/assets/jaju/brand-floral.png',"Dành thời gian chăm sóc bản thân\n\nMột bộ trang phục thoải mái, một chu trình chăm sóc da phù hợp và thời gian nghỉ ngơi đều có thể trở thành những khoảng dừng dễ chịu trong ngày.\n\nTại JaJu, chúng mình mong mỗi lựa chọn đều giúp bạn cảm thấy tự tin và thoải mái hơn. Hãy bắt đầu từ điều phù hợp với nhu cầu của mình."],
                ['Xây dựng tủ đồ theo phong cách riêng','tu-do-phong-cach-rieng','Chọn ít hơn, chọn những điều phù hợp hơn.','/assets/jaju/brand-original.png',"Hiểu nhu cầu trước khi mua\n\nChọn chất liệu phù hợp với thời tiết và hoạt động hằng ngày. Kiểm tra bảng kích thước và hướng dẫn bảo quản của từng sản phẩm.\n\nBạn có thể gửi yêu cầu tư vấn để cửa hàng hỗ trợ lựa chọn quy cách phù hợp."],
                ['Đọc nhãn trước khi lựa chọn sản phẩm','doc-nhan-san-pham','Thông tin rõ ràng cho mỗi quyết định mua sắm.','/assets/nh_ch_p_Man_hinh_health_diet_580x.png',"Kiểm tra thông tin sản phẩm\n\nĐọc thành phần, xuất xứ, quy cách, hạn dùng và cách bảo quản trên bao bì. Các sản phẩm dinh dưỡng không thay thế chế độ ăn đa dạng hoặc tư vấn chuyên môn.\n\nNếu đang dùng thuốc, mang thai hoặc có bệnh nền, hãy tham khảo chuyên gia y tế trước khi sử dụng sản phẩm bổ sung."],
            ] as $post)DB::table('jaju_posts')->insert(['title'=>$post[0],'slug'=>$post[1],'excerpt'=>$post[2],'image'=>$post[3],'body'=>$post[4],'type'=>'article','published'=>true]+$stamp);
            foreach([
                ['Giao hàng & thanh toán','giao-hang',"Cửa hàng phục vụ tại Mỹ và Việt Nam.\n\nPhí giao hàng được hiển thị trước khi xác nhận đơn. Thời gian giao được cửa hàng xác nhận sau khi tiếp nhận và kiểm tra địa chỉ.\n\nMỹ: Zelle hoặc Venmo theo hướng dẫn của cửa hàng. Việt Nam: chuyển khoản hoặc thanh toán khi nhận hàng. Thanh toán chuyển khoản được nhân viên đối soát thủ công.\n\nĐây là nội dung mẫu; cần xác nhận chính sách thực tế trước khi mở bán."],
                ['Đổi trả & hoàn tiền','doi-tra',"Liên hệ cửa hàng khi nhận sai hàng, sản phẩm hư hỏng hoặc có vấn đề cần hỗ trợ. Giữ bao bì và hình ảnh để kiểm tra.\n\nBạn có thể gửi yêu cầu tại trang chi tiết đơn sau khi giao thành công. Nhân viên sẽ đánh giá điều kiện đổi trả, xác nhận cách gửi hàng và phương án hoàn tiền.\n\nChính sách cụ thể cho từng loại hàng và thị trường sẽ được cửa hàng công bố trước khi bán chính thức."],
                ['Quyền riêng tư','quyen-rieng-tu',"Thông tin được thu thập\n\nHọ tên, email, số điện thoại và địa chỉ được dùng để xử lý đơn hàng và hỗ trợ yêu cầu của bạn.\n\nTài khoản và bảo mật\n\nKhông chia sẻ mật khẩu hoặc liên kết tra cứu đơn với người khác. Cửa hàng không thu thập thông tin thẻ thanh toán trên website này.\n\nLiên hệ cửa hàng để yêu cầu kiểm tra, sửa hoặc xử lý thông tin cá nhân. Đây là chính sách mẫu cần được rà soát trước khi vận hành."],
            ] as $p)DB::table('jaju_posts')->insert(['title'=>$p[0],'slug'=>$p[1],'body'=>$p[2],'type'=>'policy','published'=>true]+$stamp);
            DB::table('jaju_banners')->insert(['title'=>"Đẹp mỗi ngày.\nKhỏe từ bên trong.",'subtitle'=>'Thời trang, sắc đẹp và sức khỏe — những lựa chọn nhỏ để bạn yêu bản thân nhiều hơn.','image'=>'/assets/jaju/brand-floral.png','link'=>'/shop','button'=>'Khám phá bộ sưu tập','sort'=>0,'active'=>true]+$stamp);
            foreach(['Bộ sưu tập'=>'/shop','Thời trang'=>'/collections/thoi-trang','Sắc đẹp'=>'/collections/sac-dep','Sức khỏe'=>'/collections/suc-khoe','Góc JaJu'=>'/journal','Liên hệ'=>'/contact'] as $name=>$url)DB::table('jaju_menus')->insert(['name'=>$name,'url'=>$url,'sort'=>DB::table('jaju_menus')->count(),'active'=>true]+$stamp);
            foreach(range(1,14) as $i){
                $variant=DB::table('jaju_variants as v')->join('jaju_products as p','p.id','=','v.product_id')->select('v.*','p.name as product_name','p.image')->where('v.id',$variantIds[($i-1)%count($variantIds)])->first();
                $status=['pending','confirmed','packing','shipped','delivered','delivered','delivered'][$i%7];$paid=in_array($status,['shipped','delivered']);$date=$now->copy()->subDays($i%10);$qty=1;$total=$variant->price+695;
                $oid=DB::table('jaju_orders')->insertGetId(['number'=>'JJ-DEMO-'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'user_id'=>$customer,'checkout_token'=>Str::random(48),'email'=>'customer@jaju.test','name'=>'Nguyễn Minh Anh','phone'=>'202-555-0147','address'=>'123 Example Street, Houston, TX, 77001','country'=>$i%3===0?'VN':'US','currency'=>$i%3===0?'VND':'USD','exchange_rate'=>$i%3===0?25000:1,'subtotal'=>$variant->price,'shipping'=>695,'discount'=>0,'total'=>$total,'payment_method'=>$i%3===0?'bank':'zelle','status'=>$status,'payment_status'=>$paid?'paid':'unpaid','paid_amount'=>$paid?$total:0,'tracking'=>in_array($status,['shipped','delivered'])?'DEMO-TRACK-'.$i:null,'carrier'=>'Vận chuyển mẫu','created_at'=>$date,'updated_at'=>$date]);
                DB::table('jaju_order_items')->insert(['order_id'=>$oid,'variant_id'=>$variant->id,'name'=>$variant->product_name,'variant'=>$variant->name,'sku'=>$variant->sku,'image'=>$variant->image,'price'=>$variant->price,'quantity'=>$qty]);
                if($paid)DB::table('jaju_transactions')->insert(['order_id'=>$oid,'type'=>'payment','amount'=>$total,'reference'=>'DEMO-'.$i,'user_id'=>$admin,'created_at'=>$date,'updated_at'=>$date]);
                // Reserve stock for sample orders just as for live checkout.
                DB::table('jaju_variants')->where('id',$variant->id)->where('stock','>',0)->decrement('stock');
            }
            $delivered=DB::table('jaju_orders')->where('status','delivered')->first();if($delivered)DB::table('jaju_returns')->insert(['order_id'=>$delivered->id,'reason'=>'Dữ liệu mẫu: muốn đổi quy cách sản phẩm.','status'=>'requested']+$stamp);
            foreach(['Tư vấn chăm sóc da','Hỏi kích cỡ sản phẩm','Giao hàng tại Việt Nam'] as $i=>$subject)DB::table('jaju_contacts')->insert(['name'=>'Khách mẫu '.($i+1),'email'=>'khach'.$i.'@example.test','phone'=>'0900000000','subject'=>$subject,'message'=>'Đây là yêu cầu minh họa. Tôi muốn được cửa hàng tư vấn thêm về sản phẩm.','status'=>$i===0?'new':'processing']+$stamp);
            DB::table('jaju_audits')->insert(['user_id'=>$admin,'action'=>'seed','subject'=>'JaJu demo','detail'=>'Khởi tạo bộ dữ liệu mẫu.']+$stamp);
        });
        $this->call(JajuDemoCopySeeder::class);
    }
}
