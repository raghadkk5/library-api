<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public string $code, public string $type)
    {
        
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->type ==='reset_password' 
        ? 'رمز استعادة كلمة المرور'
        : 'رمز تأكيد البريد الإلكتروني';
        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $title = $this->type === 'reset_password'
        ?'طلب استعادة كلمة المرور'
        :'تأكيد حسابك في المكتبة';

        $html="
        <div dir='rtl' style='font-famoly:Arial, sans-serif; pading: 20px;'>
        <h2>{$title}</h2>
        <p>رمز التحقق الخاص بك هو:</p>
        <div style='font-size: 32px; font-weight: bold; leter-spacing: 6px; color: #2563eb; margin:16px 0;'>
        {$this->code}
        </div>
        <p>هذا الرمز صالح لمدة <strong> 10 دقائق</strong> فقط.</p>

        </div>
        ";
        return new Content(
           htmlString : $html,
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
