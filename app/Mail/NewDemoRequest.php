<?php

namespace App\Mail;

use App\Models\DemoRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewDemoRequest extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public DemoRequest $demoRequest)
    {
    }

    public function build(): static
    {
        return $this->subject('New Salapp demo request: '.$this->demoRequest->salon_name)->view('mail.demo-request');
    }
}
