<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Support\Facades\Auth;
class ActiveUser {
    public function handle($request,Closure $next){if(Auth::check()&&!Auth::user()->active){Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect('/login')->withErrors(['email'=>'Tài khoản đã bị tạm khóa. Vui lòng liên hệ cửa hàng.']);}return $next($request);}
}
