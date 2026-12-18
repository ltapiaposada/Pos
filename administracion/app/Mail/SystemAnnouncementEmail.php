<?php

namespace App\Mail;

use App\Models\SystemAnnouncement;
use App\Support\EmailHtml;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SystemAnnouncementEmail extends Mailable
{
    use Queueable, SerializesModels;

    public string $bodyText;

    public function __construct(
        public string $announcementSubject,
        public string $bodyHtml,
    ) {
        $this->bodyText = EmailHtml::toText($bodyHtml);
    }

    /**
     * Correo listo para un destinatario: HTML limpio y variables reemplazadas.
     *
     * @param  array{name?: ?string, email?: ?string, companies?: array<int, string>}  $recipient
     */
    public static function forRecipient(string $subject, string $html, array $recipient): self
    {
        return new self(
            trim(EmailHtml::personalize($subject, $recipient, false)),
            EmailHtml::personalize(EmailHtml::sanitize($html), $recipient),
        );
    }

    public static function fromAnnouncement(SystemAnnouncement $announcement, array $recipient): self
    {
        return self::forRecipient($announcement->subject, $announcement->body, $recipient);
    }

    public function build(): self
    {
        return $this
            ->subject($this->announcementSubject)
            ->view('emails.system-announcement')
            ->text('emails.system-announcement-text');
    }
}
