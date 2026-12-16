<?php

use App\Models\Consumer;
use App\Models\Import;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function csvUpload(string $name, string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

test('administrators can import consumers from CSV', function () {
    $admin = User::factory()->admin()->create();

    $csv = <<<'CSV'
account_no,name,consumer_type,location,contacts,reader_id,meter_id,is_registered,has_senior_discount,has_franchise_discount,payment_mode,is_active
IMP-001,"IMPORT, One",Residential,Brgy. One,09170000001,ZONE1,MTR-IMP-1,Y,N,N,Cash,Y
IMP-002,"IMPORT, Two",Commercial,Brgy. Two,09170000002,ZONE2,MTR-IMP-2,Y,N,Y,Cash,Y
CSV;

    $this->actingAs($admin)
        ->post('/imports', [
            'type' => Import::TYPE_CONSUMERS,
            'file' => csvUpload('consumers.csv', $csv),
        ])
        ->assertRedirect(route('imports.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('consumers', [
        'account_no' => 'IMP-001',
        'name' => 'IMPORT, One',
        'consumer_type' => Consumer::TYPE_RESIDENTIAL,
    ]);

    $this->assertDatabaseHas('consumers', [
        'account_no' => 'IMP-002',
        'consumer_type' => Consumer::TYPE_COMMERCIAL,
        'has_franchise_discount' => true,
    ]);

    $import = Import::query()->latest('id')->first();

    expect($import)->not->toBeNull()
        ->and($import->type)->toBe(Import::TYPE_CONSUMERS)
        ->and($import->imported)->toBe(2)
        ->and($import->user_id)->toBe($admin->id);
});

test('consumer imports skip existing accounts by default', function () {
    $admin = User::factory()->admin()->create();
    Consumer::factory()->create(['account_no' => 'IMP-010', 'name' => 'Old Name']);

    $csv = "account_no,name\nIMP-010,New Name\nIMP-011,Fresh Name\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => csvUpload('consumers.csv', $csv),
    ]);

    expect(Consumer::query()->where('account_no', 'IMP-010')->value('name'))->toBe('Old Name');

    $import = Import::query()->latest('id')->first();

    expect($import->imported)->toBe(1)
        ->and($import->skipped)->toBe(1);
});

test('consumer imports can update existing accounts when requested', function () {
    $admin = User::factory()->admin()->create();
    Consumer::factory()->create([
        'account_no' => 'IMP-020',
        'name' => 'Old Name',
        'has_franchise_discount' => true,
        'is_active' => false,
    ]);

    $csv = "account_no,name\nIMP-020,New Name\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => csvUpload('consumers.csv', $csv),
        'update_existing' => true,
    ]);

    $consumer = Consumer::query()->where('account_no', 'IMP-020')->first();

    expect($consumer->name)->toBe('New Name')
        ->and($consumer->has_franchise_discount)->toBeTrue()
        ->and($consumer->is_active)->toBeFalse();

    $import = Import::query()->latest('id')->first();

    expect($import->updated)->toBe(1)
        ->and($import->imported)->toBe(0);
});

test('consumer import reports invalid rows without stopping the file', function () {
    $admin = User::factory()->admin()->create();

    $csv = "account_no,name\nIMP-030,Valid Row\n,MISSING ACCOUNT\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => csvUpload('consumers.csv', $csv),
    ]);

    expect(Consumer::query()->where('account_no', 'IMP-030')->exists())->toBeTrue();

    $import = Import::query()->latest('id')->first();

    expect($import->imported)->toBe(1)
        ->and($import->errors)->toHaveCount(1);
});

test('administrators can upsert tariffs from CSV', function () {
    $admin = User::factory()->admin()->create();
    Tariff::factory()->create([
        'type' => Tariff::TYPE_RESIDENTIAL,
        'consume' => 5,
        'rate' => 100,
    ]);

    $csv = "consume,rate,bracket,is_shown\n5,250.50,2,Y\n6,275.25,2,N\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_TARIFFS,
        'tariff_type' => Tariff::TYPE_RESIDENTIAL,
        'file' => csvUpload('tariffs.csv', $csv),
    ]);

    expect((float) Tariff::query()->where('type', Tariff::TYPE_RESIDENTIAL)->where('consume', 5)->value('rate'))
        ->toBe(250.5);

    expect(Tariff::query()->where('type', Tariff::TYPE_RESIDENTIAL)->where('consume', 6)->exists())
        ->toBeTrue();

    $import = Import::query()->latest('id')->first();

    expect($import->type)->toBe(Import::TYPE_TARIFFS)
        ->and($import->imported)->toBe(1)
        ->and($import->updated)->toBe(1);
});

test('consumer imports tolerate a UTF-8 BOM in the header row', function () {
    $admin = User::factory()->admin()->create();

    $csv = "\xEF\xBB\xBFaccount_no,name\nBOM-001,Bom Header Row\n";

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => csvUpload('consumers.csv', $csv),
    ])->assertRedirect(route('imports.index'));

    $this->assertDatabaseHas('consumers', ['account_no' => 'BOM-001']);
});

test('administrators can import consumers from XLSX', function () {
    $admin = User::factory()->admin()->create();

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['account_no', 'name', 'consumer_type', 'location', 'reader_id', 'meter_id', 'is_registered', 'is_active'],
        ['XLSX-001', 'XLSX Import', 'Government', 'Brgy. Three', 'ZONE3', 'MTR-XLSX-1', 'Y', 'Y'],
    ], null, 'A1');

    $path = tempnam(sys_get_temp_dir(), 'mawadi').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    try {
        $this->actingAs($admin)->post('/imports', [
            'type' => Import::TYPE_CONSUMERS,
            'file' => new UploadedFile(
                $path,
                'consumers.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            ),
        ])->assertRedirect(route('imports.index'));

        $this->assertDatabaseHas('consumers', [
            'account_no' => 'XLSX-001',
            'consumer_type' => Consumer::TYPE_GOVERNMENT,
            'reader_id' => 'ZONE3',
        ]);
    } finally {
        @unlink($path);
    }
});

test('cashiers cannot access imports', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get('/imports')->assertForbidden();
    $this->actingAs($cashier)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => csvUpload('consumers.csv', "account_no,name\nIMP-040,Cashier\n"),
    ])->assertForbidden();
});

test('import templates can be downloaded', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/imports/template/consumers');

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment');

    $this->actingAs($admin)
        ->get('/imports/template/nope')
        ->assertNotFound();
});

test('imports require a supported file type', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/imports', [
        'type' => Import::TYPE_CONSUMERS,
        'file' => UploadedFile::fake()->create('consumers.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors('file');
});
