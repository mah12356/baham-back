<?php

namespace App\Helper;

use App\Models\Like;
use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Helper{
    static function getByCafeName($host,$get){
        foreach ($get as $key=>$value) {
            $host->where($key,$value);
        }
        return $host->get();
    }
    static function getByTicket(){
        $query = Ticket::query()->with(['reservation', 'host']);
        foreach ($_GET as $key => $value) {
            $query->where($key, '=', $value);
        }
        $tickets = $query->get();
        $user = auth('api')->user();
        foreach ($tickets as $item) {
            $item->reserved = $item->reservation->contains('user_id', $user->id);
        }
        return $tickets;
    }
    static function getUser(){
        $token=new Token();
        return $token->getTokenType();
    }
    static function shaba($shaba,$nid){
        $res=Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization'=>'Bearer 51afdf047240accbd8e46fdf86fd12e2192e122e'
        ])->post('https://service.zohal.io/api/v0/services/inquiry/check_iban_with_national_code',[
            'IBAN'=>'IR'.$shaba,
            'birth_date'=>'1377/07/19',
            'national_code'=>$nid
        ]);
        $result=$res->json();
        if (isset($result['response_body']['data']['matched'])){
            $matched=$result['response_body']['data']['matched'];
            if ($matched===true){
                return true;
            }else{
                return false;
            }
        }else{
            return 'خطای اتصال';
        }
    }
    static function phone($phone,$nid){
        $res=Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization'=>'Bearer 51afdf047240accbd8e46fdf86fd12e2192e122e'
        ])->post('https://service.zohal.io/api/v0/services/inquiry/shahkar',[
            'mobile'=>$phone,
            'national_code'=>$nid
        ]);
        $result=$res->json();
        if (isset($result['response_body']['data']['matched'])){
            $matched=$result['response_body']['data']['matched'];
            if ($matched===true){
                return true;
            }else{
                return false;
            }
        }else{
            return 'خطای اتصال';
        }
    }
    static function verifyLoc($area,$city,$state){
        try{
            $res=Http::withHeaders([
                'Content-Type' => 'application/json',
                'x-api-key' => env('API_KEY')
            ])->post('https://map.ir/search/v2',['text'=>$area]);
            if (isset($res->json()['status'])){
                return false;
            }else{
                foreach ($res->json()['value'] as $key) {
                    if (str_contains($key['city'],$city) && str_contains($key['province'],$state) && str_contains($key['neighborhood'],$area)){
                        return true;
                    }
                }
            }
        }catch (\Exception $e){
            return false;
        }
    }
    static function deleteLikes($id){
        $likes=Like::where('host_id',$id)->get();
        foreach ($likes as $like){
            $like->delete();
        }
    }
    static function changeticket($tickets,$req){
        foreach ($tickets as $ticket){
            $ticket->area=$req->area;
            $ticket->city=$req->city;
            $ticket->state=$req->state;
            $ticket->save();
        }
    }
    static function score($count,$id){
        $i=0;
        $likes=Like::where('host_id',$id)->get();
        foreach ($likes as $like){
            if ($i===$count){
                break;
            }else{
                $like->delete();
            }
            $i++;
        }
    }
    static function file($req){
        $time=time();
        $photo=$req->file('file');
        $filename=$time.$photo->getClientOriginalName();
        return [$photo,$filename];
    }
}
