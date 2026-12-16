<?php

use Illuminate\Support\Facades\Mail;

function sentMail(): \Illuminate\Support\Collection
{
    return collect(app('mailer')->getSymfonyTransport()->messages())->map->getOriginalMessage();
}

it('marks every staging email as a test and skips sample addresses', function () {
    app()->instance('env', 'staging');

    Mail::raw('Hello', fn ($m) => $m->to('ada@gmail.com')->subject('Your request'));
    Mail::raw('Hello', fn ($m) => $m->to('demo@example.com')->subject('Demo order'));

    expect(sentMail())->toHaveCount(1)
        ->and(sentMail()->first()->getSubject())->toBe('[TEST] Your request')
        ->and(sentMail()->first()->getTextBody())->toStartWith('TEST EMAIL');
});

it('leaves live email untouched', function () {
    Mail::raw('Hello', fn ($m) => $m->to('ada@gmail.com')->subject('Your request'));

    expect(sentMail()->first()->getSubject())->toBe('Your request')
        ->and(sentMail()->first()->getTextBody())->toBe('Hello');
});
