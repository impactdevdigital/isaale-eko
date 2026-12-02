Asha passed a shopper to the team.

Reference: {{ $issue->reference }}
Type: {{ $issue->kind }}
From: {!! $issue->contact_name !!} <{!! $issue->contact_email !!}>
Reply due: {{ $issue->due_at?->timezone(config('shop.timezone'))->format('j M Y, g:ia') }}

{!! $issue->description !!}

Open the Issues Desk: {{ $url }}
