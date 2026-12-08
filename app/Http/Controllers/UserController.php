<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Models\Comment;
use App\Models\Host;
use App\Models\Like;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\U_wallets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserController extends Controller{
    function reserve(Request $req){
        $user=auth('api')->user();
        $ticket=Ticket::find($req->ticket_id);
        $wallet=U_wallets::where('user_id',$user->id)->first();
        $reservations=Reservation::where('host_id',$ticket->host_id)->count();
        if ($ticket->players===$reservations){
            return response()->json(['message'=>'گنجایش تمام بلیت پر شده'],403);
        }elseif ($user->shaba===null && intval($ticket->cost)>0){
            return response()->json(['message'=>'برای رزرو این بلیت باید شماره شبا داشته باشید'],403);
        }elseif ($wallet->irt< intval($ticket->cost)){
            return response()->json(['message'=>'کیف پول شما موجودی از ارزش بلیت کمتر است'],403);
        }
        else{
            $isReserved=Reservation::where(['host_id'=>$ticket->host_id,'user_id'=>$user->id])->first();
            if ($isReserved===null){
                $reservation=new Reservation();
                $reservation->user_id=$user->id;
                $reservation->ticket_id=trim($req->ticket_id);
                $reservation->save();
            }
            return response()->json(['message'=>'']);
        }
    }
    function userProfile(){
        $user=auth('api')->user();
        $reservation=Reservation::where('user_id',$user->id)->with('ticket.host')->get();
        return response()->json(['user'=>$user,'reservation'=>$reservation]);
    }
    function likeCafe(Request $request){
        $user=auth('api')->user()??auth('host')->user();
        $like=Like::where(['host_id'=>$request->id,'user_id'=>$user->id])->first();
        if ($like===null){
            $like=new Like();
            $like->host_id=trim($request->id);
            $like->user_id=$user->id;
            $like->save();
            return 'liked';
        }else{
            $like->delete();
            return 'deleted';
        }
    }
    function comments(Request $request){
        return Comment::where('host_id',$request->id)->get();
    }

    function addComment(Request $request){
        $user=auth('api')->user();
        $host=Host::find(trim($request->id));
        $comment=new Comment();
        $comment->user_id=$user->id;
        $comment->host_id=$host->id;
        $comment->message=trim($request->message);
        $comment->save();
        $comments=Comment::where('host_id',$host->id)->get();
        return response()->json($comments);
    }
    function updateUser(Request $request){
        $user=auth('api')->user();
        if ($request->username!==null){
            $user->username=trim($request->username);
        }elseif ($request->phone!==null){
            $user->phone=trim($request->phone);
        }
        $user->save();
    }


}
