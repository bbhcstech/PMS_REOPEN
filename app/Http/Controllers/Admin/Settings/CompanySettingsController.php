<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\CompanyContext;
use App\Services\OfficeGeofence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class CompanySettingsController extends Controller
{
    // Show company settings page
    public function index()
    {
        OfficeGeofence::ensureCompanySettingsSchema();

        $company = CompanySetting::first();
        $currentCompany = app(CompanyContext::class)->current();

        if (!$company) {
            $company = new CompanySetting();
        }

        // Fallback logo and details from central Company if tenant settings are empty
        if (empty($company->company_logo) && !empty($currentCompany?->logo)) {
            $company->company_logo = $currentCompany->logo;
        }
        if (empty($company->company_name) && !empty($currentCompany?->name)) {
            $company->company_name = $currentCompany->name;
        }
        if (empty($company->company_email) && !empty($currentCompany?->email)) {
            $company->company_email = $currentCompany->email;
        }
        if (empty($company->company_phone) && !empty($currentCompany?->phone)) {
            $company->company_phone = $currentCompany->phone;
        }
        if (empty($company->company_website) && !empty($currentCompany?->website)) {
            $company->company_website = $currentCompany->website;
        }
        if (empty($company->company_location) && !empty($currentCompany?->address)) {
            $company->company_location = $currentCompany->address;
        }

        $countryMap = \App\Support\CountryPhone::formMap();

        // Parse existing phone into country code and number (default India +91)
        $selectedCountryCode = '+91';
        $selectedCountry = 'India';
        $phoneDigits = $company->company_phone ?? '';

        if (!empty($phoneDigits)) {
            $matched = false;
            // Match longest dial codes first to avoid false prefixes (e.g. +971 vs +9)
            $sortedCodes = [];
            foreach ($countryMap as $cName => $meta) {
                $sortedCodes[$meta['dial_code']] = strlen($meta['dial_code']);
            }
            arsort($sortedCodes);

            foreach ($sortedCodes as $dCode => $len) {
                if (str_starts_with($phoneDigits, $dCode)) {
                    $selectedCountryCode = $dCode;
                    $phoneDigits = trim(substr($phoneDigits, strlen($dCode)));
                    $matchedMeta = \App\Support\CountryPhone::findByDialCode($dCode);
                    if ($matchedMeta) {
                        $selectedCountry = $matchedMeta['name'];
                    }
                    $matched = true;
                    break;
                }
            }

            if (!$matched && preg_match('/^(\+\d{1,4})\s*(.*)$/', $phoneDigits, $matches)) {
                $selectedCountryCode = $matches[1];
                $phoneDigits = trim($matches[2]);
                $matchedMeta = \App\Support\CountryPhone::findByDialCode($matches[1]);
                if ($matchedMeta) {
                    $selectedCountry = $matchedMeta['name'];
                }
            }
        }

        return view('admin.settings.company', compact('company', 'countryMap', 'selectedCountryCode', 'selectedCountry', 'phoneDigits'));
    }

    public function geocode(Request $request)
    {
        $userRole = auth()->user()?->role;
        if (! in_array($userRole, ['admin', 'superadmin', 'super_admin'])) {
            return response()->json(['found' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'address' => 'required|string|max:255',
        ]);

        $result = OfficeGeofence::geocodeAddress($validated['address']);
        if (! $result) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'lat' => $result['lat'],
            'lng' => $result['lng'],
            'matched_address' => $result['matched_address'],
            'source' => $result['source'],
        ]);
    }

    // Store or update company settings
    public function store(Request $request)
    {
        $userRole = auth()->user()?->role;
        if (!in_array($userRole, ['admin', 'superadmin', 'super_admin'])) {
            abort(403, 'Unauthorized. Only administrators can update company settings.');
        }

        OfficeGeofence::ensureCompanySettingsSchema();

        // Normalize country code and name
        if ($request->filled('company_country_code') || $request->filled('company_country_name')) {
            $countryIdentifier = $request->input('company_country_name') ?: $request->input('company_country_code');
            $cRules = \App\Support\CountryPhone::getDigitRules($countryIdentifier);
            $request->merge([
                'company_country_code' => $cRules['dial_code'],
                'company_country_name' => $cRules['name'],
            ]);
        } else {
            $request->merge([
                'company_country_code' => '+91',
                'company_country_name' => 'India',
            ]);
        }

        // Normalize website if provided without scheme
        if ($request->filled('company_website')) {
            $website = trim($request->input('company_website'));
            if (!preg_match('/^https?:\/\//i', $website)) {
                $website = 'https://' . $website;
                $request->merge(['company_website' => $website]);
            }
        }

        // Assemble phone if submitted via split country code + number
        if ($request->filled('company_country_code') && $request->filled('company_phone_number')) {
            $countryCode = trim($request->input('company_country_code'));
            $phoneNumber = trim($request->input('company_phone_number'));
            $cleanNumber = preg_replace('/[^\d\s\-()]/', '', $phoneNumber);
            $fullPhone = $countryCode . ' ' . $cleanNumber;
            $request->merge([
                'company_phone' => $fullPhone,
                'company_phone_number' => $cleanNumber,
            ]);
        } elseif ($request->filled('company_phone') && !$request->filled('company_phone_number')) {
            $phone = trim($request->input('company_phone'));
            if (preg_match('/^(\+\d{1,4})\s*(.*)$/', $phone, $m)) {
                $request->merge([
                    'company_country_code' => $m[1],
                    'company_phone_number' => $m[2],
                ]);
            } else {
                $cleanPhone = preg_replace('/[^\d\s\-()]/', '', $phone);
                $request->merge([
                    'company_country_code' => '+91',
                    'company_phone_number' => $cleanPhone,
                    'company_phone' => '+91 ' . $cleanPhone,
                ]);
            }
        }

        $validated = $request->validate([
            'company_name'         => 'required|string|max:255',
            'company_email'        => [
                'required',
                'string',
                'email',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
                'max:255'
            ],
            'company_country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/'],
            'company_phone_number' => ['required', 'string', 'regex:/^[0-9\s\-()]+$/'],
            'company_phone'        => ['required', 'string', 'max:35'],
            'company_website'      => [
                'nullable',
                'string',
                'url',
                'regex:/^(https?:\/\/)?([a-zA-Z0-9]([a-zA-Z0-9-]*[a-zA-Z0-9])?\.)+[a-zA-Z]{2,}(\/.*)?$/i',
                'max:255'
            ],
            'company_location'     => 'nullable|string|max:255',
            'company_latitude'     => 'nullable|numeric|between:-90,90',
            'company_longitude'    => 'nullable|numeric|between:-180,180',
            'company_logo'         => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:3072',
        ], [
            'company_name.required'         => 'Company name is required.',
            'company_email.required'        => 'Company email is required.',
            'company_email.email'           => 'Please enter a valid email address.',
            'company_email.regex'           => 'Please enter a valid email address with a valid domain (e.g. info@company.com).',
            'company_country_code.required' => 'Please select a country code.',
            'company_country_code.regex'    => 'Invalid country code format.',
            'company_phone_number.required' => 'Company phone number is required.',
            'company_phone_number.regex'    => 'Phone number contains invalid characters.',
            'company_phone.required'        => 'Company phone is required.',
            'company_website.url'           => 'Please enter a valid website URL (e.g. https://example.com).',
            'company_website.regex'         => 'Please enter a valid website domain URL (e.g. https://example.com).',
            'company_latitude.numeric'      => 'Office latitude must be a valid decimal coordinate.',
            'company_latitude.between'      => 'Office latitude must be between -90 and 90.',
            'company_longitude.numeric'     => 'Office longitude must be a valid decimal coordinate.',
            'company_longitude.between'     => 'Office longitude must be between -180 and 180.',
            'company_logo.image'            => 'Uploaded logo must be an image file.',
            'company_logo.mimes'            => 'Allowed logo formats: PNG, JPG, JPEG, GIF, SVG, WEBP.',
            'company_logo.max'              => 'Company logo size must not exceed 3MB.',
        ]);

        $hasLat = isset($validated['company_latitude']) && $validated['company_latitude'] !== '' && $validated['company_latitude'] !== null;
        $hasLng = isset($validated['company_longitude']) && $validated['company_longitude'] !== '' && $validated['company_longitude'] !== null;
        if ($hasLat xor $hasLng) {
            return back()->withInput()->withErrors([
                $hasLat ? 'company_longitude' : 'company_latitude' => 'Both office latitude and longitude must be provided together.',
            ]);
        }
        if (! $hasLat && ! $hasLng && ! empty(trim((string) ($validated['company_location'] ?? '')))) {
            if ($geocoded = OfficeGeofence::geocodeAddress($validated['company_location'])) {
                $validated['company_latitude'] = $geocoded['lat'];
                $validated['company_longitude'] = $geocoded['lng'];
                $hasLat = true;
                $hasLng = true;
            }
        }
        $validated['company_latitude'] = $hasLat ? round((float) $validated['company_latitude'], 7) : null;
        $validated['company_longitude'] = $hasLng ? round((float) $validated['company_longitude'], 7) : null;

        // Country-specific phone digit validation
        $countryLookup = $request->input('company_country_name') ?: $validated['company_country_code'];
        $countryRules = \App\Support\CountryPhone::getDigitRules($countryLookup);
        $minDigits = $countryRules['min_digits'] ?? 10;
        $maxDigits = $countryRules['max_digits'] ?? 10;
        $countryName = $countryRules['name'] ?? 'India';
        $dialCode = $countryRules['dial_code'] ?? $validated['company_country_code'];

        $digitsOnly = preg_replace('/\D/', '', (string) $validated['company_phone_number']);
        $digitCount = strlen($digitsOnly);

        if ($digitCount === 0 || $digitsOnly === str_repeat('0', $digitCount)) {
            return back()->withInput()->withErrors([
                'company_phone_number' => "Please enter a valid phone number for {$countryName} ({$dialCode}).",
            ]);
        }

        if ($digitCount < $minDigits || $digitCount > $maxDigits) {
            $expectedText = ($minDigits === $maxDigits)
                ? "must be exactly {$minDigits} digits"
                : "must be between {$minDigits} and {$maxDigits} digits";

            return back()->withInput()->withErrors([
                'company_phone_number' => "Phone number for {$countryName} ({$dialCode}) {$expectedText}. You entered {$digitCount} digits.",
            ]);
        }

        // Store cleanly formatted phone
        $validated['company_phone'] = $dialCode . ' ' . $digitsOnly;

        $company = CompanySetting::first() ?? new CompanySetting();

        if ($request->hasFile('company_logo')) {
            // Delete existing logo file if present
            if ($company->company_logo && File::exists(public_path($company->company_logo))) {
                File::delete(public_path($company->company_logo));
            }

            $file = $request->file('company_logo');
            $filename = 'company_logo_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/company-logo');
            
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0755, true);
            }

            $file->move($destinationPath, $filename);
            $validated['company_logo'] = 'uploads/company-logo/' . $filename;
        } else {
            // Preserve existing logo if no new file uploaded
            if (!empty($company->company_logo)) {
                $validated['company_logo'] = $company->company_logo;
            }
        }

        // Save tenant CompanySetting record
        $company->fill($validated);
        $company->save();

        // Sync with central Company model so header, sidebar, and dashboards retain logo across reloads
        $currentCompany = app(CompanyContext::class)->current();
        if ($currentCompany) {
            $centralUpdate = [
                'name'    => $validated['company_name'],
                'email'   => $validated['company_email'],
                'phone'   => $validated['company_phone'],
                'website' => $validated['company_website'] ?? null,
                'address' => $validated['company_location'] ?? null,
            ];
            if (isset($validated['company_logo'])) {
                $centralUpdate['logo'] = $validated['company_logo'];
            }
            $currentCompany->update($centralUpdate);
        }

        // Broadcast notification to Admin, HR, Manager, and Employees
        \App\Services\SystemNotificationService::notifyAllRoles(
            'Company Profile Updated',
            'Company profile and contact details have been updated by ' . (auth()->user()?->name ?? 'Admin') . '.',
            route('settings.company'),
            [
                'type' => 'setting_update',
                'setting_module' => 'company-profile',
                'icon' => 'fa-building',
                'color' => 'success',
            ]
        );

        // Dispatch automatic notification to Super Admin Alert & Notification Center
        try {
            if (class_exists(\App\Models\Central\CentralNotification::class)) {
                $companyId = $currentCompany?->id ?: (session('current_company_id') ?: auth()->user()?->company_id);
                $companyName = $validated['company_name'] ?? ($currentCompany?->name ?? 'Tenant Company');
                $updaterName = auth()->user()?->name ?? 'Company Administrator';

                \App\Models\Central\CentralNotification::createNotification([
                    'company_id'        => $companyId,
                    'type'              => 'company_profile_updated',
                    'title'             => 'Tenant Company Profile Updated: ' . $companyName,
                    'message'           => "Tenant company '{$companyName}' updated their company details (Name: {$companyName}, Email: {$validated['company_email']}, Phone: {$validated['company_phone']}) by {$updaterName}.",
                    'severity'          => 'info',
                    'related_module'    => 'company_profile',
                    'related_record_id' => $companyId,
                    'action_url'        => $companyId ? (route('super-admin.companies.show', $companyId) ?? route('super-admin.companies.index')) : route('super-admin.companies.index'),
                    'target_audience'   => 'super_admin',
                    'is_read'           => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Super Admin central notification for company profile update: ' . $e->getMessage());
        }

        return back()->with('success', 'Company settings updated successfully');
    }

    public function destroy()
    {
        $userRole = auth()->user()?->role;
        if (!in_array($userRole, ['admin', 'superadmin', 'super_admin'])) {
            abort(403, 'Unauthorized. Only administrators can reset company settings.');
        }

        OfficeGeofence::ensureCompanySettingsSchema();

        $company = CompanySetting::first();
        if ($company && $company->company_logo && File::exists(public_path($company->company_logo))) {
            File::delete(public_path($company->company_logo));
        }

        // Also delete central Company logo if set
        $currentCompany = app(CompanyContext::class)->current();
        if ($currentCompany && $currentCompany->logo && File::exists(public_path($currentCompany->logo))) {
            File::delete(public_path($currentCompany->logo));
        }

        // Reset central Company details so they don't re-populate stale data on reload
        if ($currentCompany) {
            $currentCompany->update([
                'logo'    => null,
                'phone'   => null,
                'website' => null,
                'address' => null,
            ]);
        }

        // Reset tenant CompanySetting with clean defaults
        if (!$company) {
            $company = new CompanySetting();
        }
        $company->company_name = 'Your Company Name';
        $company->company_email = auth()->user()?->email ?? 'admin@company.com';
        $company->company_phone = null;
        $company->company_website = null;
        $company->company_location = null;
        $company->company_latitude = null;
        $company->company_longitude = null;
        $company->company_logo = null;
        $company->save();

        // Broadcast notification to Admin, HR, Manager, and Employees
        try {
            \App\Services\SystemNotificationService::notifyAllRoles(
                'Company Profile Reset',
                'Company profile settings have been reset by ' . (auth()->user()?->name ?? 'Admin') . '.',
                route('settings.company'),
                [
                    'type' => 'setting_update',
                    'setting_module' => 'company-profile',
                    'icon' => 'fa-rotate-left',
                    'color' => 'warning',
                ]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('System notification failed on reset: ' . $e->getMessage());
        }

        // Dispatch automatic notification to Super Admin Alert & Notification Center
        try {
            if (class_exists(\App\Models\Central\CentralNotification::class)) {
                $companyId = $currentCompany?->id ?: (session('current_company_id') ?: auth()->user()?->company_id);
                $companyName = $currentCompany?->name ?? 'Tenant Company';
                $updaterName = auth()->user()?->name ?? 'Company Administrator';

                \App\Models\Central\CentralNotification::createNotification([
                    'company_id'        => $companyId,
                    'type'              => 'company_profile_reset',
                    'title'             => 'Tenant Company Profile Reset: ' . $companyName,
                    'message'           => "Tenant company '{$companyName}' profile and logo settings were reset by {$updaterName}.",
                    'severity'          => 'warning',
                    'related_module'    => 'company_profile',
                    'related_record_id' => $companyId,
                    'action_url'        => $companyId ? (route('super-admin.companies.show', $companyId) ?? route('super-admin.companies.index')) : route('super-admin.companies.index'),
                    'target_audience'   => 'super_admin',
                    'is_read'           => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Super Admin central notification for company profile reset: ' . $e->getMessage());
        }

        return redirect()
            ->route('settings.company')
            ->with('success', 'Company settings have been reset to default values successfully.');
    }
}
