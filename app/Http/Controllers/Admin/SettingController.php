<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use App\Services\Satusehat\SatusehatOrganizationService;
use Illuminate\Support\Facades\Auth;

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

        // Handle Checkbox
        $validated['registration_enabled'] = $request->boolean(
            'registration_enabled'
        );

        foreach ($validated as $key => $value) {

            Setting::updateOrCreate(
                [
                    'key' => $key,
                ],
                [
                    'value' => is_bool($value)
                        ? (int) $value
                        : $value,
                ]
            );
        }

        return back()->with('success', 'Settings updated successfully.');
    }

    public function validateOrganization(SatusehatOrganizationService $service)
    {
        $this->authorize('manage-settings');

        $organization = $service->get();

        activity()
            ->causedBy(Auth::user())
            ->event('validated')
            ->log(
                'SATUSEHAT organization validated: '
                . $organization['name']
            );

        return back()->with(
            'success',
            'Organization berhasil divalidasi: '
            . $organization['name']
        );
    }
}
