<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use App\Services\Satusehat\SatusehatOrganizationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $this->authorize('manage-settings');

        $settings = Setting::pluck('value', 'key');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(UpdateSettingRequest $request)
    {
        $this->authorize('manage-settings');

        $validated = $request->validated();

        $validated['registration_enabled'] = $request->boolean(
            'registration_enabled'
        );

        DB::transaction(function () use ($validated) {
            $firstSetting = null;

            foreach ($validated as $key => $value) {
                $setting = Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => is_bool($value)
                            ? (int) $value
                            : $value,
                    ]
                );

                $firstSetting ??= $setting;
            }

            if ($firstSetting) {
                activity()
                    ->causedBy(Auth::user())
                    ->performedOn($firstSetting)
                    ->event('settings_updated')
                    ->log('Clinic settings updated.');
            }
        });

        return back()->with('success', 'Settings updated successfully.');
    }

    public function validateOrganization(SatusehatOrganizationService $service)
    {
        $this->authorize('manage-settings');

        $organization = $service->get();

        activity()
            ->causedBy(Auth::user())
            ->event('validated')
            ->log('SATUSEHAT organization credentials validated successfully.');

        return back()->with(
            'success',
            'Organization berhasil divalidasi: '
            . $organization['name']
        );
    }
}
