<?php

namespace Tests\Support\Satusehat;

use App\Models\Doctor;
use App\Models\Icd10Code;
use App\Models\MedicalRecord;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\Satusehat\EncounterBundleService;
use App\Services\Satusehat\SatusehatBundleService;
use App\Services\Satusehat\SatusehatService;
use Database\Seeders\RolePermissionSeeder;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;

trait SatusehatBundleTestSupport
{
    protected function setUpBundleTestScenario(): void
    {
        $this->seed(RolePermissionSeeder::class);

        Setting::updateOrCreate(
            ['key' => 'satusehat_organization_id'],
            ['value' => 'ORG-TEST-001']
        );

        $user = User::factory()->create();
        $user->assignRole('doctor');

        $this->polyclinic = Polyclinic::factory()->create([
            'is_active' => true,
            'satusehat_location_id' => 'LOCATION-TEST-001',
        ]);

        $this->doctor = Doctor::create([
            'user_id' => $user->id,
            'polyclinic_id' => $this->polyclinic->id,
            'doctor_code' => 'DOC-BUNDLE-001',
            'nik' => '3301010101010001',
            'satusehat_practitioner_id' => 'PRACTITIONER-BUNDLE-001',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'medical_record_number' => 'RM-BUNDLE-001',
            'name' => 'Bundle Test Patient',
            'gender' => 'male',
            'satusehat_patient_id' => 'PATIENT-BUNDLE-001',
            'is_active' => true,
        ]);

        $this->registration = Registration::create([
            'registration_number' => 'REG-BUNDLE-001',
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'polyclinic_id' => $this->polyclinic->id,
            'registration_date' => now()->subHours(2),
            'status' => 'completed',
            'satusehat_encounter_id' => 'ENCOUNTER-BUNDLE-001',
        ]);

        $this->medicalRecord = MedicalRecord::create([
            'registration_id' => $this->registration->id,
            'chief_complaint' => 'Fever',
            'diagnosis' => 'Fever',
            'examined_at' => now(),
        ]);

        $this->primaryDiagnosis = Icd10Code::create([
            'code' => 'R50.9',
            'name' => 'Fever, unspecified',
            'is_active' => true,
        ]);

        $this->secondaryDiagnosis = Icd10Code::create([
            'code' => 'R51.9',
            'name' => 'Headache, unspecified',
            'is_active' => true,
        ]);

        $this->medicalRecord->icd10Codes()->attach([
            $this->primaryDiagnosis->id => [
                'diagnosis_type' => 'primary',
            ],
            $this->secondaryDiagnosis->id => [
                'diagnosis_type' => 'secondary',
            ],
        ]);

        $this->medicalRecord->load('icd10Codes');

        $this->primaryDiagnosisPivotId = (string) $this->medicalRecord
            ->icd10Codes
            ->firstWhere('id', $this->primaryDiagnosis->id)
            ->pivot
            ->id;

        $this->secondaryDiagnosisPivotId = (string) $this->medicalRecord
            ->icd10Codes
            ->firstWhere('id', $this->secondaryDiagnosis->id)
            ->pivot
            ->id;

        $this->prescription = Prescription::create([
            'medical_record_id' => $this->medicalRecord->id,
            'notes' => 'Test prescription',
        ]);

        $this->medicationOne = Medication::create([
            'code' => 'MED-BUNDLE-001',
            'name' => 'Paracetamol',
            'unit' => 'tablet',
            'price' => 1000,
            'is_active' => true,
            'kfa_code' => 'KFA-TEST-001',
            'kfa_display' => 'Paracetamol',
        ]);

        $this->medicationTwo = Medication::create([
            'code' => 'MED-BUNDLE-002',
            'name' => 'Ibuprofen',
            'unit' => 'tablet',
            'price' => 2000,
            'is_active' => true,
            'kfa_code' => 'KFA-TEST-002',
            'kfa_display' => 'Ibuprofen',
        ]);

        $this->itemOne = PrescriptionItem::create([
            'prescription_id' => $this->prescription->id,
            'medication_id' => $this->medicationOne->id,
            'dosage' => '500 mg',
            'frequency' => '3 times daily',
            'duration' => '3 days',
            'quantity' => 9,
        ]);

        $this->itemTwo = PrescriptionItem::create([
            'prescription_id' => $this->prescription->id,
            'medication_id' => $this->medicationTwo->id,
            'dosage' => '200 mg',
            'frequency' => '2 times daily',
            'duration' => '3 days',
            'quantity' => 6,
        ]);

        $this->bundleBuilder = \Mockery::mock(
            EncounterBundleService::class
        );

        $this->api = \Mockery::mock(SatusehatService::class);

        $this->api->shouldReceive('get')
            ->zeroOrMoreTimes()
            ->withAnyArgs()
            ->andReturn($this->bundleHttpResponse(200, [
                'resourceType' => 'Bundle',
                'type' => 'searchset',
                'total' => 0,
                'entry' => [],
            ]))
            ->byDefault();

        $this->service = new SatusehatBundleService(
            $this->api,
            $this->bundleBuilder,
        );
    }

    protected function bundleHttpResponse(
        int $status,
        array $body
    ): Response {
        return new Response(
            new PsrResponse(
                $status,
                ['Content-Type' => 'application/json'],
                json_encode($body)
            )
        );
    }

    protected function bundleTestPayload(array $entries): array
    {
        return [
            'resourceType' => 'Bundle',
            'type' => 'transaction-response',
            'entry' => $entries,
        ];
    }

    protected function bundleResponseEntry(
        string $type,
        string $id
    ): array {
        return [
            'response' => [
                'status' => '201 Created',
                'location' => "{$type}/{$id}/_history/1",
            ],
        ];
    }
}
