<?php

namespace App\Mail;

use App\Models\Post;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PostExpiringSoon extends Mailable
{
    public function __construct(public Post $post)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your UniMates post will be deleted soon');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.post-expiring',
            with: [
                'title' => $this->post->title,
                'expiresAt' => $this->post->expires_at,
                'link' => rtrim((string) config('app.frontend_url'), '/') . '/posts/' . $this->post->id,
            ],
        );
    }
}