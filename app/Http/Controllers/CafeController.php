<?php

namespace App\Http\Controllers;

use App\Helper\Helper;
use App\Helper\Sms;
use App\Jobs\DeleteTicket;
use App\Jobs\SaveTicket;
use App\Jobs\SmsforChangingTicketDateTime;
use App\Models\Comment;
use App\Models\Game;
use App\Models\Host;
use App\Models\Like;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Morilog\Jalali\Jalalian;

class CafeController extends Controller
{
    function saveTicket(Request $req){
        (new SaveTicket($req))->handle();
        $game=Game::where('title',$req->title);
        if ($game===null){
            $game=new Game();
            $game->title=trim($req->title);
            $game->save();
        }
        return response()->json(['message'=>'بلیت شما ذخیره شد']);
    }
    function hostProfile(){
        $user=auth('host')->user();
        $tickets=Ticket::where('host_id',$user->id)->with('reservation.users')->get();
        return response()->json(['tickets'=>$tickets,'user'=>$user]);
    }
    function cafeProfile($id){
        return Host::with('ticket')->find($id);
    }
    function answer(Request $req){
        $comment=Comment::find($req->id);
        $comment->answer=trim($req->text);
        $comment->save();
        $comments=Comment::where('host_id',$comment->host_id)->get();
        return response()->json($comments);
    }

    function editTicketDateTime(Request $request){
        $user=auth('host')->user();
        $ticket=Ticket::where(['id'=>$request->id,'host_id'=>$user->id])->with('reservation.users')->first();
        if ($request->date!==null){
            $ticket->date=explode('T',trim($request->date))[0];
        }
        if ($request->time!==null){
            $ticket->time=trim($request->time);
        }
        (new SmsforChangingTicketDateTime($ticket))->handle();
        $ticket->save();
        Helper::score(2,$user->id);
        return response()->json([]);
    }
    function deleteTicket(Request $request){
        $host=auth('host')->user();
        $ticket=Ticket::find($request->id)->with('reservation.users')->first();
        foreach ($ticket->reservation as $value) {
            Sms::deleteTicket($value->user->phone,$ticket);
            $value->delete();
        }
        //به دلیل لغو بلیت 3 امتیاز ازش کم میشه
        Helper::score(3,$host->id);
        $ticket->delete();
    }
    function hostPage(Request $request){
        $user=auth('api')->user();
        $host=Host::with('ticket.reservation')->find($request->id);
        foreach ($host->ticket as $item) {
            foreach ($item->reservation as $value) {
                if ($user->id===$value->user_id){
                    $item->reserved=true;
                }else{
                    $item->reserved=false;
                }
            }
        }
        return response()->json(['host'=>$host]);
    }

    function myComments(){
        return Comment::where('host_id',auth('host')->user()->id)->get();
    }
}
