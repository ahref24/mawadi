<?php

use App\Models\Billing;
use App\Models\Consumer;
use App\Models\Import;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function readingCsv(string $name, string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function importFixture(): array
{
    $consumer = Consumer::factory()->create(['account_no' => 'READ-001']);
    Tariff::factory()->create([
        'type' => Tariff::TYPE_RESIDENTIAL,
        'consume' => 10,
        'rate' => 220,
    ]);
    $billing = Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => 'READ-001',
        'prev_reading' => 100,
    ]);

    return [$consumer, $billing];
}

test('administrators can import readings from csv', function () {
    $admin = User::factory()->admin()->create();
    [$consumer, $billing] = importFixture();

    $csv = "account_no,reading_date,reading,due_date\nREAD-001,2026-12-15,110,2026-12-25\n";

    $this->actingAs($admin)
        ->post('/imports', [
            'type' => Import::TYPE_READINGS,
            'file' => readingCsv('readings.csv', $csv),
        ])
        ->assertRedirect(route('imports.index'))
        ->assertSessionHas('success');

    expect($billing->refresh()->status)->toBe(Billing::STATUS_PENDING)
        ->and((float) $billing->consume)->toBe(10.0)
        ->and((float) $billing->rate)->toBe(220.0);

    $next = Billing::query()
        ->where('consumer_id', $consumer->id)
        ->where('status', Billing::STATUS_OPEN)
        ->first();

    expect($next)->not->toBeNull()
        ->and((float) $next->prev_reading)->toBe(110.0);

    $import = Import::query()->latest('id')->first();

    expect($import->type)->toBe(Import::TYPE_READINGS)
        ->and($import->imported)->toBe(1);
});

test('reading imports report rows without an open cycle', function () {
    $admin = User::factory()->admin()->create();

    $csv = "account_no,reading_date,reading\nMISSING-001,2026-12-15,110\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_READINGS,
        'file' => readingCsv('readings.csv', $csv),
    ]);

    $import = Import::query()->latest('id')->first();

    expect($import->imported)->toBe(0)
        ->and($import->errors)->toHaveCount(1);
});

test('reading imports refuse duplicate open cycles', function () {
    $admin = User::factory()->admin()->create();
    [$consumer, $billing] = importFixture();
    Billing::factory()->create([
        'consumer_id' => $consumer->id,
        'account_no' => 'READ-001',
        'prev_reading' => 100,
    ]);

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_READINGS,
        'file' => readingCsv(
            'readings.csv',
            "account_no,reading_date,reading\nREAD-001,2026-12-15,110\n",
        ),
    ]);

    $import = Import::query()->latest('id')->first();

    expect($billing->refresh()->status)->toBe(Billing::STATUS_OPEN)
        ->and($import->imported)->toBe(0)
        ->and($import->skipped)->toBe(1)
        ->and($import->errors)->toHaveCount(1);
});

test('reading template can be downloaded', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/imports/template/readings');

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment');
});
