<?php

use App\Models\Chapter;
use App\Models\District;

it('generates the district code from the name when it is left blank', function () {
    $this->actingAs(staff())->post(route('districts.store'), ['name' => 'District I', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect(District::query()->sole()->code)->toBe('DISTRICT-I');
});

it('adds a suffix when the generated code is already taken', function () {
    District::factory()->create(['code' => 'DISTRICT-I']);

    $this->actingAs(staff())->post(route('districts.store'), [
        'name' => 'District I', 'code' => 'DISTRICT-I', 'code_generated' => '1', 'is_active' => '1',
    ])->assertSessionHasNoErrors();

    expect(District::query()->latest('id')->value('code'))->toBe('DISTRICT-I-2');
});

it('keeps a code typed by hand and rejects it when taken', function () {
    $admin = staff();

    $this->actingAs($admin)->post(route('districts.store'), ['name' => 'District I', 'code' => 'd1', 'is_active' => '1'])
        ->assertSessionHasNoErrors();
    expect(District::query()->sole()->code)->toBe('D1');

    $this->actingAs($admin)->post(route('districts.store'), ['name' => 'District II', 'code' => 'D1', 'is_active' => '1'])
        ->assertSessionHasErrors('code');
});

it('builds codes that fit the column and use only letters, digits, and dashes', function (string $name, string $code) {
    expect(District::codeFromName($name))->toBe($code);
})->with([
    ['District I', 'DISTRICT-I'],
    ['  Sorsogon Eagles District  ', 'SORSOGON-EAGLES-DIST'],
    ['Distrito ñ Norte', 'DISTRITO-N-NORTE'],
    ['!!!', 'DISTRICT'],
]);

it('generates a club code from the name when it is left blank', function () {
    $district = District::factory()->create();

    $this->actingAs(staff())->post(route('chapters.store'), [
        'district_id' => $district->id, 'name' => 'Sorsogon Eagles Club', 'is_active' => '1',
    ])->assertSessionHasNoErrors();

    expect(Chapter::query()->sole()->code)->toBe('SORSOGON-EAGLES-CLUB');
});

it('regenerates an auto-filled club code when the club is renamed', function () {
    $chapter = Chapter::factory()->create(['code' => 'ALPHA']);

    $this->actingAs(staff())->put(route('chapters.update', $chapter), [
        'district_id' => $chapter->district_id, 'name' => 'Bulan Eagles Club', 'code' => '', 'is_active' => '1',
    ])->assertSessionHasNoErrors();

    expect($chapter->fresh()->code)->toBe('BULAN-EAGLES-CLUB');
});
