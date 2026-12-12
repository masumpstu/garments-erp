<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\WageGrade;
use App\Models\WageGradeVersion;
use Illuminate\Http\Request;

/**
 * Versioned wage grade table. A new version takes effect from its date;
 * months before that keep using the older version, so past payrolls never change.
 */
class WageGradeController extends Controller
{
    public function index()
    {
        $grades = WageGrade::with(['versions' => fn ($q) => $q->orderByDesc('effective_from')])->orderBy('sort')->get();

        return view('payroll.wage-grades', ['grades' => $grades]);
    }

    public function storeGrade(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:60', 'name_bn' => 'nullable|max:60', 'category' => 'required|in:worker,staff', 'sort' => 'nullable|integer']);
        WageGrade::create($d + ['sort' => $d['sort'] ?? (WageGrade::max('sort') + 1)]);

        return back()->with('ok', __('Saved.'));
    }

    public function updateGrade(Request $r, WageGrade $grade)
    {
        $grade->update($r->validate(['name' => 'required|max:60', 'name_bn' => 'nullable|max:60', 'category' => 'required|in:worker,staff', 'sort' => 'nullable|integer']));

        return back()->with('ok', __('Saved.'));
    }

    public function storeVersion(Request $r, WageGrade $grade)
    {
        $d = $this->validated($r);
        $grade->versions()->updateOrCreate(['effective_from' => $d['effective_from']], $d);

        return back()->with('ok', __('New wage version saved. It applies from :d.', ['d' => fdate($d['effective_from'])]));
    }

    public function updateVersion(Request $r, WageGradeVersion $version)
    {
        abort_unless($version->wageGrade, 404);
        $version->update($this->validated($r));

        return back()->with('ok', __('Saved.'));
    }

    public function destroyVersion(WageGradeVersion $version)
    {
        abort_unless($version->wageGrade, 404);
        $version->delete();

        return back()->with('ok', __('Deleted.'));
    }

    protected function validated(Request $r): array
    {
        $d = $r->validate([
            'effective_from' => 'required|date', 'gross' => 'required|numeric|min:0',
            'basic' => 'nullable|numeric|min:0', 'house_rent_pct' => 'nullable|numeric|min:0|max:200', 'house_rent' => 'nullable|numeric|min:0',
            'medical' => 'nullable|numeric|min:0', 'conveyance' => 'nullable|numeric|min:0', 'food' => 'nullable|numeric|min:0',
            'source_note' => 'nullable|max:255',
        ]);
        $d['components_verified'] = $r->boolean('components_verified');
        if (($d['basic'] ?? null) && ($d['house_rent'] ?? null) === null && ($d['house_rent_pct'] ?? null) !== null) {
            $d['house_rent'] = round($d['basic'] * $d['house_rent_pct'] / 100, 2);
        }
        if ($d['components_verified'] && $d['basic']) {
            $sum = (float) $d['basic'] + (float) ($d['house_rent'] ?? 0) + (float) ($d['medical'] ?? 0) + (float) ($d['conveyance'] ?? 0) + (float) ($d['food'] ?? 0);
            if (abs($sum - (float) $d['gross']) > 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['gross' => __('Components add up to :s, not the gross :g.', ['s' => money($sum), 'g' => money($d['gross'])])]);
            }
        }

        return $d;
    }
}
