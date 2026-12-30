<?php

use App\Models\Icd10Code;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->doctor = User::factory()->create();
    $this->doctor->assignRole('doctor');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

test('doctor can search active ICD-10 codes by code', function () {
    $code = Icd10Code::create([
        'code' => 'R50.9',
        'name' => 'Fever, unspecified',
        'is_active' => true,
    ]);

    $this->actingAs($this->doctor)
        ->getJson(route('doctor.icd10.search', ['q' => 'R50']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $code->id)
        ->assertJsonPath('0.code', 'R50.9')
        ->assertJsonPath('0.name', 'Fever, unspecified');
});

test('doctor can search active ICD-10 codes by name', function () {
    $code = Icd10Code::create([
        'code' => 'R50.9',
        'name' => 'Fever, unspecified',
        'is_active' => true,
    ]);

    $this->actingAs($this->doctor)
        ->getJson(route('doctor.icd10.search', ['q' => 'Fever']))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $code->id);
});

test('ICD-10 search excludes inactive codes', function () {
    Icd10Code::create([
        'code' => 'R50.9',
        'name' => 'Fever, unspecified',
        'is_active' => false,
    ]);

    $this->actingAs($this->doctor)
        ->getJson(route('doctor.icd10.search', ['q' => 'Fever']))
        ->assertOk()
        ->assertExactJson([]);
});

test('ICD-10 search returns empty results for empty or whitespace-only terms', function () {
    foreach (['', '   '] as $term) {
        $this->actingAs($this->doctor)
            ->getJson(route('doctor.icd10.search', ['q' => $term]))
            ->assertOk()
            ->assertExactJson([]);
    }
});

test('ICD-10 search rejects terms shorter than two characters', function () {
    $this->actingAs($this->doctor)
        ->getJson(route('doctor.icd10.search', ['q' => 'R']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});

test('ICD-10 search limits results to twenty records', function () {
    foreach (range(1, 25) as $number) {
        Icd10Code::create([
            'code' => 'TEST-' . str_pad($number, 3, '0', STR_PAD_LEFT),
            'name' => 'Test diagnosis ' . $number,
            'is_active' => true,
        ]);
    }

    $this->actingAs($this->doctor)
        ->getJson(route('doctor.icd10.search', ['q' => 'Test']))
        ->assertOk()
        ->assertJsonCount(20);
});

test('admin cannot access doctor ICD-10 search endpoint', function () {
    $this->actingAs($this->admin)
        ->getJson(route('doctor.icd10.search', ['q' => 'Fever']))
        ->assertForbidden();
});

test('guest cannot access doctor ICD-10 search endpoint', function () {
    $this->getJson(route('doctor.icd10.search', ['q' => 'Fever']))
        ->assertUnauthorized();
});
