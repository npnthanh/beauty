<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JajuDemoCopySeeder extends Seeder {
    public function run(): void {
        if(DB::table('jaju_settings')->where('key','demo')->value('value')!=='1')return;
        $assets=json_decode(file_get_contents(database_path('seed-data/jaju-assets.json')),true);
        $copy=json_decode(file_get_contents(database_path('seed-data/jaju-product-copy.json')),true);
        DB::transaction(function()use($assets,$copy){
            foreach($copy as $i=>$item){
                $product=DB::table('jaju_products')->where('image',$assets[$i]['image_path'])->where('name',$assets[$i]['original_title'])->first();
                if(!$product)continue; // Keep any content already edited by the store owner.
                $brand=DB::table('jaju_brands')->where('name',$item['brand'])->value('id');
                if(!$brand)$brand=DB::table('jaju_brands')->insertGetId(['name'=>$item['brand'],'description'=>'Thương hiệu trong bộ dữ liệu minh họa.','created_at'=>now(),'updated_at'=>now()]);
                DB::table('jaju_products')->where('id',$product->id)->update(['name'=>$item['name'],'brand_id'=>$brand,'category_id'=>DB::table('jaju_categories')->where('slug',$item['category'])->value('id'),'featured'=>in_array($i,[0,1,2,3,7,16,18,22]),'updated_at'=>now()]);
                DB::table('jaju_order_items')->whereIn('variant_id',DB::table('jaju_variants')->where('product_id',$product->id)->pluck('id'))->where('name',$assets[$i]['original_title'])->whereIn('order_id',DB::table('jaju_orders')->where('number','like','JJ-DEMO-%')->pluck('id'))->update(['name'=>$item['name']]);
            }
        });
    }
}
