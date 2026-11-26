<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form(string $mode = 'login') { return view('jaju.auth', compact('mode')); }
    public function adminLoginForm() {
        if (Auth::check()) return redirect(Auth::user()->role !== 'customer' ? '/admin' : '/account');
        return view('admin.login');
    }
    public function login(Request $r) {
        $data = $r->validate(['email'=>'required|email','password'=>'required|string']);
        if (!Auth::attempt($data+['active'=>true], $r->boolean('remember'))) throw ValidationException::withMessages(['email'=>'Email hoặc mật khẩu không đúng.']);
        $r->session()->regenerate();
        return redirect()->intended(Auth::user()->role === 'customer' ? '/account' : '/admin');
    }
    public function adminLogin(Request $r) {
        $data = $r->validate(['email'=>'required|email','password'=>'required|string']);
        $data['email'] = strtolower(trim((string)$data['email']));
        if (!Auth::attempt($data+['active'=>true], $r->boolean('remember'))) throw ValidationException::withMessages(['email'=>'Email hoặc mật khẩu không đúng.']);
        if (Auth::user()->role === 'customer') {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();
            throw ValidationException::withMessages(['email'=>'Tài khoản khách hàng không thể đăng nhập vào cổng quản trị.']);
        }
        $r->session()->regenerate();
        return redirect()->intended('/admin');
    }
    public function register(Request $r) {
        $r->merge(['email'=>strtolower(trim((string)$r->input('email')))]);
        $data = $r->validate(['name'=>'required|string|max:120','email'=>'required|email|max:190|unique:users,email','password'=>['required','confirmed',PasswordRule::min(10)->letters()->numbers()]]);
        $data['email'] = strtolower($data['email']);
        $user = User::create($data); Auth::login($user); $r->session()->regenerate(); return redirect('/account')->with('success','Chào mừng bạn đến với JaJu Boutique!');
    }
    public function logout(Request $r) { Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken(); return redirect('/'); }
    public function forgot(Request $r) {
        $r->validate(['email'=>'required|email']);
        Password::sendResetLink($r->only('email'));
        return back()->with('success','Nếu email có tài khoản, hướng dẫn đặt lại mật khẩu sẽ được gửi đến bạn.');
    }
    public function resetForm(Request $r, string $token) { return view('jaju.auth',['mode'=>'reset','token'=>$token,'email'=>$r->query('email')]); }
    public function reset(Request $r) {
        $data = $r->validate(['token'=>'required','email'=>'required|email','password'=>['required','confirmed',PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::reset($data,function(User $user,string $password){ $user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save(); event(new \Illuminate\Auth\Events\PasswordReset($user)); });
        if ($status !== Password::PASSWORD_RESET) throw ValidationException::withMessages(['email'=>'Liên kết không hợp lệ hoặc đã hết hạn.']);
        return redirect('/login')->with('success','Đã đặt lại mật khẩu. Bạn có thể đăng nhập.');
    }
}
