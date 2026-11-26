<?php
namespace App\Http\Middleware;
use App\Support\Shop;
use Closure;
use Illuminate\Http\Request;

class StaffAccess {
    public function handle(Request $request, Closure $next) {
        if (!auth()->check()) return redirect()->guest('/admin/login');
        $section = $request->route('resource') ?? ($request->route('section') ?? 'dashboard');
        abort_unless(Shop::allowed($section), 403, 'Bạn không có quyền truy cập chức năng này.');
        return $next($request);
    }
}
