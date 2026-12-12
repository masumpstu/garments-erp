<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\HrAction;
use App\Services\SalaryService;
use App\Support\Letters;
use App\Support\Options;
use App\Support\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrActionController extends Controller
{
    public const TYPES = ['confirmation', 'promotion', 'increment', 'transfer', 'showcause', 'warning'];

    public function index(Request $r)
    {
        $q = HrAction::with('employee.designation')->latest('effective_date')->latest('id');
        foreach (['type', 'status', 'employee_id'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->$f);
            }
        }
        $due = Employee::active()->where('status', 'probation')->whereNotNull('probation_end_date')->where('probation_end_date', '<=', now()->addDays(15))->orderBy('probation_end_date')->limit(50)->get();

        return view('hr.actions.index', ['rows' => $q->paginate(25)->withQueryString(), 'due' => $due]);
    }

    public function create(Request $r)
    {
        $emp = $r->employee_id ? Employee::with('designation', 'department', 'line')->find($r->employee_id) : null;

        return view('hr.actions.form', ['emp' => $emp, 'type' => $r->get('type', 'confirmation'), 'salary' => $emp?->currentSalary()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate([
            'employee_id' => 'required|exists:employees,id', 'type' => 'required|in:'.implode(',', self::TYPES), 'effective_date' => 'required|date',
            'reference_no' => 'nullable|max:60', 'designation_id' => 'nullable|integer', 'wage_grade_id' => 'nullable|integer', 'new_gross' => 'nullable|numeric|min:0',
            'increase' => 'nullable|numeric|min:0', 'increase_pct' => 'nullable|numeric|min:0', 'factory_id' => 'nullable|integer', 'unit_id' => 'nullable|integer',
            'department_id' => 'nullable|integer', 'section_id' => 'nullable|integer', 'line_id' => 'nullable|integer', 'allegation' => 'nullable|max:2000', 'letter_body' => 'nullable',
        ]);
        $e = Employee::with('designation', 'department', 'line')->findOrFail($data['employee_id']);
        $d = ['effective_date' => $data['effective_date']];
        switch ($data['type']) {
            case 'promotion':
                $d += ['designation_id' => $data['designation_id'] ?? null, 'wage_grade_id' => $data['wage_grade_id'] ?? null, 'new_gross' => $data['new_gross'] ?? null,
                    'old_designation_id' => $e->designation_id, 'old_gross' => $e->currentSalary()?->gross];
                $d['new_designation'] = ($des = Designation::find($d['designation_id'])) ? ($des->name_bn ?: $des->name) : '';
                break;
            case 'increment':
                $sal = $e->currentSalary();
                $inc = (float) ($data['increase'] ?? 0) ?: round(((float) ($data['increase_pct'] ?? setting('increment_percent'))) * (float) ($sal?->basic ?? 0) / 100, 0);
                $prev = SalaryService::incrementPreview($e, $inc, $data['effective_date']);
                $d += ['increase' => $inc, 'new_gross' => $prev['gross'] ?? null, 'old_gross' => $prev['old_gross'] ?? null];
                break;
            case 'transfer':
                $d += collect($data)->only(['factory_id', 'unit_id', 'department_id', 'section_id', 'line_id'])->filter()->all();
                $d['from'] = collect(['factory_id', 'unit_id', 'department_id', 'section_id', 'line_id'])->mapWithKeys(fn ($k) => [$k => $e->$k])->all();
                $parts = [];
                foreach (['factory_id' => Options::factories(), 'unit_id' => Options::units(), 'department_id' => Options::departments(), 'section_id' => Options::sections(), 'line_id' => Options::lines()] as $k => $o) {
                    if (! empty($d[$k])) {
                        $parts[] = $o[$d[$k]] ?? '';
                    }
                }
                $d['to_text'] = implode(', ', array_filter($parts));
                break;
            case 'showcause': case 'warning':
                $d['allegation'] = $data['allegation'] ?? '';
                break;
        }
        $a = HrAction::create([
            'employee_id' => $e->id, 'type' => $data['type'], 'effective_date' => $data['effective_date'],
            'reference_no' => $data['reference_no'] ?? strtoupper(substr($data['type'], 0, 3)).'/'.now()->format('Y').'/'.str_pad((string) (HrAction::count() + 1), 4, '0', STR_PAD_LEFT),
            'details' => $d, 'letter_body' => ($data['letter_body'] ?? null) ?: Letters::body($data['type'], $e, $d),
            'status' => in_array($data['type'], ['showcause', 'warning']) ? 'issued' : 'pending', 'created_by' => auth()->id(),
        ]);

        return redirect()->route('hr-actions.index')->with('ok', __('HR action saved.').' '.($a->status === 'pending' ? __('It takes effect after approval.') : ''));
    }

    public function update(Request $r, HrAction $hrAction)
    {
        $hrAction->update($r->validate(['letter_body' => 'required']));

        return back()->with('ok', __('Letter text saved.'));
    }

    public function approve(HrAction $hrAction)
    {
        abort_unless($hrAction->status === 'pending', 422);
        $e = Employee::findOrFail($hrAction->employee_id);
        $d = $hrAction->details ?? [];
        $date = $hrAction->effective_date->toDateString();
        DB::transaction(function () use ($hrAction, $e, $d, $date) {
            switch ($hrAction->type) {
                case 'confirmation':
                    $e->update(['status' => 'active', 'confirmation_date' => $date]);
                    break;
                case 'promotion':
                    $e->update(array_filter(['designation_id' => $d['designation_id'] ?? null, 'wage_grade_id' => $d['wage_grade_id'] ?? null]));
                    if (! empty($d['new_gross'])) {
                        SalaryService::assign($e->fresh(), (float) $d['new_gross'], $date, 'promotion');
                    }
                    break;
                case 'increment':
                    SalaryService::applyIncrement($e, (float) ($d['increase'] ?? 0), $date);
                    break;
                case 'transfer':
                    $e->update(collect($d)->only(['factory_id', 'unit_id', 'department_id', 'section_id', 'line_id'])->filter()->all());
                    break;
            }
            $hrAction->update(['status' => 'approved', 'approved_by' => auth()->id()]);
        });

        return back()->with('ok', __('Approved and applied to the employee.'));
    }

    public function reject(HrAction $hrAction)
    {
        $hrAction->update(['status' => 'rejected', 'approved_by' => auth()->id()]);

        return back()->with('ok', __('Rejected.'));
    }

    public function letter(HrAction $hrAction)
    {
        $e = Employee::with('designation', 'department', 'line')->findOrFail($hrAction->employee_id);

        return Pdf::view('pdf.letter', [
            'title' => Letters::title($hrAction->type), 'ref' => $hrAction->reference_no, 'date' => $hrAction->created_at,
            'to' => Letters::to($e), 'body' => $hrAction->letter_body, 'copyTo' => 'ব্যক্তিগত নথি, হিসাব বিভাগ',
        ], $hrAction->type.'-'.$e->employee_code);
    }

    public function destroy(HrAction $hrAction)
    {
        abort_if($hrAction->status === 'approved', 422, __('Approved actions cannot be deleted.'));
        $hrAction->delete();

        return back()->with('ok', __('Deleted.'));
    }
}
