<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

/**
 * Puts the DA logo inside every email whose header asks for it (resources/views/vendor/mail/html/header.blade.php).
 * The picture travels with the message because the office server's address is internal: an inbox outside could not load it.
 */
class EmbedEmailLogo
{
    public function handle(MessageSending $event): void
    {
        $html = $event->message->getHtmlBody();

        if (! is_string($html) || ! str_contains($html, 'cid:hris-logo.png')) {
            return;
        }

        $event->message->addPart((new DataPart(new File(public_path('images/email-logo.png')), 'hris-logo.png', 'image/png'))->asInline());
    }
}
