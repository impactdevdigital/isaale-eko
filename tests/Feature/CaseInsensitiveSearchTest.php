<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Support\Facades\File;

/*
 * The live site runs PostgreSQL, where a plain LIKE is case-sensitive: a shopper or staff member
 * typing "plantain" would not find "Plantain". Local MySQL and the test database hide this, so
 * these tests guard it. Use whereLike()/orWhereLike(), which become ILIKE on Postgres.
 */
it('never uses a case-sensitive LIKE in the app', function () {
    $offenders = collect(File::allFiles(app_path()))
        ->reject(fn ($f) => str_contains($f->getPathname(), DIRECTORY_SEPARATOR.'Console'.DIRECTORY_SEPARATOR))
        ->filter(fn ($f) => preg_match("/'like'/i", File::get($f->getPathname())))
        ->map(fn ($f) => $f->getRelativePathname())->values()->all();

    expect($offenders)->toBe([]);
});

it('turns whereLike into ILIKE on Postgres', function () {
    $connection = Mockery::mock(Connection::class)->shouldIgnoreMissing();
    $query = new Builder($connection, new PostgresGrammar($connection));

    expect($query->from('product_variations')->whereLike('name', '%plantain%')->toSql())->toContain('ilike');
});

it('finds ingredients whatever the capitals typed', function () {
    App\Models\Ingredient::create(['name' => 'Ripe Plantain', 'slug' => 'ripe-plantain', 'status' => 'active']);

    expect(app(App\Services\Kitchen\IngredientSearch::class)->find('PLANTAIN')->pluck('name')->all())->toContain('Ripe Plantain')
        ->and(app(App\Services\Kitchen\IngredientSearch::class)->find('plantain')->pluck('name')->all())->toContain('Ripe Plantain');
});
