<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Attendance;
use App\Models\department;
use App\Models\designation;
use App\Models\DocumentType;
use App\Models\Employee;
use App\Models\State;
use App\Services\Payroll\EmployeePayrollContextService;
use App\Services\Payroll\StatutoryService;
use App\Http\traits\LeaveTypeDataManageTrait;
use App\Imports\UsersImport;
use App\Models\office_shift;
use App\Models\QualificationEducationLevel;
use App\Models\QualificationLanguage;
use App\Models\QualificationSkill;
use App\Models\EmployeeLeaveTypeDetail;
use App\Models\LeaveType;
use App\Models\status;
use App\Models\User;
use App\Models\EmployeeBankAccount;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use App\Models\Role;
use Throwable;
use Carbon\Carbon;

class EmployeeController extends Controller
{
    use LeaveTypeDataManageTrait;


    protected function getEmployees($request, $currentDate)
    {
        $query = Employee::with('user:id,profile_photo,username', 'company:id,company_name', 'department:id,department_name', 'designation:id,designation_name', 'officeShift:id,name', 'manager:id,first_name,last_name')
            ->where('is_active', 1)
            ->where(function ($query) use ($currentDate) {
                $query->whereNull('exit_date')
                    ->orWhere('exit_date', '>=', $currentDate)
                    ->orWhere('exit_date', '0000-00-00');
            });


        if (auth()->check() && auth()->user()->company_id) {
            $query->whereIn('company_id', Company::accessibleIds(auth()->user()));
        } elseif ($request->company_id) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->department_id) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->designation_id) {
            $query->where('designation_id', $request->designation_id);
        }
        if ($request->office_shift_id) {
            $query->where('office_shift_id', $request->office_shift_id);
        }

        $query->orderBy('company_id');

        return $query;
    }


    protected function getAssignableRoles(?int $companyId = null)
    {
        return Role::query()
            ->where('id', '!=', 3)
            ->where('is_active', 1)
            ->where(function ($query) use ($companyId) {
                $query->whereNull('company_id');

                if ($companyId) {
                    $query->orWhere('company_id', $companyId);
                }
            })
            ->orderByRaw('CASE WHEN company_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    protected function indianStates()
    {
        return State::where('country_id', 99)->orderBy('name')->get(['id', 'name']);
    }

    protected function applyDerivedPayrollFields(array $data, Request $request): array
    {
        $ctx = app(EmployeePayrollContextService::class);

        $data['pf_enabled'] = $request->boolean('pf_enabled', true);
        $data['is_pt_applicable'] = $request->boolean('is_pt_applicable', true);
        $data['pf_wage_basis'] = in_array($request->input('pf_wage_basis'), [
            StatutoryService::PF_WAGE_BASIS_CEILING,
            StatutoryService::PF_WAGE_BASIS_ACTUAL,
        ], true)
            ? $request->input('pf_wage_basis')
            : StatutoryService::PF_WAGE_BASIS_CEILING;
        $data['pf_deduct_lop'] = $request->boolean('pf_deduct_lop', false);
        $data['esi_enabled'] = $request->boolean('esi_enabled', true);
        $data['esi_deduct_lop'] = $request->boolean('esi_deduct_lop', false);
        $data['esi_deduct_above_ceiling'] = $request->boolean('esi_deduct_above_ceiling', false);
        $data['hra_residence_city_type'] = $request->input('hra_residence_city_type', 'non_metro');

        $ptState = trim((string) $request->professional_tax_state);
        if ($ptState === '' && $request->filled('state')) {
            $ptState = $ctx->normalizeStateName($request->state);
        }
        $data['professional_tax_state'] = $ptState !== '' ? $ptState : null;

        $data['esic_number'] = $request->esic_number;
        $data['encrypted_esic_number'] = $request->esic_number;
        $data['pf_number'] = $request->pf_number;
        $data['encrypted_pf_number'] = $request->pf_number;
        $data['uan_number'] = $request->uan_number;
        $data['encrypted_uan_number'] = $request->uan_number;
        $data['pan_number'] = $request->pan_number;
        $data['encrypted_pan_number'] = $request->pan_number;
        $data['aadhaar_number'] = $request->aadhaar_number;
        $data['encrypted_aadhaar_number'] = $request->aadhaar_number;
        $data['tax_regime'] = $request->tax_regime;

        return $data;
    }

    protected function isAssignableRole($roleId, $companyId): bool
    {
        if (!$roleId) {
            return false;
        }

        return Role::query()
            ->where('id', $roleId)
            ->where('id', '!=', 3)
            ->where('is_active', 1)
            ->where(function ($query) use ($companyId) {
                $query->whereNull('company_id');

                if ($companyId) {
                    $query->orWhere('company_id', $companyId);
                }
            })
            ->exists();
    }

    public function index(Request $request)
    {
        $logged_user = auth()->user();
        if ($logged_user->can('view-details-employee')) {
            if ($logged_user->company_id) {
                $companies = Company::accessibleFor($logged_user)->where('is_active', 1)->select('id', 'company_name')->get();
            } else {
                $companies = Company::where('user_id', $logged_user->id)->select('id', 'company_name')->get();
            }

            

            // $companies = Company::where('is_active', 1)->select('id', 'company_name')->get();
            $roles = $this->getAssignableRoles($logged_user->company_id ?: null);
            $currentDate = date('Y-m-d');

            
            if (request()->ajax()) {
                $employees = $this->getEmployees($request, $currentDate);
                return datatables()->of($employees)
                    ->setRowId(function ($row) {
                        return $row->id;
                    })
                    ->addColumn('name', function ($row) {
                        if ($row->user && $row->user->profile_photo) {
                            $url = url('uploads/profile_photos/' . $row->user->profile_photo);
                            $profile_photo = '<img src="' . $url . '" class="profile-photo md" style="height:35px;width:35px"/>';
                        } else {
                            $url = url('logo/avatar.jpg');
                            $profile_photo = '<img src="' . $url . '" class="profile-photo md" style="height:35px;width:35px"/>';
                        }
                        $name = '<span><a href="employees/' . $row->id . '" class="d-block text-bold" style="color:#24ABF2">' . $row->full_name . '</a></span>';
                        $username = '<span>' . __('file.Username') . ': ' . ($row->user?->username ?? '') . '</span>';
                        $staff_id = '<span>' . __('file.Staff Id') . ': ' . ($row->staff_id ?? '') . '</span>';
                        $gender = '';
                        if ($row->gender != null) {
                            $gender = '<span>' . __('file.Gender') . ': ' . ($row->gender ?? '') . '</span><br>';
                        }

                        $shift = '<span>' . __('file.Shift') . ': ' . ($row->officeShift?->shift_name ?? '') . '</span>';

                        if (config('variable.currency_format') == 'suffix') {
                            $salary = '<span>' . __('file.Salary') . ': ' . ($row->basic_salary ?? '') . ' ' . config('variable.currency') . '</span>';
                        } else {
                            $salary = '<span>' . __('file.Salary') . ': ' . config('variable.currency') . ' ' . ($row->basic_salary ?? '') . '</span>';
                        }

                        if ($row->payslip_type) {
                            $payslip_type = '<span>' . __('file.Payslip Type') . ': ' . __('file.' . $row->payslip_type) . '</span>';
                        } else {
                            $payslip_type = ' ';
                        }

                        return "<div class='d-flex'>
                                        <div class='mr-2'>" . $profile_photo . "</div>
                                        <div>"
                            . $name . '<br>' . $username . '<br>' . $staff_id . '<br>' . $gender . $shift . '<br>' . $salary . '<br>' . $payslip_type . "</div></div>";
                    })
                    ->addColumn('company', function ($row) {
                        $company = "<span class='text-bold'>" . strtoupper($row->company?->company_name ?? '') . '</span>';
                        $department = '<span>' . __('file.Department') . ' : ' . ($row->department?->department_name ?? '') . '</span>';
                        $designation = '<span>' . __('file.Designation') . ' : ' . ($row->designation?->designation_name ?? '') . '</span>';

                        return $company . '<br>' . $department . '<br>' . $designation;
                    })


                    ->addColumn('contacts', function ($row) {
                        $email = "<i class='fa fa-envelope text-muted' title='Email'></i> " . $row->email;
                        $contact_no = "<i class='text-muted fa fa-phone' title='Phone'></i> " . $row->contact_no;
                        $whatsapp_id = "<i class='text-muted fa fa-whatsapp' title='Whats App'></i> " . $row->contact_no;
                        $reportingHead = $row->manager ? trim($row->manager->first_name . ' ' . $row->manager->last_name) : '-';
                        $reporting = "<span>" . __('Reporting Head') . ": " . e($reportingHead) . "</span>";

                        return $email . '<br>' . $contact_no . '<br>' . $whatsapp_id . '<br>' . $reporting;
                    })
                    ->addColumn('action', function ($data) {
                        $button = '';
                        if (auth()->user()->can('view-details-employee')) {
                            $button .= '<a href="employees/' . $data->id . '"  class="edit btn btn-primary btn-sm" data-toggle="tooltip" data-placement="top" title="View Details"><i class="dripicons-preview"></i></a>';
                            $button .= '&nbsp;&nbsp;&nbsp;';
                        }

                        if (auth()->user()->can('modify-details-employee')) {
                            if ($data->role_users_id != 1) {
                                $button .= '<button type="button" name="delete" id="' . $data->id . '" class="delete btn btn-danger btn-sm" data-toggle="tooltip" data-placement="top" title="Delete"><i class="dripicons-trash"></i></button>';
                                $button .= '&nbsp;&nbsp;&nbsp;';
                            }

                            $button .= '<a class="download btn-sm" style="background:#FF7588; color:#fff" title="PDF" href="' . route('employees.pdf', $data->id) . '"><i class="fa fa-file-pdf-o" aria-hidden="true"></i></a>';
                        }

                        return $button;
                    })
                    ->filterColumn('name', function ($query, $keyword) {
                        $query->where(function ($q) use ($keyword) {
                            $q->where('first_name', 'like', "%{$keyword}%")
                                ->orWhere('last_name', 'like', "%{$keyword}%")
                                ->orWhereRaw("CONCAT(first_name,' ',last_name) like ?", ["%{$keyword}%"])
                                ->orWhere('contact_no', 'like', "%{$keyword}%")
                                ->orWhere('email', 'like', "%{$keyword}%");
                        });
                    })
                    ->filterColumn('contacts', function ($query, $keyword) {
                        $query->where(function ($q) use ($keyword) {
                            $q->where('contact_no', 'like', "%{$keyword}%")
                                ->orWhere('email', 'like', "%{$keyword}%");
                        });
                    })
                    ->filterColumn('company', function ($query, $keyword) {
                        $query->where(function ($q) use ($keyword) {
                            $q->whereHas('company', function ($sub) use ($keyword) {
                                $sub->where('company_name', 'like', "%{$keyword}%");
                            })->orWhereHas('department', function ($sub) use ($keyword) {
                                $sub->where('department_name', 'like', "%{$keyword}%");
                            })->orWhereHas('designation', function ($sub) use ($keyword) {
                                $sub->where('designation_name', 'like', "%{$keyword}%");
                            });
                        });
                    })
                    ->orderColumn('name', function ($query, $order) {
                        $query->orderBy('first_name', $order)->orderBy('last_name', $order);
                    })
                    ->rawColumns(['name', 'company', 'contacts', 'action'])
                    ->only(['id', 'name', 'company', 'contacts', 'action'])
                    ->make(true);
            }
            $indianStates = $this->indianStates();

            return view('employee.index', compact('companies', 'roles', 'indianStates'));
        } else {
            return response()->json(['success' => __('You are not authorized')]);
        }
    }

    public function store(Request $request)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('store-details-employee')) {
            if (request()->ajax()) {
                $validator = Validator::make(
                    $request->only(
                        'first_name',
                        'last_name',
                        'staff_id',
                        'email',
                        'contact_no',
                        'date_of_birth',
                        'gender',
                        'username',
                        'role_users_id',
                        'password',
                        'password_confirmation',
                        'company_id',
                        'department_id',
                        'designation_id',
                        'office_shift_id',
                        'attendance_type',
                        'joining_date',
                        'on_site_attendance',
                        'esic_number',
                        'pf_number',
                        'uan_number',
                        'pan_number',
                        'aadhaar_number',
                        'tax_regime',
                        'professional_tax_state',
                        'hra_residence_city_type',
                        'pf_enabled',
                        'pf_wage_basis',
                        'pf_deduct_lop',
                        'esi_enabled',
                        'esi_deduct_lop',
                        'esi_deduct_above_ceiling',
                        'bank_name',
                        'account_number',
                        'ifsc_code',
                        'branch_name',
                        'account_type'
                    ),
                    [
                        'first_name' => 'required',
                        'last_name' => 'required',
                        'staff_id' => 'required|alpha_num|unique:employees',
                        'email' => 'nullable|email|unique:users',
                        'contact_no' => 'required|numeric|digits:10|unique:users',
                        'date_of_birth' => 'required',
                        'company_id' => 'required',
                        'department_id' => 'required',
                        'designation_id' => 'required',
                        'office_shift_id' => 'required',
                        'username' => 'required|unique:users',
                        'role_users_id' => 'required',
                        'password' => 'required|min:4|confirmed',
                        'attendance_type' => 'required',
                        'joining_date' => 'required',
                        'profile_photo' => 'nullable|image|max:10240|mimes:jpeg,png,jpg,gif',
                        'on_site_attendance' => 'required',
                        'pan_number' => 'nullable|regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',
                        'aadhaar_number' => 'nullable|numeric|digits:12',
                        'tax_regime' => 'required|in:old,new',
                        'hra_residence_city_type' => 'nullable|in:non_metro,metro',
                        'professional_tax_state' => 'nullable|string|max:100',
                        'pf_enabled' => 'nullable|boolean',
                        'pf_wage_basis' => 'nullable|in:statutory_ceiling,actual_wages',
                        'pf_deduct_lop' => 'nullable|boolean',
                        'esi_enabled' => 'nullable|boolean',
                        'esi_deduct_lop' => 'nullable|boolean',
                        'esi_deduct_above_ceiling' => 'nullable|boolean',
                        'uan_number' => 'nullable|digits:12',
                        'bank_name' => 'nullable|string|regex:/^[a-zA-Z\s]+$/',
                        'account_number' => 'nullable|numeric|digits_between:9,18',
                        'ifsc_code' => ['nullable', 'string', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
                        'branch_name' => 'nullable|string|regex:/^[a-zA-Z\s]+$/',
                        'account_type' => 'nullable|in:Savings,Current',
                    ]
                );

                $validator->after(function ($validator) use ($request) {
                    if (!$this->isAssignableRole($request->input('role_users_id'), $request->input('company_id'))) {
                        $validator->errors()->add('role_users_id', __('The selected role does not belong to the selected branch.'));
                    }
                    if ($request->boolean('pf_enabled') && !preg_match('/^\d{12}$/', (string) $request->uan_number)) {
                        $validator->errors()->add('uan_number', __('UAN number (12 digits) is required when PF is enabled.'));
                    }
                });

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()->all()]);
                }

                $empLimit = \App\Services\SubscriptionService::effectiveEmployeeLimit((int) $request->company_id);
                if ($empLimit !== null && Employee::where('company_id', $request->company_id)->where('id', '!=', $employee ?? 0)->count() >= $empLimit) {
                    return response()->json([
                        'errors' => [__('You have reached your limit (:limit employees). Please upgrade or customize your subscription.', ['limit' => $empLimit])]
                    ]);
                }

                $data = [];
                $data['first_name'] = $request->first_name;
                $data['last_name'] = $request->last_name;
                $data['staff_id'] = $request->staff_id;
                $data['date_of_birth'] = $request->date_of_birth;
                // $data['date_of_birth'] = Carbon::createFromFormat('d-m-Y', $request->date_of_birth)->format('Y-m-d');
                $data['gender'] = $request->gender;
                $data['department_id'] = $request->department_id;
                $data['company_id'] = $request->company_id;
                $data['designation_id'] = $request->designation_id;
                $data['reporting_to'] = $request->reporting_to ?: $request->reporting_head_id;
                $data['office_shift_id'] = $request->office_shift_id;

                $data['email'] = strtolower(trim($request->email));
                $data['role_users_id'] = $request->role_users_id;
                $data['contact_no'] = $request->contact_no;
                $data['attendance_type'] = $request->attendance_type; //new
                $data['joining_date'] = $request->joining_date; //new
                $data = $this->applyDerivedPayrollFields($data, $request);
                $data['is_active'] = 1;

                $bank_account_data = [];
                if ($request->bank_name || $request->account_number) {
                    $bank_account_data['bank_name'] = $request->bank_name;
                    $bank_account_data['account_number'] = $request->account_number;
                    $bank_account_data['bank_code'] = $request->ifsc_code;
                    $bank_account_data['bank_branch'] = $request->branch_name;
                    $bank_account_data['account_title'] = $request->account_type;
                }

                $user = [];
                $user['first_name'] = $request->first_name;
                $user['last_name'] = $request->last_name;
                $user['username'] = strtolower(trim($request->username));
                $user['email'] = strtolower(trim($request->email));
                $user['password'] = bcrypt($request->password);
                $user['role_users_id'] = $request->role_users_id;
                $user['company_id'] = $request->company_id;
                $user['contact_no'] = $request->contact_no;
                $user['old_emp_id'] = $request->old_emp_id ?? ''; //new
                $user['on_site_attendance'] = $request->on_site_attendance; //new
                $user['is_active'] = 1;
                $user['userType'] = 'employee';

                $photo = $request->profile_photo;
                $file_name = null;

                if (isset($photo)) {
                    $new_user = $request->username;
                    if ($photo->isValid()) {
                        $file_name = preg_replace('/\s+/', '', $new_user) . '_' . time() . '.' . $photo->getClientOriginalExtension();
                        $photo->storeAs('profile_photos', $file_name);
                        $user['profile_photo'] = $file_name;
                    }
                }

                DB::beginTransaction();
                try {
                    $created_user = User::create($user);
                    $role = \App\Models\Role::find($request->role_users_id);
                    if ($role) {
                        $created_user->syncRoles($role);
                    }

                    $data['id'] = $created_user->id;

                    $employee = employee::create($data);

                    if (!empty($bank_account_data)) {
                        $bank_account_data['employee_id'] = $employee->id;
                        EmployeeBankAccount::create($bank_account_data);
                    }

                    // $this->allLeaveTypeDataNewlyStore($employee);
                    // Initialize leave balances for this employee
                    $this->initializeLeaveBalancesForEmployee($employee);

                    DB::commit();
                } catch (Exception $e) {
                    DB::rollback();
                    dd($e->getMessage());
                    return response()->json(['error' => $e->getMessage()]);
                } catch (Throwable $e) {
                    DB::rollback();

                    return response()->json(['error' => $e->getMessage()]);
                }

                return response()->json(['success' => __('Data Added successfully.')]);
            }
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function show(Employee $employee)
    {
        $logged_user = auth()->user();
        if ($logged_user->company_id) {
            $companyIds = Company::where('id', $logged_user->company_id)
                ->where('is_active', 1)
                ->pluck('id')
                ->toArray();
        } else {
            $companyIds = Company::where('user_id', $logged_user->id)
                ->pluck('id')
                ->toArray();
        }
        if (auth()->user()->can('view-details-employee')) {
            $companies = Company::accessibleFor(auth()->user())->select('id', 'company_name')->get();
            $departments = department::select('id', 'department_name')
                ->where('company_id', $employee->company_id)
                ->get();

            $designations = designation::select('id', 'designation_name')
                ->where('department_id', $employee->department_id)
                ->get();

            $office_shifts = office_shift::select('id', 'name')
                ->where('company_id', $employee->company_id)
                ->get();

            $statuses = status::select('id', 'status_title')->get();
            // $roles = Role::select('id', 'name')->get();
            $countries = DB::table('countries')->select('id', 'name')->get();
            $document_types = DocumentType::where('company_id', $employee->company_id)->select('id', 'document_type')->get();

            $education_levels = QualificationEducationLevel::where(function($q) use ($employee) {
                $q->where('company_id', $employee->company_id)->orWhereNull('company_id');
            })->select('id', 'name')->get();
            $language_skills = QualificationLanguage::where(function($q) use ($employee) {
                $q->where('company_id', $employee->company_id)->orWhereNull('company_id');
            })->select('id', 'name')->get();
            $general_skills = QualificationSkill::where(function($q) use ($employee) {
                $q->where('company_id', $employee->company_id)->orWhereNull('company_id');
            })->select('id', 'name')->get();

            $roles = $this->getAssignableRoles($employee->company_id); //--new--

            $indianStates = $this->indianStates();
            return view('employee.dashboard', compact(
                'employee',
                'countries',
                'companies',
                'departments',
                'designations',
                'statuses',
                'office_shifts',
                'document_types',
                'education_levels',
                'language_skills',
                'general_skills',
                'roles',
                'indianStates'
            ));
        } else {
            return response()->json(['success' => __('You are not authorized')]);
        }
    }

    /** Return a company-scoped employee's saved GPS route for the selected date. */
    public function locationHistory(Request $request, Employee $employee)
    {
        $loggedUser = $request->user();
        abort_unless($loggedUser && $loggedUser->can('view-details-employee'), 403);

        $companyIds = $loggedUser->company_id
            ? Company::where('id', $loggedUser->company_id)->where('is_active', 1)->pluck('id')->all()
            : Company::where('user_id', $loggedUser->id)->pluck('id')->all();

        $isGlobalAdmin = (int) $loggedUser->role_users_id === 1;
        abort_unless($isGlobalAdmin || in_array((int) $employee->company_id, array_map('intval', $companyIds), true), 404);

        $validated = Validator::make($request->only('date'), [
            'date' => 'nullable|date_format:Y-m-d',
        ])->validate();
        $date = $validated['date'] ?? Carbon::today()->toDateString();

        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->orderByDesc('id')
            ->get(['id', 'clock_in', 'clock_out', 'clock_in_out']);

        $attendanceIds = $attendances->pluck('id');
        $points = $attendanceIds->isEmpty()
            ? collect()
            : DB::table('attendance_location_updates')
            ->where('employee_id', $employee->id)
            ->whereIn('attendance_id', $attendanceIds)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get(['id', 'attendance_id', 'latitude', 'longitude', 'accuracy_meters', 'recorded_at'])
            ->map(function ($point) {
                return [
                    'id' => (int) $point->id,
                    'attendance_id' => (int) $point->attendance_id,
                    'latitude' => (float) $point->latitude,
                    'longitude' => (float) $point->longitude,
                    'accuracy_meters' => $point->accuracy_meters !== null ? (float) $point->accuracy_meters : null,
                    'recorded_at' => Carbon::parse($point->recorded_at)->toIso8601String(),
                ];
            });

        $activeAttendance = $attendances->first(function ($attendance) {
            return (int) $attendance->clock_in_out === 1 && empty($attendance->clock_out);
        });
        $latestPoint = $activeAttendance
            ? $points->where('attendance_id', (int) $activeAttendance->id)->first()
            : $points->first();
        $isToday = $date === Carbon::today()->toDateString();
        $isLive = $isToday && $activeAttendance && $latestPoint
            && Carbon::parse($latestPoint['recorded_at'])->gte(Carbon::now()->subMinutes(5));

        $trackingStatus = !$attendances->count()
            ? 'no_attendance'
            : ($activeAttendance
                ? (!$latestPoint ? 'waiting_for_location' : ($isLive ? 'live' : 'location_stale'))
                : 'attendance_complete');

        $routeCoordinates = [];
        if ($points->count() > 1) {
            // Road route needs chronological traversal (oldest to newest: asc by id)
            $chronologicalPoints = $points->sortBy('id')->values();
            $routeCoordinates = $this->resolveRoadRouteCoordinates($chronologicalPoints);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'employee' => [
                    'id' => $employee->id,
                    'name' => $employee->full_name,
                    'staff_id' => $employee->staff_id,
                ],
                'date' => $date,
                'tracking_status' => $trackingStatus,
                'is_punched_in' => (bool) $activeAttendance,
                'attendance' => $activeAttendance ? [
                    'id' => $activeAttendance->id,
                    'punch_in' => $activeAttendance->clock_in,
                    'punch_out' => $activeAttendance->clock_out,
                ] : null,
                'latest_location' => $latestPoint,
                'points' => $points->values(),
                'route_coordinates' => $routeCoordinates,
            ],
        ]);
    }

    /**
     * Resolve road-following traversal coordinates from recorded GPS points using OSRM.
     */
    protected function resolveRoadRouteCoordinates($points): array
    {
        $rawCoords = $points->map(function ($pt) {
            return [(float) $pt['latitude'], (float) $pt['longitude']];
        })->values()->all();

        if (count($rawCoords) < 2) {
            return $rawCoords;
        }

        // Subsample if too many points to avoid URL length limit
        $sampled = $rawCoords;
        if (count($sampled) > 70) {
            $step = ceil(count($sampled) / 70);
            $sampled = array_values(array_filter($sampled, function ($idx) use ($step, $sampled) {
                return $idx === 0 || $idx === count($sampled) - 1 || ($idx % $step === 0);
            }, ARRAY_FILTER_USE_KEY));
        }

        $coordPairs = array_map(function ($coord) {
            return number_format($coord[1], 6, '.', '') . ',' . number_format($coord[0], 6, '.', '');
        }, $sampled);
        $coordString = implode(';', $coordPairs);

        $cacheKey = 'road_route_' . md5($coordString);
        return Cache::remember($cacheKey, 300, function () use ($coordString, $rawCoords) {
            $endpoints = [
                'https://routing.openstreetmap.de/routed-bike/route/v1/driving/' . $coordString . '?overview=full&geometries=geojson',
                'https://routing.openstreetmap.de/routed-car/route/v1/driving/' . $coordString . '?overview=full&geometries=geojson',
                'https://router.project-osrm.org/route/v1/driving/' . $coordString . '?overview=full&geometries=geojson',
            ];

            foreach ($endpoints as $url) {
                try {
                    $response = Http::timeout(4)
                        ->withHeaders([
                            'User-Agent' => 'NeesuntechHRMS/1.0 (LocationTracking)',
                            'Accept' => 'application/json',
                        ])
                        ->get($url);

                    if ($response->successful()) {
                        $json = $response->json();
                        if (!empty($json['routes'][0]['geometry']['coordinates'])) {
                            // Convert [lng, lat] to [lat, lng] for Leaflet
                            return array_map(function ($c) {
                                return [(float) $c[1], (float) $c[0]];
                            }, $json['routes'][0]['geometry']['coordinates']);
                        }
                    }
                } catch (\Throwable $e) {
                    // Try next endpoint or fallback
                }
            }

            return $rawCoords;
        });
    }

    public function destroy($id)
    {
        // if (! env('USER_VERIFIED')) {
        //     return response()->json(['error' => 'This feature is disabled for demo!']);
        // }
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            DB::beginTransaction();
            try {
                Employee::whereId($id)->delete();
                $this->unlink($id);
                User::withTrashed()->whereId($id)->where('role_users_id', '!=', 1)->forceDelete();

                DB::commit();
            } catch (Exception $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            } catch (Throwable $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            }

            return response()->json(['success' => __('Data is successfully deleted')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function unlink($employee)
    {

        $user = User::findOrFail($employee);
        $file_path = $user->profile_photo;

        if ($file_path) {
            $file_path = public_path('uploads/profile_photos/' . $file_path);
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
    }

    public function delete_by_selection(Request $request)
    {
        // if (! env('USER_VERIFIED')) {
        //     return response()->json(['error' => 'This feature is disabled for demo!']);
        // }
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            $employee_id = $request['employeeIdArray'];

            Employee::whereIntegerInRaw('id', $employee_id)->delete();
            $user = User::withTrashed()->whereIntegerInRaw('id', $employee_id)->where('role_users_id', '!=', 1);

            if ($user->forceDelete()) {
                return response()->json(['success' => __('Data is successfully deleted')]);
            }
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function infoUpdate(Request $request, $employee)
    {
        $logged_user = auth()->user();
        if ($logged_user->can('modify-details-employee')) {
            if (request()->ajax()) {
                $validator = Validator::make(
                    $request->only(
                        'first_name',
                        'last_name',
                        'staff_id',
                        'email',
                        'contact_no',
                        'date_of_birth',
                        'gender',
                        'username',
                        'role_users_id',
                        'company_id',
                        'department_id',
                        'designation_id',
                        'office_shift_id',
                        'reporting_to',
                        'location_id',
                        'status_id',
                        'marital_status',
                        'joining_date',
                        'permission_role_id',
                        'address',
                        'city',
                        'state',
                        'country',
                        'zip_code',
                        'attendance_type',
                        'total_leave',
                        'reporting_to',
                        'esic_number',
                        'pf_number',
                        'uan_number',
                        'pan_number',
                        'aadhaar_number',
                        'tax_regime',
                        'professional_tax_state',
                        'hra_residence_city_type',
                        'pf_enabled',
                        'pf_wage_basis',
                        'pf_deduct_lop',
                        'esi_enabled',
                        'esi_deduct_lop',
                        'esi_deduct_above_ceiling',
                        'bank_name',
                        'account_number',
                        'ifsc_code',
                        'branch_name',
                        'account_type'
                    ),
                    [
                        'first_name' => 'required',
                        'last_name' => 'required',
                        'username' => 'required|unique:users,username,' . $employee,
                        'staff_id' => 'required|alpha_num|unique:employees,staff_id,' . $employee,
                        'email' => 'nullable|email|unique:users,email,' . $employee,
                        'contact_no' => 'required|numeric|digits:10|unique:users,contact_no,' . $employee,
                        'date_of_birth' => 'required',
                        'company_id' => 'required',
                        'department_id' => 'required',
                        'designation_id' => 'required',
                        'office_shift_id' => 'required',
                        'reporting_to' => 'nullable|integer|exists:employees,id|not_in:' . $employee,
                        'role_users_id' => 'required',
                        'attendance_type' => 'required',
                        'total_leave' => 'numeric|min:0',
                        'joining_date' => 'required',
                        'exit_date' => 'nullable',
                        'pan_number' => 'nullable|regex:/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/',
                        'aadhaar_number' => 'nullable|numeric|digits:12',
                        'tax_regime' => 'required|in:old,new',
                        'hra_residence_city_type' => 'nullable|in:non_metro,metro',
                        'professional_tax_state' => 'nullable|string|max:100',
                        'pf_enabled' => 'nullable|boolean',
                        'pf_wage_basis' => 'nullable|in:statutory_ceiling,actual_wages',
                        'pf_deduct_lop' => 'nullable|boolean',
                        'esi_enabled' => 'nullable|boolean',
                        'esi_deduct_lop' => 'nullable|boolean',
                        'esi_deduct_above_ceiling' => 'nullable|boolean',
                        'uan_number' => 'nullable|digits:12',
                        'bank_name' => 'nullable|string|regex:/^[a-zA-Z\s]+$/',
                        'account_number' => 'nullable|numeric|digits_between:9,18',
                        'ifsc_code' => ['nullable', 'string', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
                        'branch_name' => 'nullable|string|regex:/^[a-zA-Z\s]+$/',
                        'account_type' => 'nullable|in:Savings,Current',
                    ]
                );

                $validator->after(function ($validator) use ($request) {
                    if (!$this->isAssignableRole($request->input('role_users_id'), $request->input('company_id'))) {
                        $validator->errors()->add('role_users_id', __('The selected role does not belong to the selected branch.'));
                    }
                    if ($request->boolean('pf_enabled') && !preg_match('/^\d{12}$/', (string) $request->uan_number)) {
                        $validator->errors()->add('uan_number', __('UAN number (12 digits) is required when PF is enabled.'));
                    }
                });

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()->all()]);
                }

                $empLimit = \App\Services\SubscriptionService::effectiveEmployeeLimit((int) $request->company_id);
                if ($empLimit !== null && Employee::where('company_id', $request->company_id)->where('id', '!=', $employee ?? 0)->count() >= $empLimit) {
                    return response()->json([
                        'errors' => [__('You have reached your limit (:limit employees). Please upgrade or customize your subscription.', ['limit' => $empLimit])]
                    ]);
                }

                $data = [];
                $data['first_name'] = $request->first_name;
                $data['last_name'] = $request->last_name;
                $data['staff_id'] = $request->staff_id;
                $data['date_of_birth'] = $request->date_of_birth;
                $data['gender'] = $request->gender;
                $data['department_id'] = $request->department_id;
                $data['company_id'] = $request->company_id;
                $data['designation_id'] = $request->designation_id;
                $reportingVal = $request->input('reporting_to') ?? $request->input('reporting_head_id');
                $data['reporting_to'] = !empty($reportingVal) ? (int) $reportingVal : null;
                $data['office_shift_id'] = $request->office_shift_id;
                $data['status_id'] = $request->status_id;
                $data['marital_status'] = $request->marital_status;
                if ($request->joining_date) {
                    $data['joining_date'] = $request->joining_date;
                }

                if ($request->exit_date) {
                    $data['exit_date'] = $request->exit_date;
                }
                // else {
                //     $data['exit_date'] = NULL;
                // }

                $data['address'] = $request->address;
                $data['city'] = $request->city;
                $data['state'] = $request->state;
                $data['country'] = $request->country;
                $data['zip_code'] = $request->zip_code;
                $data = $this->applyDerivedPayrollFields($data, $request);

                $bank_account_data = [];
                if ($request->bank_name || $request->account_number) {
                    $bank_account_data['bank_name'] = $request->bank_name;
                    $bank_account_data['account_number'] = $request->account_number;
                    $bank_account_data['bank_code'] = $request->ifsc_code;
                    $bank_account_data['bank_branch'] = $request->branch_name;
                    $bank_account_data['account_title'] = $request->account_type;
                }

                $data['email'] = strtolower(trim($request->email));
                $data['role_users_id'] = $request->role_users_id;
                $data['contact_no'] = $request->contact_no;
                $data['attendance_type'] = $request->attendance_type;
                $data['is_active'] = 1;

                //Leave Calculation
                // $employee_leave_info = Employee::find($employee);
                // if ($employee_leave_info->total_leave==0) {
                // 	$data['total_leave'] = $request->total_leave;
                // 	$data['remaining_leave'] = $request->total_leave;
                // }
                // elseif ($request->total_leave > $employee_leave_info->total_leave) {
                // 	$data['total_leave'] = $request->total_leave;
                // 	$data['remaining_leave'] = $request->remaining_leave + ($request->total_leave - $employee_leave_info->total_leave);
                // }
                // elseif ($request->total_leave < $employee_leave_info->total_leave) {
                // 	$data['total_leave']     = $request->total_leave;
                // 	$remaining_leave         = $request->remaining_leave - ($employee_leave_info->total_leave - $request->total_leave);
                //     $data['remaining_leave'] = $remaining_leave < 0 ? 0 : $remaining_leave;
                // }else {
                // 	$data['total_leave'] = $request->total_leave;
                // 	$data['remaining_leave'] = $employee_leave_info->remaining_leave;
                // }

                $user = [];
                $user['first_name'] = $request->first_name;
                $user['last_name'] = $request->last_name;
                $user['username'] = strtolower(trim($request->username));
                $user['email'] = strtolower(trim($request->email));
                $user['role_users_id'] = $request->role_users_id;
                $user['company_id'] = $request->company_id;
                $user['contact_no'] = $request->contact_no;
                $user['is_active'] = 1;
                $user['userType'] = 'employee';

                $existingEmployee = Employee::find($employee);
                $previousCompanyId = $existingEmployee?->company_id;

                DB::beginTransaction();
                try {
                    User::whereId($employee)->update($user);
                    $updatedEmployee = employee::find($employee);
                    $updatedEmployee->update($data);

                    if (!empty($bank_account_data)) {
                        EmployeeBankAccount::updateOrCreate(
                            ['employee_id' => $employee],
                            $bank_account_data
                        );
                    }

                    $usertest = User::find($employee); //--new--
                    $role = \App\Models\Role::find($data['role_users_id']);
                    if ($role) {
                        $usertest->syncRoles($role);
                    } //--new--

                    if ($previousCompanyId != $data['company_id']) {
                        $this->initializeLeaveBalancesForEmployee($updatedEmployee->fresh());
                    } else {
                        $this->syncEmployeeLeaveTypeDetailFromMasters($updatedEmployee->fresh());
                    }

                    DB::commit();
                } catch (Exception $e) {
                    DB::rollback();

                    return response()->json(['error' => $e->getMessage()]);
                } catch (Throwable $e) {
                    DB::rollback();

                    return response()->json(['error' => $e->getMessage()]);
                }

                return response()->json(['success' => __('Data Added successfully.')]);
            }
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function passwordUpdate(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            if (request()->ajax()) {
                $validator = Validator::make(
                    $request->only('password', 'password_confirmation'),
                    [
                        'password' => 'required|min:4|confirmed',
                    ]
                );

                if ($validator->fails()) {
                    return response()->json(['errors' => $validator->errors()->all()]);
                }

                $empLimit = \App\Services\SubscriptionService::effectiveEmployeeLimit((int) $request->company_id);
                if ($empLimit !== null && Employee::where('company_id', $request->company_id)->where('id', '!=', $employee)->count() >= $empLimit) {
                    return response()->json([
                        'errors' => [__('You have reached your limit (:limit employees). Please upgrade or customize your subscription.', ['limit' => $empLimit])]
                    ]);
                }

                DB::beginTransaction();
                try {
                    $user = User::findOrFail($employee);
                    $user->password = bcrypt($request->password);
                    $user->save();
                    DB::commit();
                } catch (Exception $e) {
                    DB::rollback();
                    return response()->json(['error' => $e->getMessage()]);
                } catch (Throwable $e) {
                    DB::rollback();
                    return response()->json(['error' => $e->getMessage()]);
                }

                return response()->json(['success' => __('Password updated successfully.')]);
            }
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function socialProfileShow(Employee $employee)
    {
        return view('employee.social_profile.index', compact('employee'));
    }

    public function storeSocialInfo(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee) {
            $data = [];
            $data['fb_id'] = $request->fb_id;
            $data['twitter_id'] = $request->twitter_id;
            $data['linkedIn_id'] = $request->linkedIn_id;
            $data['whatsapp_id'] = $request->whatsapp_id;
            $data['skype_id'] = $request->skype_id;

            Employee::whereId($employee)->update($data);

            return response()->json(['success' => __('Data is successfully updated')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function indexProfilePicture(Employee $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {
            return view('employee.profile_picture.index', compact('employee'));
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function storeProfilePicture(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee') || $logged_user->id == $employee) {

            $data = [];
            $photo = $request->profile_photo;
            $file_name = null;

            if (isset($photo)) {
                $new_user = $request->employee_username;
                if ($photo->isValid()) {
                    $file_name = preg_replace('/\s+/', '', $new_user) . '_' . time() . '.' . $photo->getClientOriginalExtension();
                    $photo->storeAs('profile_photos', $file_name);
                    $data['profile_photo'] = $file_name;
                }
            }

            $this->unlink($employee);

            User::whereId($employee)->update($data);

            return response()->json(['success' => 'Data is successfully updated', 'profile_picture' => $file_name]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function setSalary(Employee $employee)
    {
        $logged_user = auth()->user();
        if ($logged_user->can('modify-details-employee')) {
            return view('employee.salary.index', compact('employee'));
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function storeSalary(Request $request, $employee)
    {
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {

            $validator = Validator::make(
                $request->only(
                    'payslip_type',
                    'basic_salary'
                ),
                [
                    'basic_salary' => 'required|numeric',
                    'payslip_type' => 'required',
                ]
            );

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            DB::beginTransaction();
            try {
                Employee::updateOrCreate(['id' => $employee], [
                    'payslip_type' => $request->payslip_type,
                    'basic_salary' => $request->basic_salary
                ]);
                DB::commit();
            } catch (Exception $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            } catch (Throwable $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            }

            return response()->json(['success' => __('Data Added successfully.')]);
        }

        return response()->json(['error' => __('You are not authorized')]);
    }

    public function employeesPensionUpdate(Request $request, $employee)
    {
        //return response()->json('ok');
        $logged_user = auth()->user();

        if ($logged_user->can('modify-details-employee')) {

            $validator = Validator::make(
                $request->only('pension_type', 'pension_amount'),
                [
                    'pension_type' => 'required',
                    'pension_amount' => 'required|numeric',
                ]
            );

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()->all()]);
            }

            DB::beginTransaction();
            try {
                Employee::updateOrCreate(['id' => $employee], [
                    'pension_type' => $request->pension_type,
                    'pension_amount' => $request->pension_amount
                ]);
                DB::commit();
            } catch (Exception $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            } catch (Throwable $e) {
                DB::rollback();

                return response()->json(['error' => $e->getMessage()]);
            }

            return response()->json(['success' => __('Data Added successfully.')]);
        }

        return response()->json(['success' => __('You are not authorized')]);
    }

    public function import()
    {

        if (auth()->user()->can('import-employee')) {
            return view('employee.import');
        }

        return abort(404, __('You are not authorized'));
    }

    public function importPost()
    {

        if (!env('USER_VERIFIED')) {
            $this->setErrorMessage('This feature is disabled for demo!');

            return redirect()->back();
        }
        try {
            Excel::queueImport(new UsersImport(auth()->user()), request()->file('file'));
        } catch (ValidationException $e) {
            $failures = $e->failures();

            return view('employee.importError', compact('failures'));
        }

        $this->setSuccessMessage(__('Imported Successfully'));

        return back();
    }

    public function importPreview(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($request->file('file')->getRealPath());
        $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($sheetData) < 2) {
            $this->setErrorMessage(__('The uploaded file has no data rows.'));
            return redirect()->back();
        }

        $rawHeaders = array_shift($sheetData);
        $headers = array_map(function ($h) {
            return strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $h), '_'));
        }, $rawHeaders);

        $rows = [];
        foreach ($sheetData as $row) {
            if (empty(array_filter($row, fn ($v) => $v !== null && $v !== ''))) {
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = $row[$idx] ?? '';
                }
            }
            $rows[] = $assoc;
        }

        $headers = array_values(array_filter($headers, fn ($h) => $h !== ''));
        $rules = (new UsersImport(auth()->user()))->rules();
        $rowErrors = [];
        foreach ($rows as $index => $row) {
            $validator = Validator::make($row, $rules);
            if ($validator->fails()) {
                $rowErrors[$index] = $validator->errors()->all();
            }
        }

        return view('employee.import_preview', compact('rows', 'headers', 'rowErrors'));
    }

    public function importConfirm(Request $request)
    {
        if (!env('USER_VERIFIED')) {
            $this->setErrorMessage('This feature is disabled for demo!');
            return redirect()->route('employees.import');
        }

        $rows = array_values($request->input('rows', []));
        if (empty($rows)) {
            $this->setErrorMessage(__('No rows to import.'));
            return redirect()->route('employees.import');
        }

        $headers = array_keys($rows[0] ?? []);
        $importer = new UsersImport(auth()->user());
        $rules = $importer->rules();
        $rowErrors = [];
        $failedRows = [];
        $importedCount = 0;

        foreach ($rows as $index => $row) {
            $validator = Validator::make($row, $rules);
            if ($validator->fails()) {
                $newIdx = count($failedRows);
                $failedRows[] = $row;
                $rowErrors[$newIdx] = $validator->errors()->all();
                continue;
            }

            try {
                $employee = $importer->model($row);
                if ($employee) {
                    $employee->save();
                    $importedCount++;
                }
            } catch (\Throwable $e) {
                $newIdx = count($failedRows);
                $failedRows[] = $row;
                $rowErrors[$newIdx] = [$e->getMessage()];
            }
        }

        if (!empty($rowErrors)) {
            $rows = $failedRows;
            $successMessage = $importedCount > 0 ? __(':count employee(s) imported. Please fix the remaining row(s) below.', ['count' => $importedCount]) : null;
            return view('employee.import_preview', compact('rows', 'headers', 'rowErrors', 'successMessage'));
        }

        $this->setSuccessMessage(__(':count employees imported successfully.', ['count' => $importedCount]));
        return redirect()->route('employees.import');
    }

    public function employeePDF($id)
    {
        $employee = Employee::with('user:id,profile_photo,username', 'company:id,company_name', 'department:id,department_name', 'designation:id,designation_name', 'officeShift:id,name', 'role:id,name')
            ->where('id', $id)
            ->first()
            ->toArray();

        PDF::setOptions(['dpi' => 10, 'defaultFont' => 'sans-serif', 'tempDir' => storage_path('temp')]);
        $pdf = PDF::loadView('employee.pdf', $employee);
        return $pdf->download('employee.pdf');

        // return $pdf->stream();
    }

    public function fetchEmployees(Request $request)
    {
        $company_id = $request->company_id;
        $employees = Employee::where('company_id', $company_id)->where('is_active', 1)->get();
        $options = '<option value="">Select Reporting Head</option>';
        foreach ($employees as $employee) {
            $options .= '<option value="' . $employee->id . '">' . $employee->full_name . '</option
            >';
        }

        return response()->json($options);
    }

    // protected function initializeLeaveBalancesForEmployee($employee)
    // {
    //     $currentYear = Carbon::now()->year;

    //     // Parse joining date to calculate pro-rata accurately
    //     $joiningDate = $employee->joining_date ? Carbon::parse($employee->joining_date) : Carbon::now();

    //     // Check if the employee joined in the current year
    //     $isNewJoinerThisYear = ($joiningDate->year === $currentYear);

    //     $joiningMonth = $joiningDate->month;

    //     // Calculate remaining units of the year (inclusive of joining month)
    //     $remainingMonths = $isNewJoinerThisYear ? (12 - $joiningMonth + 1) : 12;
    //     $remainingQuarters = $isNewJoinerThisYear ? ceil($remainingMonths / 3) : 4;

    //     // Fetch leave types for the employee's company along with global (null) leave types
    //     $leaveTypes = LeaveType::where('company_id', $employee->company_id)
    //         ->orWhereNull('company_id')
    //         ->get();

    //     DB::beginTransaction();

    //     try {
    //         foreach ($leaveTypes as $leaveType) {
    //             $openingBalance = 0;
    //             $allocationValue = (float) $leaveType->allocation_value;

    //             // 1. Accrual-based leaves do not receive an upfront opening balance 
    //             // They accumulate periodically based on a separate cron/job
    //             if (!$leaveType->is_accrual_based) {

    //                 // 2. Determine base balance according to allocation_frequency
    //                 switch ($leaveType->allocation_frequency) {

    //                     case 'onboarding':
    //                         // Onboarding leaves are provided only during the joining year
    //                         if ($isNewJoinerThisYear) {
    //                             if ($leaveType->pro_rata_applicable) {
    //                                 $openingBalance = ($allocationValue / 12) * $remainingMonths;
    //                             } else {
    //                                 $openingBalance = $allocationValue;
    //                             }
    //                         } else {
    //                             $openingBalance = 0; // Already given in their joining year
    //                         }
    //                         break;

    //                     case 'monthly':
    //                         // Monthly: allocate upfront for the expected remaining months of the year
    //                         // E.g., if joined in July (7th month), 6 months remaining -> receives 6/12 of allocation.
    //                         if ($leaveType->pro_rata_applicable || $isNewJoinerThisYear) {
    //                             $openingBalance = ($allocationValue / 12) * $remainingMonths;
    //                         } else {
    //                             $openingBalance = $allocationValue; // Full year for existing employees
    //                         }
    //                         break;

    //                     case 'quarterly':
    //                         // Quarterly: allocate upfront for the expected remaining quarters
    //                         // E.g., joined in May (Q2), 3 quarters remaining (Q2, Q3, Q4) -> receives 3/4 of allocation.
    //                         if ($leaveType->pro_rata_applicable || $isNewJoinerThisYear) {
    //                             $openingBalance = ($allocationValue / 4) * $remainingQuarters;
    //                         } else {
    //                             $openingBalance = $allocationValue; // Full year for existing employees
    //                         }
    //                         break;

    //                     case 'yearly':
    //                     default:
    //                         // Yearly: full allocation, checked against pro-rata if joining mid-year
    //                         if ($isNewJoinerThisYear && $leaveType->pro_rata_applicable) {
    //                             $openingBalance = ($allocationValue / 12) * $remainingMonths;
    //                         } else {
    //                             $openingBalance = $allocationValue;
    //                         }
    //                         break;
    //                 }
    //             }

    //             // Round to 2 decimal places to avoid floating point precision issues
    //             $openingBalance = round($openingBalance, 2);

    //             // 3. Upsert the calculated balances for the specific year
    //             DB::table('employee_leave_balances')->updateOrInsert(
    //                 [
    //                     'employee_id' => $employee->id,
    //                     'leave_type_id' => $leaveType->id,
    //                     'year' => $currentYear,
    //                 ],
    //                 [
    //                     'opening_balance' => DB::raw("IF(used > 0, opening_balance, $openingBalance)"), // Prevent overriding if already used
    //                     'remaining' => DB::raw("IF(used > 0, $openingBalance - used, $openingBalance)"), // Recalculate remaining based on new opening balance
    //                     'updated_at' => now(),
    //                 ]
    //             );
    //         }

    //         DB::commit();
    //     } catch (Exception $e) {
    //         DB::rollBack();
    //         throw $e;
    //     }
    // }

    protected function initializeLeaveBalancesForEmployee($employee)
    {
        $currentYear = Carbon::now()->year;

        $joiningDate = $employee->joining_date
            ? Carbon::parse($employee->joining_date)
            : Carbon::now();

        $isNewJoinerThisYear = ($joiningDate->year === $currentYear);

        // Day-based pro-rata (more accurate)
        $yearEnd = Carbon::create($currentYear, 12, 31);
        $daysInYear = $joiningDate->isLeapYear() ? 366 : 365;
        $remainingDays = $joiningDate->diffInDays($yearEnd) + 1;
        $proRataFactor = $remainingDays / $daysInYear;

        // Quarter calculation (accurate)
        $joiningMonth = $joiningDate->month;
        $currentQuarter = ceil($joiningMonth / 3);
        $remainingQuarters = 4 - $currentQuarter + 1;

        $leaveTypes = LeaveType::where('company_id', $employee->company_id)
            ->orWhereNull('company_id')
            ->get();

        DB::beginTransaction();

        try {
            foreach ($leaveTypes as $leaveType) {

                $allocationValue = (float) $leaveType->allocation_value;
                $openingBalance = 0;

                // Fetch existing record (safer than DB::raw)
                $existing = DB::table('employee_leave_balances')
                    ->where('employee_id', $employee->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('year', $currentYear)
                    ->first();

                // Prevent overriding if already used
                if ($existing && $existing->used > 0) {
                    continue;
                }

                // 🚫 Accrual-based leaves → NO upfront allocation
                if ($leaveType->is_accrual_based) {
                    $openingBalance = 0;
                } else {

                    switch ($leaveType->allocation_frequency) {

                        case 'onboarding':
                            // Only once in joining year
                            if ($isNewJoinerThisYear && !$existing) {
                                if ($leaveType->pro_rata_applicable) {
                                    $openingBalance = $allocationValue * $proRataFactor;
                                } else {
                                    $openingBalance = $allocationValue;
                                }
                            }
                            break;

                        case 'monthly':
                            // If NOT accrual-based → allow upfront pro-rata
                            if ($leaveType->pro_rata_applicable && $isNewJoinerThisYear) {
                                $openingBalance = $allocationValue * $proRataFactor;
                            } else {
                                $openingBalance = $allocationValue;
                            }
                            break;

                        case 'quarterly':
                            if ($leaveType->pro_rata_applicable && $isNewJoinerThisYear) {
                                $openingBalance = ($allocationValue / 4) * $remainingQuarters;
                            } else {
                                $openingBalance = $allocationValue;
                            }
                            break;

                        case 'yearly':
                        default:
                            if ($leaveType->pro_rata_applicable && $isNewJoinerThisYear) {
                                $openingBalance = $allocationValue * $proRataFactor;
                            } else {
                                $openingBalance = $allocationValue;
                            }
                            break;
                    }
                }

                $openingBalance = round($openingBalance, 2);

                // Calculate remaining
                $used = $existing->used ?? 0;
                $remaining = max($openingBalance - $used, 0);

                DB::table('employee_leave_balances')->updateOrInsert(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'year' => $currentYear,
                    ],
                    [
                        'opening_balance' => $openingBalance,
                        'remaining' => $remaining,
                        'updated_at' => now(),
                    ]
                );
            }

            $this->syncEmployeeLeaveTypeDetailFromMasters($employee);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    protected function syncEmployeeLeaveTypeDetailFromMasters(Employee $employee): void
    {
        $currentYear = Carbon::now()->year;

        $leaveTypes = LeaveType::query()
            ->where(function ($q) use ($employee) {
                $q->where('company_id', $employee->company_id)
                    ->orWhereNull('company_id');
            })
            ->get();

        if ($leaveTypes->isEmpty()) {
            return;
        }

        $dataLeaveType = [];
        foreach ($leaveTypes as $leaveType) {
            $balance = DB::table('employee_leave_balances')
                ->where('employee_id', $employee->id)
                ->where('leave_type_id', $leaveType->id)
                ->where('year', $currentYear)
                ->first();

            $allocated = $balance
                ? (float) $balance->opening_balance
                : (float) ($leaveType->allocation_value ?: $leaveType->allocated_day);

            $remaining = $balance
                ? (float) $balance->remaining
                : $allocated;

            $dataLeaveType[] = [
                'leave_type_id' => $leaveType->id,
                'leave_type' => $leaveType->leave_type,
                'allocated_day' => round($allocated, 2),
                'remaining_allocated_day' => round(max($remaining, 0), 2),
            ];
        }

        EmployeeLeaveTypeDetail::updateOrCreate(
            ['employee_id' => $employee->id],
            ['leave_type_detail' => serialize($dataLeaveType)]
        );
    }
}
