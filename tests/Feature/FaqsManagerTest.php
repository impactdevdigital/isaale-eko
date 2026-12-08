<?php

namespace Tests\Feature;

use App\Livewire\Admin\FaqsManager;
use App\Models\Faq;
use Livewire\Livewire;

test('the FAQs page shows the questions from the database in order', function () {
    Faq::query()->delete();
    Faq::create(['question' => 'Second question?', 'answer' => 'Second answer.', 'sort_order' => 2]);
    Faq::create(['question' => 'First question?', 'answer' => 'First answer.', 'sort_order' => 1]);
    Faq::create(['question' => 'Hidden question?', 'answer' => 'Hidden answer.', 'sort_order' => 3, 'is_listed' => false]);

    $this->get('/faqs')
        ->assertOk()
        ->assertSeeInOrder(['First question?', 'Second question?'])
        ->assertDontSee('Hidden question?');
});

test('answers fill in live store figures from settings', function () {
    Faq::query()->delete();
    Faq::create(['question' => 'Pickup?', 'answer' => 'About {pickup_minutes} minutes.', 'sort_order' => 1]);

    $this->get('/faqs')->assertOk()->assertSee('About 30 minutes.');
});

test('admin can add, edit, hide, reorder and delete a FAQ', function () {
    Faq::query()->delete();

    Livewire::test(FaqsManager::class)
        ->call('create')
        ->set('question', 'Do you sell yams?')
        ->set('answer', 'Yes, fresh every week.')
        ->call('save')
        ->assertHasNoErrors();

    $faq = Faq::firstOrFail();
    expect($faq->question)->toBe('Do you sell yams?')->and($faq->is_listed)->toBeTrue();

    Livewire::test(FaqsManager::class)
        ->call('edit', $faq->id)
        ->set('answer', 'Yes, fresh every Friday.')
        ->set('questionFr', 'Vendez-vous des ignames ?')
        ->call('save');
    expect($faq->fresh()->answer)->toBe('Yes, fresh every Friday.')->and($faq->fresh()->question_fr)->toBe('Vendez-vous des ignames ?');

    $second = Faq::create(['question' => 'Another?', 'answer' => 'Yes.', 'sort_order' => 2]);
    Livewire::test(FaqsManager::class)->call('move', $second->id, -1);
    expect($second->fresh()->sort_order)->toBeLessThan($faq->fresh()->sort_order);

    Livewire::test(FaqsManager::class)->call('toggle', $faq->id);
    expect($faq->fresh()->is_listed)->toBeFalse();

    Livewire::test(FaqsManager::class)->call('confirmDelete', $faq->id)->call('delete');
    expect(Faq::find($faq->id))->toBeNull();
});

test('a question and answer are required', function () {
    Livewire::test(FaqsManager::class)
        ->call('create')
        ->call('save')
        ->assertHasErrors(['question', 'answer']);
});

test('French shoppers see the French version when there is one', function () {
    Faq::query()->delete();
    Faq::create(['question' => 'English Q?', 'answer' => 'English A.', 'question_fr' => 'Question FR ?', 'answer_fr' => 'Reponse FR.', 'sort_order' => 1]);

    app()->setLocale('fr');
    $this->withSession(['locale' => 'fr'])->get('/faqs')->assertOk()->assertSee('Question FR ?');
});
