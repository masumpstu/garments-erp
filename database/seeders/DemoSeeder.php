<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\Line;
use App\Models\Section;
use App\Models\Shift;
use App\Models\Unit;
use App\Models\WageGrade;
use App\Services\SalaryService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data: 1 factory, 2 units, 5 sewing lines, 200 workers + staff,
 * buyers/orders, attendance for the current month. Everything here is
 * sample data so the screens are not empty; delete it before going live.
 */
class DemoSeeder extends Seeder
{
    protected int $cid;

    protected array $grades = [];

    public function run(): void
    {
        $this->runFor(Company::firstOrFail());
    }

    public function runFor(Company $company): void
    {
        $this->cid = $company->id;
        mt_srand(2026);
        DB::transaction(function () {
            $org = $this->organisation();
            $this->employees($org);
            foreach ([
                \Database\Seeders\Demo\MerchandisingSeeder::class,
                \Database\Seeders\Demo\ProcurementSeeder::class,
                \Database\Seeders\Demo\ProductionSeeder::class,
                \Database\Seeders\Demo\AttendanceSeeder::class,
                \Database\Seeders\Demo\PayrollSeeder::class,
                \Database\Seeders\Demo\CommercialSeeder::class,
                \Database\Seeders\Demo\UsersComplianceSeeder::class,
            ] as $class) {
                if (class_exists($class)) {
                    (new $class)->runFor($this->cid);
                }
            }
        });
    }

    protected function organisation(): array
    {
        $cid = $this->cid;
        $factory = Factory::withoutGlobalScopes()->create(['company_id' => $cid, 'name' => 'Tongi Factory', 'name_bn' => 'টঙ্গী কারখানা', 'code' => 'TF', 'address' => 'Tongi, Gazipur']);
        $units = [
            Unit::withoutGlobalScopes()->create(['company_id' => $cid, 'factory_id' => $factory->id, 'name' => 'Unit-1 (Knit)', 'name_bn' => 'ইউনিট-১ (নিট)', 'code' => 'U1']),
            Unit::withoutGlobalScopes()->create(['company_id' => $cid, 'factory_id' => $factory->id, 'name' => 'Unit-2 (Woven)', 'name_bn' => 'ইউনিট-২ (ওভেন)', 'code' => 'U2']),
        ];
        $deps = [];
        foreach ([
            ['Production', 'উৎপাদন', 'PRD'], ['Cutting', 'কাটিং', 'CUT'], ['Finishing', 'ফিনিশিং', 'FIN'],
            ['Quality', 'কোয়ালিটি', 'QC'], ['HR & Admin', 'এইচআর ও অ্যাডমিন', 'HRA'], ['Accounts', 'হিসাব', 'ACC'],
            ['Merchandising', 'মার্চেন্ডাইজিং', 'MER'], ['Store', 'স্টোর', 'STR'],
        ] as [$n, $bn, $code]) {
            $deps[$code] = Department::withoutGlobalScopes()->create(['company_id' => $cid, 'name' => $n, 'name_bn' => $bn, 'code' => $code]);
        }
        $sections = [
            'SEW' => Section::withoutGlobalScopes()->create(['company_id' => $cid, 'department_id' => $deps['PRD']->id, 'name' => 'Sewing', 'name_bn' => 'সেলাই']),
            'CUT' => Section::withoutGlobalScopes()->create(['company_id' => $cid, 'department_id' => $deps['CUT']->id, 'name' => 'Cutting', 'name_bn' => 'কাটিং']),
            'FIN' => Section::withoutGlobalScopes()->create(['company_id' => $cid, 'department_id' => $deps['FIN']->id, 'name' => 'Iron & Packing', 'name_bn' => 'আয়রন ও প্যাকিং']),
            'QC' => Section::withoutGlobalScopes()->create(['company_id' => $cid, 'department_id' => $deps['QC']->id, 'name' => 'Inline QC', 'name_bn' => 'ইনলাইন কিউসি']),
        ];
        $lines = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $unit = $i <= 3 ? $units[0] : $units[1];
            $lines[] = Line::withoutGlobalScopes()->create([
                'company_id' => $cid, 'factory_id' => $factory->id, 'unit_id' => $unit->id, 'section_id' => $sections['SEW']->id,
                'name' => 'Line-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'code' => 'L'.$i, 'capacity_operators' => 32,
            ]);
        }
        $this->grades = WageGrade::withoutGlobalScopes()->where('company_id', $cid)->get()->keyBy('name')->all();
        $g = fn ($n) => $this->grades[$n]->id ?? null;
        $des = [];
        foreach ([
            ['SR', 'Senior Sewing Operator', 'সিনিয়র সেলাই অপারেটর', 'PRD', 'Grade-2', 'worker'],
            ['OP', 'Sewing Operator', 'সেলাই অপারেটর', 'PRD', 'Grade-3', 'worker'],
            ['JR', 'Junior Operator', 'জুনিয়র অপারেটর', 'PRD', 'Grade-4', 'worker'],
            ['HL', 'Helper', 'হেলপার', 'PRD', 'Grade-4', 'worker'],
            ['QI', 'Quality Inspector', 'কোয়ালিটি ইন্সপেক্টর', 'QC', 'Grade-2', 'worker'],
            ['CM', 'Cutting Man', 'কাটিং ম্যান', 'CUT', 'Grade-3', 'worker'],
            ['IM', 'Iron Man', 'আয়রন ম্যান', 'FIN', 'Grade-3', 'worker'],
            ['PK', 'Packer', 'প্যাকার', 'FIN', 'Grade-4', 'worker'],
            ['LC', 'Line Chief', 'লাইন চিফ', 'PRD', 'Staff', 'staff'],
            ['SV', 'Line Supervisor', 'লাইন সুপারভাইজার', 'PRD', 'Grade-1', 'worker'],
            ['HO', 'HR Officer', 'এইচআর অফিসার', 'HRA', 'Staff', 'staff'],
            ['AO', 'Accounts Officer', 'হিসাব কর্মকর্তা', 'ACC', 'Staff', 'staff'],
            ['ME', 'Merchandiser', 'মার্চেন্ডাইজার', 'MER', 'Staff', 'staff'],
            ['SK', 'Store Keeper', 'স্টোর কিপার', 'STR', 'Staff', 'staff'],
            ['PM', 'Production Manager', 'প্রোডাকশন ম্যানেজার', 'PRD', 'Staff', 'staff'],
        ] as [$k, $n, $bn, $dep, $grade, $cat]) {
            $des[$k] = Designation::withoutGlobalScopes()->create([
                'company_id' => $cid, 'department_id' => $deps[$dep]->id, 'wage_grade_id' => $g($grade),
                'name' => $n, 'name_bn' => $bn, 'category' => $cat,
            ]);
        }

        return compact('factory', 'units', 'deps', 'sections', 'lines', 'des');
    }

    protected function employees(array $org): void
    {
        $femaleFirst = ['Rokeya', 'Shahnaz', 'Morium', 'Rupa', 'Nasima', 'Shirin', 'Taslima', 'Laboni', 'Jesmin', 'Hasina', 'Rina', 'Moni', 'Popy', 'Sathi', 'Nargis', 'Parvin', 'Ruma', 'Asma', 'Kulsum', 'Shila'];
        $femaleBn = ['রোকেয়া', 'শাহনাজ', 'মরিয়ম', 'রুপা', 'নাসিমা', 'শিরিন', 'তাসলিমা', 'লাবনী', 'জেসমিন', 'হাসিনা', 'রিনা', 'মনি', 'পপি', 'সাথী', 'নার্গিস', 'পারভীন', 'রুমা', 'আসমা', 'কুলসুম', 'শিলা'];
        $maleFirst = ['Rahim', 'Karim', 'Jamal', 'Sohel', 'Rubel', 'Shahin', 'Mamun', 'Rasel', 'Alamgir', 'Habib', 'Monir', 'Sumon', 'Faruk', 'Ripon', 'Babul'];
        $maleBn = ['রহিম', 'করিম', 'জামাল', 'সোহেল', 'রুবেল', 'শাহীন', 'মামুন', 'রাসেল', 'আলমগীর', 'হাবিব', 'মনির', 'সুমন', 'ফারুক', 'রিপন', 'বাবুল'];
        $last = ['Akter', 'Begum', 'Khatun', 'Islam', 'Hossain', 'Mia', 'Sarkar', 'Uddin', 'Rahman', 'Ali'];
        $lastBn = ['আক্তার', 'বেগম', 'খাতুন', 'ইসলাম', 'হোসেন', 'মিয়া', 'সরকার', 'উদ্দিন', 'রহমান', 'আলী'];
        $districts = ['Rangpur', 'Kurigram', 'Mymensingh', 'Jamalpur', 'Netrokona', 'Barishal', 'Bhola', 'Sirajganj', 'Gaibandha', 'Sherpur'];

        $general = Shift::withoutGlobalScopes()->where('company_id', $this->cid)->where('is_night', false)->first();
        $today = Carbon::today();
        $seq = 1;
        $make = function (string $desKey, ?Line $line, string $sectionKey, string $depKey, bool $female = true, string $salaryType = 'fixed') use (&$seq, $org, $femaleFirst, $femaleBn, $maleFirst, $maleBn, $last, $lastBn, $districts, $general, $today) {
            $d = $org['des'][$desKey];
            if ($female) {
                $i = mt_rand(0, count($femaleFirst) - 1);
                $j = mt_rand(0, 2);
                [$fn, $fbn] = [$femaleFirst[$i], $femaleBn[$i]];
            } else {
                $i = mt_rand(0, count($maleFirst) - 1);
                $j = mt_rand(3, 9);
                [$fn, $fbn] = [$maleFirst[$i], $maleBn[$i]];
            }
            $join = $today->copy()->subDays(mt_rand(40, 7 * 365));
            $dob = $join->copy()->subYears(mt_rand(19, 38))->subDays(mt_rand(0, 360));
            $gradeId = $d->wage_grade_id;
            $code = str_pad((string) $seq++, 5, '0', STR_PAD_LEFT);
            $e = Employee::withoutGlobalScopes()->create([
                'company_id' => $this->cid,
                'factory_id' => $org['factory']->id,
                'unit_id' => $line?->unit_id ?? $org['units'][mt_rand(0, 1)]->id,
                'department_id' => $org['deps'][$depKey]->id,
                'section_id' => isset($org['sections'][$sectionKey]) ? $org['sections'][$sectionKey]->id : null,
                'line_id' => $line?->id,
                'designation_id' => $d->id,
                'wage_grade_id' => $gradeId,
                'shift_id' => $general?->id,
                'employee_code' => $code,
                'punch_card_no' => '9'.$code,
                'name' => $fn.' '.$last[$j],
                'name_bn' => $fbn.' '.$lastBn[$j],
                'father_name' => $maleFirst[mt_rand(0, 14)].' '.$last[mt_rand(3, 9)],
                'mother_name' => $femaleFirst[mt_rand(0, 19)].' '.$last[mt_rand(0, 2)],
                'gender' => $female ? 'female' : 'male',
                'dob' => $dob->toDateString(),
                'nid' => (string) mt_rand(1000000000, 9999999999),
                'religion' => mt_rand(1, 10) > 1 ? 'islam' : 'hindu',
                'marital_status' => mt_rand(0, 1) ? 'married' : 'unmarried',
                'phone' => '017'.mt_rand(10000000, 99999999),
                'present_address' => 'Mudafa, Tongi, Gazipur',
                'permanent_address' => $districts[mt_rand(0, 9)],
                'joining_date' => $join->toDateString(),
                'employee_type' => $d->category,
                'salary_type' => $salaryType,
                'status' => $join->copy()->addMonths(3)->lte($today) ? 'active' : 'probation',
                'probation_end_date' => $join->copy()->addMonths(3)->toDateString(),
                'confirmation_date' => $join->copy()->addMonths(3)->lte($today) ? $join->copy()->addMonths(3)->toDateString() : null,
                'nominee_name' => $maleFirst[mt_rand(0, 14)].' '.$last[mt_rand(3, 9)],
                'nominee_relation' => 'spouse',
                'nominee_share_pct' => 100,
                'payment_method' => ['bkash', 'nagad', 'bank', 'cash'][mt_rand(0, 3)],
                'mobile_bank_no' => '018'.mt_rand(10000000, 99999999),
                'bank_name' => 'Dutch-Bangla Bank',
                'bank_account' => (string) mt_rand(100000000, 999999999),
                'tax_monthly' => $d->category === 'staff' ? 500 : 0,
                'stamp_applicable' => true,
            ]);
            if ($e->payment_method !== 'bank') {
                $e->bank_name = $e->bank_account = null;
            }
            if (! in_array($e->payment_method, ['bkash', 'nagad'])) {
                $e->mobile_bank_no = null;
            }
            $e->saveQuietly();
            $grade = $gradeId ? WageGrade::withoutGlobalScopes()->find($gradeId) : null;
            $gross = $grade?->name === 'Staff' || ! $grade
                ? [32000, 35000, 40000, 45000, 55000][mt_rand(0, 4)]
                : (float) ($grade->versions()->orderByDesc('effective_from')->value('gross') ?? 17000);
            SalaryService::assign($e, $gross, $e->joining_date->toDateString(), 'opening', 'Demo opening salary');

            return $e;
        };

        // 5 sewing lines × (1 supervisor + 2 QI + 24 operators + 4 helpers) = 155
        foreach ($org['lines'] as $line) {
            $make('SV', $line, 'SEW', 'PRD', false);
            $make('QI', $line, 'QC', 'QC');
            $make('QI', $line, 'QC', 'QC');
            for ($k = 0; $k < 24; $k++) {
                $key = $k < 4 ? 'SR' : ($k < 18 ? 'OP' : 'JR');
                $make($key, $line, 'SEW', 'PRD', mt_rand(1, 10) <= 8, $k >= 20 ? 'piece' : 'fixed');
            }
            for ($k = 0; $k < 4; $k++) {
                $make('HL', $line, 'SEW', 'PRD', mt_rand(1, 10) <= 7);
            }
        }
        // cutting, finishing → 45 more workers = 200 workers
        for ($k = 0; $k < 15; $k++) {
            $make('CM', null, 'CUT', 'CUT', false);
        }
        for ($k = 0; $k < 15; $k++) {
            $make('IM', null, 'FIN', 'FIN', false);
        }
        for ($k = 0; $k < 15; $k++) {
            $make('PK', null, 'FIN', 'FIN', true);
        }
        // staff
        foreach (['LC', 'LC', 'HO', 'AO', 'ME', 'ME', 'SK', 'PM'] as $key) {
            $dep = ['LC' => 'PRD', 'HO' => 'HRA', 'AO' => 'ACC', 'ME' => 'MER', 'SK' => 'STR', 'PM' => 'PRD'][$key];
            $make($key, null, '', $dep, mt_rand(0, 1) === 1);
        }
    }
}
