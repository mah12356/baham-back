<?php

namespace App\Jobs;

use App\Helper\Sms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SmsforChangingTicketDateTime implements ShouldQueue
{
    use Queueable;
    public $ticket;
    /**
     * Create a new job instance.
     */
    public function __construct($ticket){
        $this->ticket=$ticket;
    }
    /**
     * Execute the job.
     */
    public function handle(): void{
        foreach ($this->ticket->reservation as $user) {
            Sms::changeTime($user->users->phone,$this->ticket);
            sleep(0.5);
        }
    }
}
