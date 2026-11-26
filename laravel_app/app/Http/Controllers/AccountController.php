<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller {
    public function index(Request $r) {
        abort_unless($r->user()->active,403);
        return view('jaju.account',['orders'=>DB::table('jaju_orders')->where('user_id',$r->user()->id)->latest()->paginate(8),'addresses'=>DB::table('jaju_addresses')->where('user_id',$r->user()->id)->get()]);
    }
    public function update(Request $r) {
        abort_unless($r->user()->active,403);
        $data=$r->validate(['name'=>'required|string|max:120','phone'=>'nullable|string|max:30','current_password'=>'nullable|required_with:password|current_password','password'=>['nullable','confirmed',Password::min(10)->letters()->numbers()]]);
        $r->user()->name=$data['name']; $r->user()->phone=$data['phone']??null;
        if (!empty($data['password'])) $r->user()->password=Hash::make($data['password']);
        $r->user()->save(); return back()->with('success','Đã cập nhật thông tin cá nhân.');
    }
    public function address(Request $r) {
        abort_unless($r->user()->active,403);
        $data=$r->validate(['name'=>'required|string|max:120','phone'=>'required|string|max:30','line1'=>'required|string|max:250','city'=>'required|string|max:100','region'=>'nullable|string|max:100','postal'=>'nullable|string|max:20','country'=>['required',Rule::in(['US','VN'])]]);
        DB::table('jaju_addresses')->insert($data+['user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]); return back()->with('success','Đã lưu địa chỉ.');
    }
    public function deleteAddress(Request $r,int $id) { DB::table('jaju_addresses')->where('id',$id)->where('user_id',$r->user()->id)->delete(); return back()->with('success','Đã xóa địa chỉ.'); }
    public function editAddress(Request $r,int $id) {
        $address=DB::table('jaju_addresses')->where('id',$id)->where('user_id',$r->user()->id)->first();abort_unless($address,404);
        $data=$r->validate(['name'=>'required|string|max:120','phone'=>'required|string|max:30','line1'=>'required|string|max:250','city'=>'required|string|max:100','region'=>'nullable|string|max:100','postal'=>'nullable|string|max:20','country'=>['required',Rule::in(['US','VN'])]]);
        DB::table('jaju_addresses')->where('id',$address->id)->update($data+['updated_at'=>now()]);return back()->with('success','Đã cập nhật địa chỉ.');
    }
}
