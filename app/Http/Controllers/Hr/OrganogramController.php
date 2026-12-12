<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Factory;
use App\Models\Line;
use App\Models\Section;
use App\Models\Unit;

class OrganogramController extends Controller
{
    public function index()
    {
        $counts = Employee::active()->selectRaw('unit_id, department_id, section_id, line_id, count(*) c')->groupBy('unit_id', 'department_id', 'section_id', 'line_id')->get();
        $sum = fn ($filter) => $counts->filter($filter)->sum('c');
        $tree = [];
        foreach (Factory::orderBy('name')->get() as $f) {
            $units = [];
            foreach (Unit::where('factory_id', $f->id)->orderBy('name')->get() as $u) {
                $deps = [];
                foreach (Department::orderBy('name')->get() as $d) {
                    $dc = $sum(fn ($r) => $r->unit_id == $u->id && $r->department_id == $d->id);
                    if (! $dc) {
                        continue;
                    }
                    $secs = [];
                    foreach (Section::where('department_id', $d->id)->orderBy('name')->get() as $s) {
                        $sc = $sum(fn ($r) => $r->unit_id == $u->id && $r->section_id == $s->id);
                        if (! $sc) {
                            continue;
                        }
                        $lines = Line::where('section_id', $s->id)->where(fn ($q) => $q->where('unit_id', $u->id)->orWhereNull('unit_id'))->orderBy('name')->get()
                            ->map(fn ($l) => ['name' => $l->label, 'count' => $sum(fn ($r) => $r->line_id == $l->id && $r->unit_id == $u->id)])->filter(fn ($l) => $l['count'])->values()->all();
                        $secs[] = ['name' => $s->label, 'count' => $sc, 'children' => $lines];
                    }
                    $deps[] = ['name' => $d->label, 'count' => $dc, 'children' => $secs];
                }
                $units[] = ['name' => $u->label, 'count' => $sum(fn ($r) => $r->unit_id == $u->id), 'children' => $deps];
            }
            $tree[] = ['name' => $f->label, 'count' => $units ? array_sum(array_column($units, 'count')) : 0, 'children' => $units];
        }
        $unassigned = $sum(fn ($r) => ! $r->unit_id);
        $designations = Designation::withCount(['employees' => fn ($q) => $q->active()])->orderByDesc('employees_count')->get();

        return view('hr.organogram', ['tree' => $tree, 'company' => company(), 'total' => $counts->sum('c'), 'unassigned' => $unassigned, 'designations' => $designations]);
    }
}
