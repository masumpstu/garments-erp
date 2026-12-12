<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\LeaveType;
use App\Models\WageGrade;
use App\Services\LeaveService;
use App\Services\SalaryService;
use App\Support\Excel;
use App\Support\Options;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public const FILTERS = ['factory_id', 'unit_id', 'department_id', 'section_id', 'line_id', 'designation_id', 'wage_grade_id', 'status', 'employee_type', 'salary_type', 'gender'];

    public static function filtered(Request $r)
    {
        $q = Employee::query()->with('designation', 'line', 'department', 'section', 'unit');
        foreach (self::FILTERS as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->$f);
            }
        }
        if (! $r->filled('status') && ! $r->boolean('all')) {
            $q->active();
        }
        if ($s = trim((string) $r->q)) {
            $q->where(fn ($w) => $w->where('employee_code', 'like', "%$s%")->orWhere('name', 'like', "%$s%")->orWhere('name_bn', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%")->orWhere('nid', 'like', "%$s%")->orWhere('punch_card_no', 'like', "%$s%"));
        }

        return $q->orderBy('employee_code');
    }

    public static function exportColumns(): array
    {
        return [
            'employee_code' => 'ID', 'punch_card_no' => 'Card no', 'name' => 'Name', 'name_bn' => 'Name (Bangla)', 'father_name' => "Father's name", 'mother_name' => "Mother's name",
            'gender' => 'Gender', 'dob' => 'Date of birth', 'nid' => 'NID', 'phone' => 'Mobile', 'joining_date' => 'Joining date', 'employee_type' => 'Type', 'salary_type' => 'Salary type',
            'status' => 'Status', 'factory' => 'Factory', 'unit' => 'Unit', 'department' => 'Department', 'section' => 'Section', 'line' => 'Line', 'designation' => 'Designation', 'grade' => 'Grade',
            'gross' => 'Gross', 'payment_method' => 'Payment method', 'bank_account' => 'Bank account', 'mobile_bank_no' => 'bKash/Nagad no', 'present_address' => 'Present address', 'permanent_address' => 'Permanent address',
        ];
    }

    public function index(Request $r)
    {
        $q = static::filtered($r);
        if ($r->get('export')) {
            $cols = static::exportColumns();
            $rows = $q->with('factory', 'wageGrade')->get()->map(function ($e) use ($cols) {
                $sal = $e->currentSalary();
                $row = [];
                foreach (array_keys($cols) as $k) {
                    $row[] = match ($k) {
                        'factory', 'unit', 'department', 'section', 'line', 'designation' => $e->$k?->name,
                        'grade' => $e->wageGrade?->name,
                        'gross' => $sal?->gross,
                        'dob', 'joining_date' => $e->$k?->toDateString(),
                        default => $e->$k,
                    };
                }

                return $row;
            });

            return Excel::download('employees-'.now()->format('Ymd'), array_map('__', array_values($cols)), $rows, $r->get('export'));
        }

        return view('hr.employees.index', ['rows' => $q->paginate((int) $r->get('per_page', 25))->withQueryString(), 'count' => (clone $q)->count()]);
    }

    public function create()
    {
        $e = new Employee(['joining_date' => now(), 'employee_code' => SalaryService::nextCode(), 'status' => 'probation', 'employee_type' => 'worker', 'salary_type' => 'fixed', 'payment_method' => 'cash', 'stamp_applicable' => true, 'gender' => 'female']);

        return view('hr.employees.form', ['e' => $e, 'salary' => null]);
    }

    public function edit(Employee $employee)
    {
        return view('hr.employees.form', ['e' => $employee, 'salary' => $employee->currentSalary()]);
    }

    public function show(Employee $employee)
    {
        $employee->load('documents', 'salaries', 'hrActions', 'factory', 'unit', 'department', 'section', 'line', 'designation', 'wageGrade', 'shift');
        $balances = LeaveType::all()->map(fn ($t) => ['type' => $t] + LeaveService::balance($employee, $t));
        $att = $employee->attendance()->where('date', '>=', now()->subDays(30)->toDateString())->orderByDesc('date')->get();

        return view('hr.employees.show', ['e' => $employee, 'balances' => $balances, 'attendance' => $att, 'leaves' => $employee->leaves()->with('leaveType')->latest()->limit(10)->get()]);
    }

    protected function rules(?Employee $e = null): array
    {
        $min = (int) setting('min_age', 18);

        return [
            'employee_code' => ['required', 'max:40', Rule::unique('employees')->ignore($e?->id)],
            'punch_card_no' => 'nullable|max:40',
            'name' => 'required|max:190', 'name_bn' => 'nullable|max:190',
            'father_name' => 'nullable|max:190', 'mother_name' => 'nullable|max:190', 'spouse_name' => 'nullable|max:190',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'joining_date' => 'required|date',
            'nid' => 'nullable|max:30', 'birth_cert_no' => 'nullable|max:30', 'blood_group' => 'nullable|max:5', 'religion' => 'nullable|max:20', 'marital_status' => 'nullable|max:20',
            'phone' => 'nullable|max:20', 'email' => 'nullable|email',
            'present_address' => 'nullable', 'permanent_address' => 'nullable',
            'factory_id' => 'nullable|integer', 'unit_id' => 'nullable|integer', 'department_id' => 'nullable|integer', 'section_id' => 'nullable|integer',
            'line_id' => 'nullable|integer', 'designation_id' => 'nullable|integer', 'wage_grade_id' => 'nullable|integer', 'shift_id' => 'nullable|integer',
            'employee_type' => 'required|in:worker,staff', 'salary_type' => 'required|in:fixed,piece', 'status' => 'required|in:probation,active,separated',
            'probation_end_date' => 'nullable|date', 'confirmation_date' => 'nullable|date',
            'nominee_name' => 'nullable|max:190', 'nominee_relation' => 'nullable|max:60', 'nominee_nid' => 'nullable|max:30', 'nominee_phone' => 'nullable|max:20', 'nominee_share_pct' => 'nullable|numeric|between:0,100',
            'payment_method' => 'required|in:cash,bank,bkash,nagad,rocket',
            'bank_name' => 'nullable|max:100', 'bank_branch' => 'nullable|max:100', 'bank_account' => 'nullable|max:40', 'mobile_bank_no' => 'nullable|max:20',
            'tax_monthly' => 'nullable|numeric|min:0', 'stamp_applicable' => 'boolean',
            'photo' => 'nullable|image|max:2048',
            'education' => 'nullable|array', 'experience' => 'nullable|array',
            'gross' => 'nullable|numeric|min:0',
            'basic' => 'nullable|numeric|min:0', 'house_rent' => 'nullable|numeric|min:0', 'medical' => 'nullable|numeric|min:0', 'conveyance' => 'nullable|numeric|min:0', 'food' => 'nullable|numeric|min:0', 'other' => 'nullable|numeric|min:0',
            'salary_effective' => 'nullable|date',
        ];
    }

    protected function ageCheck(array $data): ?string
    {
        $min = (int) setting('min_age', 18);
        $age = Carbon::parse($data['dob'])->diffInYears(Carbon::parse($data['joining_date']));

        return $age < $min ? __('Joining blocked: age on joining date is :age years. Minimum age is :min years.', ['age' => n((int) $age), 'min' => n($min)]) : null;
    }

    public function store(Request $r)
    {
        $data = $r->validate($this->rules());
        if ($err = $this->ageCheck($data)) {
            return back()->withInput()->withErrors(['dob' => $err]);
        }
        $e = DB::transaction(function () use ($r, $data) {
            $e = new Employee();
            $this->fill($e, $r, $data);
            $e->probation_end_date ??= $e->joining_date->copy()->addMonths((int) setting($e->employee_type === 'staff' ? 'probation_months_staff' : 'probation_months_worker'));
            $e->save();
            $this->saveSalary($e, $r, $e->joining_date->toDateString());

            return $e;
        });

        return redirect()->route('employees.show', $e)->with('ok', __('Employee saved.'));
    }

    public function update(Request $r, Employee $employee)
    {
        $data = $r->validate($this->rules($employee));
        if ($err = $this->ageCheck($data)) {
            return back()->withInput()->withErrors(['dob' => $err]);
        }
        DB::transaction(function () use ($r, $data, $employee) {
            $this->fill($employee, $r, $data);
            $employee->save();
            $this->saveSalary($employee, $r, $r->input('salary_effective') ?: ($employee->currentSalary()?->effective_from?->toDateString() ?? $employee->joining_date->toDateString()));
        });

        return redirect()->route('employees.show', $employee)->with('ok', __('Employee saved.'));
    }

    protected function fill(Employee $e, Request $r, array $data): void
    {
        $skip = ['photo', 'gross', 'basic', 'house_rent', 'medical', 'conveyance', 'food', 'other', 'salary_effective'];
        $e->fill(collect($data)->except($skip)->all());
        $e->stamp_applicable = $r->boolean('stamp_applicable');
        $e->education = array_values(array_filter($r->input('education', []), fn ($x) => array_filter($x)));
        $e->experience = array_values(array_filter($r->input('experience', []), fn ($x) => array_filter($x)));
        if ($r->hasFile('photo')) {
            $e->photo = $r->file('photo')->store('employees', 'public');
        }
    }

    protected function saveSalary(Employee $e, Request $r, string $date): void
    {
        $gross = (float) $r->input('gross');
        if ($gross <= 0 && $e->wage_grade_id) {
            $gross = (float) (WageGrade::find($e->wage_grade_id)?->versionOn($date)?->gross ?? 0);
        }
        if ($gross <= 0) {
            return;
        }
        $custom = null;
        if ($r->filled('basic')) {
            $custom = ['basic' => (float) $r->basic, 'house_rent' => (float) $r->house_rent, 'medical' => (float) $r->medical, 'conveyance' => (float) $r->conveyance, 'food' => (float) $r->food, 'other' => (float) $r->other];
        }
        $cur = $e->salaryOn($date);
        if ($cur && abs($cur->gross - $gross) < 0.01 && ! $custom) {
            return;
        }
        SalaryService::assign($e, $gross, $date, $custom ? 'custom' : 'grade', null, $custom);
    }

    public function destroy(Employee $employee)
    {
        if ($employee->attendance()->exists() || \App\Models\PayrollItem::where('employee_id', $employee->id)->exists()) {
            return back()->with('err', __('This employee has attendance or payroll records. Use Separation instead of deleting.'));
        }
        $employee->delete();

        return redirect()->route('employees.index')->with('ok', __('Employee deleted.'));
    }

    public function uploadDocument(Request $r, Employee $employee)
    {
        $r->validate(['title' => 'required|max:120', 'file' => 'required|file|max:5120', 'expiry_date' => 'nullable|date']);
        $employee->documents()->create(['title' => $r->title, 'file_path' => $r->file('file')->store('employee-docs', 'public'), 'expiry_date' => $r->expiry_date]);

        return back()->with('ok', __('Document uploaded.'));
    }

    public function deleteDocument(Employee $employee, EmployeeDocument $document)
    {
        abort_unless($document->employee_id === $employee->id, 404);
        \Storage::disk('public')->delete($document->file_path);
        $document->delete();

        return back()->with('ok', __('Document deleted.'));
    }

    public function import(Request $r)
    {
        $r->validate(['file' => 'required|file|mimes:xlsx,csv,txt']);
        $rows = Excel::read($r->file('file')->getRealPath());
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $maps = [
            'factory_id' => Options::factories(), 'unit_id' => Options::units(), 'department_id' => Options::departments(), 'section_id' => Options::sections(),
            'line_id' => Options::lines(), 'designation_id' => Options::designations(), 'wage_grade_id' => Options::grades(),
        ];
        $ok = 0;
        $errors = [];
        foreach ($rows as $i => $row) {
            $d = @array_combine($head, array_pad(array_slice($row, 0, count($head)), count($head), null));
            if (! $d || empty($d['name'])) {
                continue;
            }
            foreach ($maps as $k => $opts) {
                $key = str_replace('_id', '', $k);
                $val = $d[$k] ?? $d[$key] ?? null;
                if ($val !== null && ! is_numeric($val)) {
                    $val = array_search(trim($val), $opts) ?: null;
                }
                $d[$k] = $val;
            }
            try {
                $data = [
                    'employee_code' => $d['employee_code'] ?? SalaryService::nextCode(), 'name' => $d['name'], 'name_bn' => $d['name_bn'] ?? null,
                    'father_name' => $d['father_name'] ?? null, 'mother_name' => $d['mother_name'] ?? null, 'gender' => strtolower($d['gender'] ?? 'female'),
                    'dob' => $d['dob'] ?? null, 'joining_date' => $d['joining_date'] ?? now()->toDateString(), 'nid' => $d['nid'] ?? null, 'phone' => $d['phone'] ?? null,
                    'punch_card_no' => $d['punch_card_no'] ?? null, 'employee_type' => $d['employee_type'] ?? 'worker', 'salary_type' => $d['salary_type'] ?? 'fixed',
                    'payment_method' => $d['payment_method'] ?? 'cash', 'mobile_bank_no' => $d['mobile_bank_no'] ?? null, 'bank_account' => $d['bank_account'] ?? null,
                    'present_address' => $d['present_address'] ?? null, 'permanent_address' => $d['permanent_address'] ?? null, 'status' => 'active',
                ] + collect($d)->only(array_keys($maps))->all();
                if (! $data['dob'] || $this->ageCheck($data)) {
                    $errors[] = __('Row :n: age check failed or date of birth missing', ['n' => $i + 2]);
                    continue;
                }
                $e = Employee::updateOrCreate(['employee_code' => $data['employee_code']], $data);
                if (! empty($d['gross'])) {
                    SalaryService::assign($e, (float) $d['gross'], Carbon::parse($data['joining_date'])->toDateString());
                }
                $ok++;
            } catch (\Throwable $ex) {
                $errors[] = __('Row :n', ['n' => $i + 2]).': '.\Str::limit($ex->getMessage(), 120);
            }
        }

        return back()->with('ok', __(':n employees imported.', ['n' => n($ok)]))->with('import_errors', array_slice($errors, 0, 30));
    }

    public function template()
    {
        $cols = ['employee_code', 'punch_card_no', 'name', 'name_bn', 'father_name', 'mother_name', 'gender', 'dob', 'joining_date', 'nid', 'phone', 'employee_type', 'salary_type', 'factory', 'unit', 'department', 'section', 'line', 'designation', 'wage_grade', 'gross', 'payment_method', 'mobile_bank_no', 'bank_account', 'present_address', 'permanent_address'];

        return Excel::download('employee-import-template', $cols, [['00001', '1001', 'Rahima Akter', 'রহিমা আক্তার', 'Abdul Karim', 'Amena Begum', 'female', '2000-05-14', '2026-12-01', '1990123456789', '01700000000', 'worker', 'fixed', '', '', '', '', '', '', 'Grade-4', '17000', 'bkash', '01700000000', '', 'Tongi, Gazipur', 'Rangpur']], 'xlsx');
    }

    public function idCards(Request $r)
    {
        $rows = $r->filled('ids') ? Employee::whereIn('id', (array) $r->ids)->with('designation', 'department', 'line')->get() : ($r->boolean('print') ? static::filtered($r)->limit(500)->get() : collect());

        return view('hr.employees.id-cards', ['rows' => $rows]);
    }

    public function wageGrades()
    {
        return view('hr.wage-grades', ['grades' => WageGrade::with(['versions' => fn ($q) => $q->orderByDesc('effective_from')])->withCount(['employees' => fn ($q) => $q->active()])->orderBy('sort')->get()]);
    }
}
