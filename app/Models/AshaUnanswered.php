<?php

namespace App\Models;

use App\Services\Asha\Asha;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A question Asha could not answer, grouped with repeats of it. */
class AshaUnanswered extends Model
{
    protected $table = 'asha_unanswered';

    protected $guarded = [];

    protected $casts = [
        'times_asked' => 'integer',
        'last_asked_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public static function record(string $question, string $reason = 'no_answer'): void
    {
        $question = Str::limit(trim(Asha::redact($question)), 500);
        $normalized = Str::limit(Str::of($question)->lower()->replaceMatches('/[^\p{L}\p{N} ]+/u', '')->squish()->toString(), 180, '');

        if ($normalized === '') {
            return;
        }

        $open = static::whereNull('resolved_at')->where('normalized', $normalized)->first();

        if ($open) {
            $open->increment('times_asked', 1, ['last_asked_at' => now()]);

            return;
        }

        static::create([
            'question' => $question,
            'normalized' => $normalized,
            'reason' => $reason,
            'last_asked_at' => now(),
        ]);
    }
}
