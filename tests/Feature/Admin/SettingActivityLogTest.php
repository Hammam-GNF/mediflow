<?php

use App\Models\User;
use App\Services\Satusehat\SatusehatOrganizationService;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->cashier = User::factory()->create();
    $this->cashier->assignRole('cashier');
});

function validSettingPayload(): array
{
    return [
        'app_name' => 'MediFlow Clinic',
        'app_description' => 'Clinic management system',
        'company_email' => 'clinic@example.test',
        'company_phone' => '081234567890',
        'company_address' => 'Jakarta',
        'pagination_per_page' => 10,
        'registration_enabled' => true,
        'satusehat_environment' => 'sandbox',
        'satusehat_organization_id' => 'ORG-TEST-001',
        'satusehat_client_key' => 'SENSITIVE-CLIENT-KEY',
        'satusehat_client_secret' => 'SENSITIVE-CLIENT-SECRET',
    ];
}

test('admin can update settings and activity is recorded once', function () {
    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), validSettingPayload())
        ->assertSessionHas('success');

    $this->assertDatabaseHas('settings', [
        'key' => 'app_name',
        'value' => 'MediFlow Clinic',
    ]);

    $this->assertDatabaseHas('settings', [
        'key' => 'registration_enabled',
        'value' => '1',
    ]);

    $activities = Activity::query()
        ->where('event', 'settings_updated')
        ->get();

    expect($activities)->toHaveCount(1)
        ->and($activities->first()->causer_id)
        ->toBe($this->admin->id)
        ->and($activities->first()->description)
        ->toBe('Clinic settings updated.');
});

test('settings activity does not expose configuration values or credentials', function () {
    $payload = validSettingPayload();

    $this->actingAs($this->admin)
        ->put(route('admin.settings.update'), $payload)
        ->assertSessionHas('success');

    $activity = Activity::query()
        ->where('event', 'settings_updated')
        ->firstOrFail();

    $loggedContent = $activity->description
        . json_encode($activity->properties);

    expect($loggedContent)
        ->not->toContain('SENSITIVE-CLIENT-KEY')
        ->not->toContain('SENSITIVE-CLIENT-SECRET')
        ->not->toContain('ORG-TEST-001')
        ->not->toContain('MediFlow Clinic');
});

test('admin can validate SATUSEHAT organization without logging organization name', function () {
    $organizationName = 'Sensitive Clinic Organization';

    $service = Mockery::mock(SatusehatOrganizationService::class);

    $service->shouldReceive('get')
        ->once()
        ->andReturn([
            'name' => $organizationName,
            'id' => 'ORG-TEST-001',
        ]);

    $this->app->instance(SatusehatOrganizationService::class, $service);

    $this->actingAs($this->admin)
        ->post(route('admin.settings.validate-organization'))
        ->assertSessionHas('success')
        ->assertSessionHas(
            'success',
            "Organization berhasil divalidasi: {$organizationName}"
        );

    $activity = Activity::query()
        ->where('event', 'validated')
        ->firstOrFail();

    expect($activity->causer_id)->toBe($this->admin->id)
        ->and($activity->description)
        ->toBe('SATUSEHAT organization credentials validated successfully.')
        ->not->toContain($organizationName);
});

test('SATUSEHAT validation activity does not contain organization credentials', function () {
    $service = Mockery::mock(SatusehatOrganizationService::class);

    $service->shouldReceive('get')
        ->once()
        ->andReturn([
            'name' => 'Private Organization',
            'id' => 'PRIVATE-ORG-ID',
        ]);

    $this->app->instance(SatusehatOrganizationService::class, $service);

    $this->actingAs($this->admin)
        ->post(route('admin.settings.validate-organization'));

    $activity = Activity::query()
        ->where('event', 'validated')
        ->firstOrFail();

    $loggedContent = $activity->description
        . json_encode($activity->properties);

    expect($loggedContent)
        ->not->toContain('Private Organization')
        ->not->toContain('PRIVATE-ORG-ID');
});

test('cashier cannot update settings', function () {
    $this->actingAs($this->cashier)
        ->put(route('admin.settings.update'), validSettingPayload())
        ->assertForbidden();

    $this->assertDatabaseCount('settings', 0);

    $this->assertDatabaseMissing('activity_log', [
        'event' => 'settings_updated',
    ]);
});
