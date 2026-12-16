<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;

/**
 * On staging, every email says it is a test (subject and body), and nothing is
 * sent to made-up sample addresses, so they cannot bounce against the shop's
 * sending domain.
 */
class MarkStagingMail
{
    private const NOTICE = 'TEST EMAIL from the Ìsàlèè Èkó staging site. This is not a real order or request.';

    public function handle(MessageSending $event): ?bool
    {
        if (! app()->environment('staging')) {
            return null;
        }

        $message = $event->message;
        $everyone = [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()];
        $sample = fn (Address $a) => (bool) preg_match('/(@|\.)(example\.(com|org|net)|test|invalid|localhost)$/i', $a->getAddress());

        if (collect($everyone)->contains($sample)) {
            return false;
        }

        $message->subject('[TEST] '.$message->getSubject());

        if ($message->getTextBody() !== null) {
            $message->text(self::NOTICE."\n\n".$message->getTextBody());
        }

        if (($html = $message->getHtmlBody()) !== null) {
            $banner = '<p style="margin:0;padding:12px;background:#FFD21F;color:#111;font:bold 14px sans-serif;text-align:center">'.self::NOTICE.'</p>';
            $marked = preg_replace('/<body[^>]*>/i', '$0'.$banner, (string) $html, 1, $found);
            $message->html($found ? $marked : $banner.$html);
        }

        return null;
    }
}
