<?php

namespace App\Http\Controllers\Concerns\Employee;

use App\Models\Company;
use App\Models\Country;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeDetail;
use App\Models\ParentDepartment;
use App\Models\User;
use App\Services\SystemNotificationService;
use App\Support\CountryPhone;
use App\Support\EmployeeProfileAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

trait EmployeeProfileUpdates
{
    private function authorizeProfileEdit(User $employee): void
    {
        abort_unless(EmployeeProfileAccess::canEditTarget(auth()->user(), $employee), 403,
            'You do not have permission to edit this employee profile.');
    }

    /**
     * Edit form.
     */
    public function edit($id)
    {
        $this->ensureAdmin();

        $employee = User::with('employeeDetail')->findOrFail($id);
        $this->authorizeProfileEdit($employee);
        $companyId = (int) ($employee->company_id ?: $this->employeeCompany()->id);
        $fixedCompany = Company::find($companyId) ?? $this->employeeCompany();

        return view('admin.employees.edit', [
            'employee' => $employee,
            'company' => $fixedCompany,
            'companies' => collect([$fixedCompany]),
            'designations' => Designation::withinLevelLimit()->orderBy('name')->get(),
            'departments' => Department::all(),
            'users' => \App\Services\ReportingHierarchy::candidatesForCompany($companyId, (int) $employee->id),
            'countries' => Country::forForms(),
            'prtdepartments' => ParentDepartment::latest()->get(),
        ]);
    }

    /**
     * Update employee.
     */
    public function update(Request $request, $id)
    {
        $this->ensureAdmin();

        // load user & detail first so we can build validation rules that ignore current records
        $user = User::findOrFail($id);
        $this->authorizeProfileEdit($user);
        $this->guardEmployeeRole($request);
        $this->validateJoiningAge($request);
        $detail = $user->employeeDetail;

        // ==============================================
        // CRITICAL FIX: EXIT DATE VALIDATION LOGIC
        // ==============================================
        if ($request->status === 'Inactive') {
            if (empty($request->exit_date)) {
                return back()->withErrors(['exit_date' => 'Exit date is required when status is Inactive.'])->withInput();
            }

            $exitDate = Carbon::parse($request->exit_date)->startOfDay();
            $joiningDateValue = $request->joining_date ?: ($detail?->joining_date ?? $user->joining_date);
            if ($joiningDateValue) {
                $joiningDate = Carbon::parse($joiningDateValue)->startOfDay();
                if ($exitDate->lte($joiningDate)) {
                    return back()->withErrors(['exit_date' => 'Exit date must be after joining date.'])->withInput();
                }
            }

            // Auto-set login_allowed based on exit date
            $today = Carbon::today();
            if ($today->gte($exitDate)) {
                // Exit date passed - block login
                $request->merge(['login_allowed' => 0]);
            } else {
                // Exit date future - allow login
                $request->merge(['login_allowed' => 1]);
            }
        } else {
            // When status is Active, clear exit_date
            $request->merge(['exit_date' => null]);
        }

        // Only check email uniqueness when the email is actually being changed.
        $emailUniqueRule = 'required|email|max:255';
        if (strtolower(trim((string) $request->email)) !== strtolower(trim((string) $user->email))) {
            $emailUniqueRule .= '|unique:users,email,' . $user->id;
        }
        $dialCode = $request->mobile_country_code ?: '+91';
        $phoneRules = CountryPhone::getDigitRules($dialCode);
        $minDigits = $phoneRules['min_digits'] ?? 6;
        $maxDigits = $phoneRules['max_digits'] ?? 15;
        $phoneCountryName = $phoneRules['name'] ?? 'selected country';

        $fixedCompanyId = (int) ($user->company_id ?: $this->employeeCompany()->id);
        $request->merge(['company_id' => $fixedCompanyId]);

        if ($request->filled('user_role')) {
            $normalizedRole = strtolower(trim((string) $request->input('user_role')));
            if ($normalizedRole === 'administrator') {
                $normalizedRole = 'admin';
            }
            $request->merge(['user_role' => $normalizedRole]);
        }

        if ($request->has('employee_id')) {
            $request->merge(['employee_id' => trim((string) $request->input('employee_id'))]);
        }

        $mobileRule = ['required', 'string', 'regex:/^[1-9]\d*$/', "min:{$minDigits}", "max:{$maxDigits}"];
        $employeeIdRule = 'required|string|max:191';
        if ($detail) {
            $employeeIdRule .= '|unique:employee_details,employee_id,' . $detail->id;
        } else {
            $employeeIdRule .= '|unique:employee_details,employee_id';
        }

        $customMessages = [
            'employee_id.unique' => 'The Employee ID "' . $request->input('employee_id') . '" is already in use. Please enter a unique Employee ID.',
            'mobile.regex' => 'The mobile number must contain digits only and cannot start with 0.',
            'mobile.min'   => $minDigits === $maxDigits
                                ? "The mobile number for {$phoneCountryName} must be exactly {$minDigits} digits."
                                : "The mobile number for {$phoneCountryName} must be between {$minDigits} and {$maxDigits} digits.",
            'mobile.max'   => $minDigits === $maxDigits
                                ? "The mobile number for {$phoneCountryName} must be exactly {$minDigits} digits."
                                : "The mobile number for {$phoneCountryName} must be between {$minDigits} and {$maxDigits} digits.",
        ];

        $request->validate([
            'employee_id'        => $employeeIdRule,
            'designation_id'     => 'required',
            'new_designation'    => 'required_if:designation_id,new|nullable|string|max:191',
            'new_designation_level' => 'required_if:designation_id,new|nullable|integer|min:0|max:' . \App\Services\DesignationLevels::maximum(),
            'name'               => 'required|string',
            'company_id'         => 'required|integer',
            'email'              => $emailUniqueRule,
            'mobile_country_code' => 'required|string|regex:/^\+\d{1,4}$/',
            'mobile'             => $mobileRule,
            'business_address'   => 'nullable|string',
            'status'             => 'required|in:Active,Inactive',
            'exit_date'          => 'nullable|date',
            'user_role'          => 'nullable|string|in:employee,admin,manager,hr',
            'login_allowed'      => 'required|in:0,1',
            'department_id'      => 'nullable|exists:departments,id',
            'profile_picture'    => 'nullable|image|max:2048',
            'probation_end_date' => 'nullable|date',
            'notice_start_date'  => 'nullable|date',
            'notice_end_date'    => 'nullable|date',
            'reporting_to'       => 'nullable|integer|exists:users,id',
            'directory_about'    => 'nullable|string|max:3000',
            'linkedin_url'       => 'nullable|url|max:255',
            'portfolio_url'      => 'nullable|url|max:255',
            'facebook_url'       => 'nullable|url|max:255',
            'instagram_url'      => 'nullable|url|max:255',
            'x_url'              => 'nullable|url|max:255',
            'cv_file'            => 'nullable|file|mimes:pdf,doc,docx|max:4096',
        ], $customMessages);

        if (! Company::whereKey($fixedCompanyId)->exists()) {
            return back()->withErrors(['company_id' => 'Assigned company record was not found.'])->withInput();
        }

        $empIdInput = trim((string) $request->input('employee_id'));
        $duplicateEmployeeId = EmployeeDetail::whereRaw('LOWER(employee_id) = ?', [mb_strtolower($empIdInput)])
            ->when($detail, fn ($q) => $q->where('id', '!=', $detail->id))
            ->exists();
        if ($duplicateEmployeeId) {
            return back()->withErrors([
                'employee_id' => 'The Employee ID "' . $empIdInput . '" is already in use. Please enter a unique Employee ID.',
            ])->withInput();
        }

        if ($request->designation_id !== 'new' && ! Designation::withinLevelLimit()->whereKey($request->designation_id)->exists()) {
            return back()->withErrors(['designation_id' => 'Please select a designation within your company level limit.'])->withInput();
        }

        $mobileWithCodeForValidation = $dialCode . $request->mobile;
        if (User::where('mobile', $mobileWithCodeForValidation)->where('id', '!=', $user->id)->exists()) {
            return back()->withErrors(['mobile' => 'This mobile number is already registered.'])->withInput();
        }

        $targetDesignationLevel = $request->designation_id === 'new'
            ? ($request->filled('new_designation_level') ? (int) $request->new_designation_level : null)
            : optional(Designation::find($request->designation_id))->level;
        $targetDesignationLevel = is_numeric($targetDesignationLevel) ? (int) $targetDesignationLevel : null;

        // Validate reporting_to: cannot report to self, create a cycle, or report to a lower/equal level authority
        $reportingTo = $request->filled('reporting_to') ? intval($request->input('reporting_to')) : null;
        if ($reportingTo !== null) {
            try {
                \App\Services\ReportingHierarchy::validateManagerSelection(
                    (int) $request->company_id,
                    $reportingTo,
                    $targetDesignationLevel,
                    (int) $user->id
                );
            } catch (\Illuminate\Validation\ValidationException $ve) {
                return back()->withErrors($ve->errors())->withInput();
            }
        }

        DB::beginTransaction();
        try {
            // Format mobile number with country code prefix
            $mobileWithCode = $dialCode . $request->mobile;

            // handle profile image: delete old file if present and save new one
            if ($request->hasFile('profile_picture')) {
                $image = $request->file('profile_picture');
                // delete old
                if ($user->profile_image && file_exists(public_path($user->profile_image))) {
                    @unlink(public_path($user->profile_image));
                }
                $fileName = time() . '-' . $image->getClientOriginalName();
                $image->move(public_path('admin/uploads/profile-images'), $fileName);
                $user->profile_image = 'admin/uploads/profile-images/' . $fileName;
            }

            // update user
            $user->name = $request->name;
            $user->company_id = $request->company_id;
            $user->email = $request->email;
            $user->mobile = $mobileWithCode; // Store with +91 prefix
            $user->login_allowed = $request->login_allowed ?? 1;
            $user->email_notifications = $request->email_notifications ?? 1;
            // A company-role account's access role comes from its company role (login and permissions
            // depend on that pairing), so it is never changed from this form.
            if (! $user->company_staff_role_id) {
                if ($request->filled('user_role')) {
                    $user->role = $request->input('user_role');
                } elseif ($request->filled('role')) {
                    $user->role = $request->input('role');
                }
            }
            if ($request->filled('password')) {
                \App\Services\PasswordManagementService::updatePassword(Auth::user(), $user, $request->password);
            }
            $previousReportingTo = $detail?->reporting_to ? (int) $detail->reporting_to : null;
            $conn = $user->getConnectionName() ?: config('database.default', 'tenant');
            if (Schema::connection($conn)->hasColumn('users', 'reports_to_id')) {
                $user->reports_to_id = $reportingTo;
            }
            if ($previousReportingTo && Schema::connection($conn)->hasColumn('users', 'manager_id')
                && (int) $user->manager_id === $previousReportingTo && (int) $reportingTo !== $previousReportingTo) {
                $user->manager_id = $reportingTo;
            }
            $user->save();

            // ensure detail exists
            if (! $detail) {
                $detail = new EmployeeDetail();
                $detail->user_id = $user->id;
            }

            // prepare employee detail payload
            $data = $request->only([
                'designation_id', 'parent_dpt_id', 'department_id', 'employee_id',
                'salutation', 'country', 'gender', 'joining_date', 'dob', 'reporting_to',
                'language', 'address', 'about', 'directory_about',
                'hourly_rate', 'slack_member_id', 'skills',
                'linkedin_url', 'portfolio_url', 'facebook_url', 'instagram_url', 'x_url',
                'probation_end_date', 'notice_start_date', 'notice_end_date',
                'employment_type', 'marital_status', 'business_address', 'status'
            ]);
            unset($data['user_role']);

            if ($request->status === 'Active') {
                $data['exit_date'] = null;
            } elseif ($request->filled('exit_date')) {
                $data['exit_date'] = Carbon::parse($request->exit_date)->format('Y-m-d');
            } else {
                $data['exit_date'] = null;
            }

            $data['login_allowed'] = (bool) $user->login_allowed;

            if (isset($data['skills'])) {
                $rawSkills = array_filter(array_map('trim', explode(',', str_replace(['·', '|'], ',', (string) $data['skills']))));
                $safeSkills = array_filter($rawSkills, fn($s) => strlen($s) > 0 && strlen($s) <= 60 && !preg_match('/(SQLSTATE|Column not found|INSERT INTO|SELECT |`)/i', $s));
                $data['skills'] = !empty($safeSkills) ? implode(', ', $safeSkills) : null;
            }

            // Add mobile without prefix for employee detail
            $data['mobile'] = $request->mobile;
            $data['reporting_to'] = $reportingTo;
            if (Schema::hasColumn('employee_details', 'company_id')) {
                $data['company_id'] = $request->company_id;
            }

            // normalize: empty department -> null
            if (empty($data['department_id'])) {
                $data['department_id'] = null;
            }

            // FIXED: Handle new designation with level
            if ($request->designation_id === 'new' && $request->filled('new_designation')) {
                $designation = Designation::firstOrCreate(
                    array_filter([
                        'name' => trim($request->new_designation),
                        'company_id' => Schema::hasColumn('designations', 'company_id') ? $request->company_id : null,
                    ], fn ($value) => ! is_null($value)),
                    [
                        'company_id' => Schema::hasColumn('designations', 'company_id') ? $request->company_id : null,
                        'level' => $request->new_designation_level ?? 0, // ADDED LEVEL FIELD
                        'status' => 'Active',
                        'added_by' => auth()->id(),
                        'last_updated_by' => auth()->id(),
                    ]
                );
                if (! Designation::withinLevelLimit()->whereKey($designation->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'designation_id' => 'This designation exceeds your company level limit.',
                    ]);
                }
                $data['designation_id'] = $designation->id;
            }

            // FIXED: Handle new department with firstOrCreate
            if ($request->parent_dpt_id === 'new' && $request->filled('new_department')) {
                $department = ParentDepartment::firstOrCreate(
                    array_filter([
                        'dpt_name' => trim($request->new_department),
                        'company_id' => Schema::hasColumn('parent_departments', 'company_id') ? $request->company_id : null,
                    ], fn ($value) => ! is_null($value)),
                    [
                        'company_id' => Schema::hasColumn('parent_departments', 'company_id') ? $request->company_id : null,
                        'dpt_code' => $this->generateNextParentDepartmentCode(),
                        'status' => 'Active'
                    ]
                );
                $data['parent_dpt_id'] = $department->id;
            }

            // FIXED: Handle new sub-department with firstOrCreate
            if ($request->department_id === 'new' && $request->filled('new_sub_department')) {
                $subDepartment = Department::firstOrCreate(
                    [
                        'dpt_name' => trim($request->new_sub_department),
                        'parent_dpt_id' => $data['parent_dpt_id'],
                        'company_id' => Schema::hasColumn('departments', 'company_id') ? $request->company_id : null,
                    ],
                    [
                        'company_id' => Schema::hasColumn('departments', 'company_id') ? $request->company_id : null,
                        'dpt_code' => $this->generateNextSubDepartmentCode(),
                        'status' => 'Active'
                    ]
                );
                $data['department_id'] = $subDepartment->id;
            }

            // FIXED: Handle new country with firstOrCreate
            if ($request->country === 'new' && $request->filled('new_country')) {
                $country = Country::firstOrCreate(
                    ['name' => trim($request->new_country)],
                    [
                        'status' => 'Active',
                        'added_by' => auth()->id()
                    ]
                );
                $data['country'] = $country->name;
            }

            // Normalize dates: if probation_end_date provided, clear notice dates; if notice provided, clear probation
            if (!empty($data['probation_end_date'])) {
                $data['notice_start_date'] = null;
                $data['notice_end_date'] = null;
            } elseif (!empty($data['notice_start_date']) || !empty($data['notice_end_date'])) {
                $data['probation_end_date'] = null;
            }

            // If employee_id is empty for some reason, compute a new one (keeps parity with create/store)
            if (empty($data['employee_id'])) {
                $data['employee_id'] = $this->computeNextEmployeeIdWithLock((int) $request->company_id);
            }

            $newCvPath = $this->storeEmployeeCv($request, $detail->cv_path);
            if ($newCvPath) {
                $data['cv_path'] = $newCvPath;
            }

            // mass-assign allowed fields then save
            $detail->fill($data);
            $detail->save();

            $userSyncMap = [
                'country' => $data['country'] ?? null,
                'gender' => $data['gender'] ?? null,
                'dob' => $data['dob'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'address' => $data['address'] ?? null,
                'about' => $data['about'] ?? null,
                'language' => $data['language'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'business_address' => $data['business_address'] ?? null,
            ];
            if (! empty($data['designation_id'])) {
                $desigName = Designation::whereKey($data['designation_id'])->value('name');
                if ($desigName !== null) {
                    $userSyncMap['designation'] = $desigName;
                }
            }
            $userCols = array_flip(Schema::connection($conn)->getColumnListing('users'));
            $userDirty = false;
            foreach ($userSyncMap as $col => $val) {
                if (isset($userCols[$col])) {
                    $user->{$col} = $val;
                    $userDirty = true;
                }
            }
            if ($userDirty) {
                $user->save();
            }

            DB::commit();

            SystemNotificationService::notifyUser(
                $user,
                'Profile Updated',
                'Your employee profile was updated by ' . auth()->user()->name . '.',
                route('employees.show', $user->id),
                ['employee_id' => $user->id, 'type' => 'employee_updated', 'icon' => 'fa-user-pen']
            );

            if ($request->filled('return_url')) {
                $returnUrl = $request->input('return_url');
                if (\Illuminate\Support\Str::startsWith($returnUrl, [url('/'), '/'])) {
                    return redirect($returnUrl)
                        ->with('success', 'Employee updated successfully.');
                }
            }

            return redirect()->route('employees.index')
                ->with('success', 'Employee updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update employee error', ['error' => $e->getMessage()]);
            return back()->withErrors(['error' => 'Error: ' . $e->getMessage()])->withInput();
        }
    }

    private function storeEmployeeCv(Request $request, ?string $oldPath = null): ?string
    {
        if (! $request->hasFile('cv_file')) {
            return null;
        }

        $file = $request->file('cv_file');
        $directory = public_path('admin/uploads/employee-cvs');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = uniqid('cv_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        if ($oldPath && file_exists(public_path($oldPath))) {
            @unlink(public_path($oldPath));
        }

        return 'admin/uploads/employee-cvs/' . $filename;
    }
}
