<?php

namespace App\Mail;

// use Illuminate\Bus\Queueable;
// use Illuminate\Contracts\Queue\ShouldQueue;
// use Illuminate\Mail\Mailable;
// use Illuminate\Mail\Mailables\Content;
// use Illuminate\Mail\Mailables\Envelope;
// use Illuminate\Queue\SerializesModels;

use App\Models\TaxiOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TaxiOrderCreated extends Mailable
{
    use Queueable, SerializesModels;

    public $order;

    public function __construct(TaxiOrder $order)
    {
        $this->order = $order;
    }

    public function build()
    {
        return $this->subject('New Taxi Order')
            ->view('emails.taxi_order_created');
    }
}
