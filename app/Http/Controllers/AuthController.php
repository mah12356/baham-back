<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Helper\Sms;
use App\Jobs\CreateHost;
use App\Jobs\CreateUser;
use App\Models\City;
use App\Models\Host;
use App\Models\Like;
use App\Models\State;
use App\Models\Ticket;
use App\Models\U_wallets;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    function getSc(){
        return State::with('city')->get();
    }
    function registerHost(Request $request){
        $validator=Validator::make($request->all(),[
            'username' => 'required|string',
            'phone'=>'required|min:11|max:11|unique:hosts',
            'national_code'=>'required|unique:hosts|min:10|max:10',
            'password'=>'required|min:8',
            'address'=>'required|unique:hosts',
            'city'=>'required',
            'state'=>'required',
            'area'=>'required'
        ],[
            'username.required'=>'نام محل میزبانی الزامیست',
            'city.required'=>'شهری که در آن میزبان هستید الزامیست',
            'address.required'=>'ادرس کافه الزامیست',
            'address.unique'=>'آدرس قبلا ثبت شده',
            'phone.required'=>'شماره موبایل الزامیست',
            'national_code.unique'=>'کدملی قبلا ثبت شده',
            'national_code.required'=>"کدملی رو یادت رفت",
            'national_code.min'=>'حداقل و حداکثر تعداد ارقام کدملی ۱۰ رقم باید باشد',
            'national_code.max'=>'حداقل و حداکثر تعداد ارقام کدملی ۱۰ رقم باید باشد',
            'password.required'=>'پسورد رو یادت رفت',
            'password.min'=>'پسورد باید حداقل هشت کاراکتر باشد',
            'state.required'=>'منطقه ای که میزبان هستید الزامیست',
            'phone.min'=>'شماره موبایل باید 11 رقم باشد',
            'phone.max'=>'شماره موبایل باید 11 رقم باشد',
            'phone.unique'=>'این شماره موبایل قبلا ثبت شده'
        ]
        );
        $i=Helper::verifyLoc($request->area,$request->city,$request->state);
        if($i!==true){
            return response()->json(['message'=>'یا خطای اتصال یا این شهر محله ای با این اسم ندارد'],403);
        }
        $phone=Helper::phone($request->phone,$request->national_code);
        if ($phone!==true){
            return response()->json(['message'=>'این شماره موبایل و کد ملی باهم همخوانی ندارند'],403);
        }
        if($validator->fails()){
            return response()->json($validator->errors(),422);
        }else{
            $state=State::where('name',$request->state)->first();
            if ($state===null){
                return response()->json(['message'=>'چنین استانی پیدا نشد'],403);
            }
            $city=City::where(['name'=>$request->city,'state_id'=>$state->id])->first();
            if ($city===null){
                return response()->json(['message'=>'شهر پیدا نشد'],403);
            }
            (new CreateHost($request))->handle();
            $token=auth('host')->login(Session::get('host'));
            return $this->respondWithToken($token,'host');
        }
    }
    function loginHost(Request $request){
        $token=auth('host')->attempt($request->only('national_code','password'));
        if (!$token){
            return response()->json(['message'=>'کدملی یا پسورد نادرست است'],422);
        }else{
            return $this->respondWithToken($token,'host');
        }
    }
    function registerUser(Request $request){
        $validate=Validator::make($request->all(),[
            'national_code'=>'required|unique:users',
            'phone'=>'required|min:11|max:11|unique:users',
            'password'=>'required|min:8'
        ],[
            'phone.required'=>'موبایل الزامیست',
            'national_code.required'=>'کدملی میزبان الزامیست',
            'national_code.unique'=>'این کدملی قبلا ثبت شده',
            'phone.min'=>'شماره موبایل باید 11 رقم باشد',
            'phone.max'=>'شماره موبایل باید 11 رقم باشد',
            'phone.unique'=>'این شماره موبایل قبلا ثبت شده',
            'password.required'=>'گذرواژه الزامیست',
            'password.min'=>'گذرواژه باید حداقل 8 کاراکتر باشد',
        ]);
        if ($validate->fails()){
            return response()->json($validate->errors(),422);
        }else{
            $auth=Helper::phone($request->phone,$request->national_code);
            if ($auth!==true){
                return response()->json(['message'=>'خطای اتصال یا کدملی و شماره موبایل هموخوانی ندارند'],422);
            }else{
                // ساخت کاربر به همراه کیف پول
                $data=$request->except('password');
                $data['password']=Hash::make($request->password);
                foreach ($data as $key=>$item){
                    $data[$key]=trim($item);
                }
                $user=User::create($data);
                $wallet=new U_wallets();
                $wallet->user_id=$user->id;
                $wallet->save();
                $token=auth('api')->login($user);
                return $this->respondWithToken($token,'api');
            }
        }
    }
    function loginUser(Request $request){
        $token=auth('api')->attempt($request->only('national_code','password'));
        if (!$token){
            return response()->json(['message'=>'شماره موبایل با گذرواژه همخوانی ندارند'],422);
        }else{
            return $this->respondWithToken($token,'api');
        }
    }
    protected function respondWithToken($token,$type){
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth($type)->factory()->getTTL() * 60*24*7
        ]);
    }
    function logout(){
        auth('api')->logout();
        auth('host')->logout();
    }
    function user(){
        return Helper::getUser();
    }

    function changePasswordStepOne(Request $req){
        if ($req->type === 'user') {
            $validation = 'required|string|exists:users,national_code';
        } else {
            $validation = 'required|string|exists:hosts,national_code';
        }

        $validator = Validator::make($req->all(), [
            'value' => $validation
        ], [
            'value.required' => 'شماره تماس رو یادت رفت',
            'value.exists' => 'شماره موبایل پیدا نشد'
        ]);
        if($validator->fails()){
            return response()->json($validator->errors(),422);
        }else{
            Cache::put('type',$req->type);
            Cache::put('national_code',$req->value);
            Cache::put('code',rand(1000,9999));
            return response()->json([]);
        }
    }

    function changePasswordStepTwo(Request $req){
        if ($req->value===strval(Cache::get('code'))){
            return response()->json([]);
        }else{
            return response()->json(['message'=>'کد تایید درست نیست'],422);
        }
    }

    function changePasswordStepThree(Request $req){
        $validator = Validator::make($req->all(), [
            'password'=>'required|min:8'
        ],[
            'password.required'=>'پسورد رو یادت رفت',
            'password.min'=>'پسورد باید دست کم ۸ کاراکتر داشته باشه'
        ]);
        if($validator->fails()){
            return response()->json($validator->errors(),422);
        }else{
            if (Cache::get('type')==='host'){
                $user=Host::where('national_code',Cache::get('national_code'))->first();
            }else{
                $user=User::where('national_code',Cache::get('national_code'))->first();
            }
            $user->password=Hash::make(trim($req->password));
            $user->save();
            return response()->json([]);
        }
    }
    function shaba(Request $req){
        $validator=Validator::make($req->all(),[
            'shaba'=>'required|min:24|max:24'
        ],[
            'shaba.min'=>'حداقل و حداکثر تعداد رقم شماره شبا باید 24 باشد',
            'shaba.max'=>'حداقل و حداکثر تعداد رقم شماره شبا باید 24 باشد'
        ]);
        if ($validator->fails()){
            return response()->json($validator->errors(),422);
        }else{
            $usertype=auth('api')->user()??auth('host')->user();
            $shaba=Helper::shaba($req->shaba,$usertype->national_code);
            if ($shaba!==true){
                return response()->json(['message'=>'این شماره شبا متعلق کدملی شما نیست'],422);
            }else{
                $usertype->shaba=trim($req->shaba);
                $usertype->save();
                return response()->json(['message'=>'']);
            }
        }
    }
    function editHost(Request $req){
        $host=auth('host')->user();
        $i=0;
        if($req->name!==null){
            $host->name=$req->name;
        }
        if ($req->city !==null && $req->state!==null){
            $i++;
            $verifyLoc=Helper::verifyLoc($req->area,$req->city,$req->state);
            if ($verifyLoc!==true){
                return response()->json(['message'=>'یا خطای اتصال یا محله ای با این اسم در این شهر وجود ندارد'],422);
            }else{
                $host->city=$req->city;
                $host->state=$req->state;
                $host->area=$req->area;
                $tickets=Ticket::where('host_id',$host->id)->get();
                Helper::changeticket($tickets,$req);
                Helper::deleteLikes($host->id);
                /// اگر میزبان بخواد آدرس میزبانیش رو عوض کنه امتیاز هاش رو از دست میده
                $host->likes=0;
            }
        }
        if ($req->address!==null){
            $i++;
            $host->address=$req->address;
            Helper::deleteLikes($host->id);
            /// اگر میزبان بخواد آدرس میزبانیش رو عوض کنه امتیاز هاش رو از دست میده
            $host->likes=0;
        }
        if ($i>0){
            $findTickets=Ticket::where('host_id',$host->id)->first();
            if ($findTickets!==null){
                return response()->json(['message'=>'شما بلیت فعال دارید نمیتوانید آدرس ، استان یا شهر را عوض کنید'],422);
            }
        }
        if ($req->hasFile('file')){
            $time=time();
            $photo=$req->file('file');
            $filename=$time.$photo->getClientOriginalName();
            Sms::checkSizeOfStorage();
            Storage::disk('s3')->delete('host/'.$host->photo);
            Storage::disk('s3')->putFileAs('host', $photo,$filename);
            $host->photo=$filename;
        }
        $host->save();
        return response()->json(['message'=>'تغییرات انجام شد']);

    }
}
