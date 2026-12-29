<?php

namespace App\Services\Asha;

use App\Models\OrderIssue;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Posts a short alert to the team's Slack channel when Asha passes a shopper
 * to staff. It is one-way (an incoming webhook) and optional: with no webhook
 * saved nothing is sent. The chat transcript is never posted, only enough for
 * staff to see who to contact and where to open the case.
 */
class SlackAlert
{
    public static function enabled(): bool
    {
        return self::webhook() !== null;
    }

    public static function send(OrderIssue $issue): void
    {
        if (! $url = self::webhook()) {
            return;
        }

        $safety = $issue->kind === OrderIssue::KIND_SAFETY;
        $lines = [
            ($safety ? ':rotating_light: *URGENT safety concern*' : ':speech_balloon: *A customer needs the team*')." ({$issue->reference})",
            'Customer: '.$issue->contact_name.' <'.$issue->contact_email.'>',
            'Reply by: '.$issue->due_at?->timezone(config('shop.timezone', 'America/Moncton'))->format('D j M, g:ia'),
            'Open the case: '.route('admin.issues'),
        ];

        try {
            Http::timeout(5)->post($url, ['text' => implode("\n", $lines)]);
        } catch (\Throwable $e) {
            report($e); // the case is on the Issues Desk and in the email even if Slack is down
        }
    }

    /** Only genuine Slack incoming webhook addresses are used. */
    private static function webhook(): ?string
    {
        $url = trim((string) Setting::get('asha_slack_webhook', ''));

        return str_starts_with($url, 'https://hooks.slack.com/') ? $url : null;
    }
}
