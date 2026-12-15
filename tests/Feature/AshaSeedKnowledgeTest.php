<?php

use App\Models\AshaKnowledge;

it('adds the client answers once and never overwrites staff edits', function () {
    $this->artisan('asha:seed-knowledge')->assertSuccessful();
    $count = AshaKnowledge::count();
    expect($count)->toBeGreaterThan(10);

    AshaKnowledge::where('question', 'Do you deliver?')->update(['answer' => 'Edited by staff']);
    $this->artisan('asha:seed-knowledge')->assertSuccessful();

    expect(AshaKnowledge::count())->toBe($count)
        ->and(AshaKnowledge::where('question', 'Do you deliver?')->value('answer'))->toBe('Edited by staff');
});
