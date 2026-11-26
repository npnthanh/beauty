<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Shop
{
    private static ?array $settings = null;
    public static function settings(): array {
        try {
            return self::$settings ??= DB::table('jaju_settings')->pluck('value', 'key')->all();
        } catch (\Throwable) {
            return [];
        }
    }
    public static function setting(string $key, $fallback = '') { return self::settings()[$key] ?? $fallback; }
    public static function country(): string { return session('market', 'US') === 'VN' ? 'VN' : 'US'; }
    public static function currency(): string { return self::country() === 'VN' ? 'VND' : 'USD'; }
    public static function rate(): float { return self::currency() === 'VND' ? (float) self::setting('usd_vnd', 25000) : 1; }
    public static function money($cents, ?string $currency = null, $rate = null): string
    {
        $currency ??= self::currency(); $rate ??= $currency === 'VND' ? (float) self::setting('usd_vnd', 25000) : 1;
        return $currency === 'VND' ? number_format(round($cents / 100 * $rate), 0, ',', '.').' ₫' : '$'.number_format($cents / 100, 2);
    }
    public static function label(string $value): string
    {
        return [ 'pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','packing'=>'Đang đóng gói','shipped'=>'Đang giao','delivered'=>'Đã giao','cancelled'=>'Đã hủy','returned'=>'Đã nhận hàng trả',
            'unpaid'=>'Chưa thanh toán','paid'=>'Đã thanh toán','partial_refund'=>'Hoàn tiền một phần','refunded'=>'Đã hoàn tiền',
            'requested'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','received'=>'Đã nhận hàng',
            'active'=>'Đang bán','draft'=>'Bản nháp','archived'=>'Ngừng bán','new'=>'Mới','processing'=>'Đang xử lý','closed'=>'Đã xử lý',
            'customer'=>'Khách hàng','admin'=>'Quản trị viên','manager'=>'Quản lý','editor'=>'Biên tập viên','warehouse'=>'Nhân viên kho',
            'cod'=>'Thanh toán khi nhận hàng','bank'=>'Chuyển khoản ngân hàng','zelle'=>'Zelle','venmo'=>'Venmo',
            'article'=>'Bài viết','policy'=>'Chính sách','percent'=>'Phần trăm','fixed'=>'Số tiền (cent USD)',
        ][$value] ?? $value;
    }
    public static function allowed(string $section): bool
    {
        $user = auth()->user(); if (!$user || !$user->active) return false;
        if ($user->role === 'admin') return true;
        $permissions = [
            'manager'=>['dashboard','products','variants','categories','brands','orders','returns','customers','coupons','contacts','reports','inventory'],
            'editor'=>['dashboard','products','categories','brands','posts','banners','menus'],
            'warehouse'=>['dashboard','orders','inventory'],
        ];
        return in_array($section, $permissions[$user->role] ?? [], true);
    }
    public static function audit(string $action, string $subject, string $detail = ''): void
    {
        DB::table('jaju_audits')->insert(['user_id'=>auth()->id(), 'action'=>$action, 'subject'=>$subject, 'detail'=>$detail, 'created_at'=>now(), 'updated_at'=>now()]);
    }
    public static function productQuery()
    {
        return DB::table('jaju_products as p')->join('jaju_categories as c', 'p.category_id','=','c.id')->leftJoin('jaju_brands as b','p.brand_id','=','b.id')
            ->select('p.*','c.name as category_name','c.slug as category_slug','b.name as brand_name')
            ->selectSub(DB::table('jaju_variants')->selectRaw('MIN(price)')->whereColumn('product_id','p.id'), 'price')
            ->selectSub(DB::table('jaju_variants')->select('compare_price')->whereColumn('product_id','p.id')->orderBy('price')->orderBy('id')->limit(1), 'compare_price')
            ->selectSub(DB::table('jaju_variants')->selectRaw('SUM(stock)')->whereColumn('product_id','p.id'), 'stock')
            ->where('p.status','active')->where('c.active',true);
    }
    public static function safeUrl(?string $url): bool { return $url !== null && (preg_match('~^/(?!/)[a-zA-Z0-9/_?=&.%#\-]+$~D', $url) || preg_match('~^https://[^\s<>"\']+$~D', $url)); }
    public static function pendingOrdersCount(): int {
        try {
            return DB::table('jaju_orders')->whereIn('status', ['pending', 'confirmed', 'packing'])->count();
        } catch (\Throwable) {
            return 0;
        }
    }
    public static function lowStockCount(): int {
        try {
            return DB::table('jaju_variants')->whereColumn('stock', '<=', 'low_stock')->count();
        } catch (\Throwable) {
            return 0;
        }
    }
    public static function newContactsCount(): int {
        try {
            return DB::table('jaju_contacts')->where('status', 'new')->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
