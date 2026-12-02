<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirmation for the client who submitted a selection: how many pictures and which ones.
 */
class SelectionSubmitted extends Mailable
{
    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your selection was submitted on '.config('app.name').': '.$this->order->gallery->name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.selection-submitted',
            with: [
                'pictures' => $this->order->selectedPictures->sortBy('order_index')->values(),
            ],
        );
    }
}
