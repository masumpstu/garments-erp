<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Services\SalaryService;
use App\Support\Letters;
use App\Support\Pdf;
use Illuminate\Support\Facades\DB;

class RecruitmentController extends Controller
{
    public function letter(JobApplication $application)
    {
        $split = $application->offered_gross ? SalaryService::split((float) $application->offered_gross, $application->wageGrade, $application->expected_joining) : null;

        return Pdf::view('pdf.letter', [
            'title' => Letters::title('appointment'), 'ref' => 'APP/'.now()->format('Y').'/'.str_pad((string) $application->id, 4, '0', STR_PAD_LEFT), 'date' => now(),
            'to' => "প্রতি,\n".($application->name_bn ?: $application->name)."\nপিতা: ".$application->father_name."\nঠিকানা: ".$application->address,
            'body' => Letters::appointment($application, $split), 'copyTo' => 'ব্যক্তিগত নথি',
        ], 'appointment-'.$application->id);
    }

    public function join(JobApplication $application)
    {
        if ($application->employee_id) {
            return redirect()->route('employees.edit', $application->employee_id);
        }
        $min = (int) setting('min_age', 18);
        $joinDate = $application->expected_joining ?? now();
        if (! $application->dob || $application->dob->diffInYears($joinDate) < $min) {
            return back()->with('err', __('Joining blocked: date of birth is missing or the person is under :n years.', ['n' => n($min)]));
        }
        $e = DB::transaction(function () use ($application, $joinDate) {
            $e = Employee::create([
                'employee_code' => SalaryService::nextCode(), 'name' => $application->name, 'name_bn' => $application->name_bn, 'father_name' => $application->father_name,
                'gender' => $application->gender, 'dob' => $application->dob, 'nid' => $application->nid, 'phone' => $application->phone, 'present_address' => $application->address,
                'joining_date' => $joinDate, 'designation_id' => $application->designation_id, 'department_id' => $application->department_id, 'wage_grade_id' => $application->wage_grade_id,
                'status' => 'probation', 'probation_end_date' => \Carbon\Carbon::parse($joinDate)->addMonths((int) setting('probation_months_worker')),
            ]);
            $gross = (float) ($application->offered_gross ?: $application->wageGrade?->versionOn($joinDate)?->gross);
            if ($gross > 0) {
                SalaryService::assign($e, $gross, \Carbon\Carbon::parse($joinDate)->toDateString());
            }
            $application->update(['status' => 'joined', 'employee_id' => $e->id]);

            return $e;
        });

        return redirect()->route('employees.edit', $e)->with('ok', __('Employee created from the application. Complete the remaining details.'));
    }
}
