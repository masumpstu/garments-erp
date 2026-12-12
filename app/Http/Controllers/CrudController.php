<?php

namespace App\Http\Controllers;

use App\Support\Excel;
use App\Support\Resources;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class CrudController extends Controller
{
    protected function spec(string $resource, string $action): array
    {
        $spec = Resources::get($resource);
        abort_unless(can($spec['perm'].'.'.$action), 403);

        return $spec;
    }

    protected function query(array $spec, Request $r)
    {
        $cls = $spec['model'];
        $q = $cls::query()->with($spec['with'] ?? []);
        if ($term = trim((string) $r->get('q'))) {
            $cols = $spec['search'] ?? array_keys(array_filter($spec['fields'], fn ($f) => in_array($f['type'], ['text', 'email']) && ! empty($f['list'])));
            $q->where(function ($w) use ($cols, $term) {
                foreach ($cols as $c) {
                    $w->orWhere($c, 'like', '%'.$term.'%');
                }
            });
        }
        foreach ($spec['fields'] as $k => $f) {
            if (! empty($f['filter']) && $r->filled('f_'.$k)) {
                $q->where($k, $r->get('f_'.$k));
            }
        }
        [$col, $dir] = $spec['order'] ?? ['id', 'desc'];

        return $q->orderBy($col, $dir)->orderByDesc('id');
    }

    public function index(Request $r, string $resource)
    {
        $spec = $this->spec($resource, 'view');
        $q = $this->query($spec, $r);
        $columns = array_filter($spec['fields'], fn ($f) => ! empty($f['list']));

        if ($type = $r->get('export')) {
            $rows = $q->get()->map(fn ($row) => array_map(fn ($f) => strip_tags(self::display($row, $f, true)), $columns));

            return Excel::download($resource.'-'.now()->format('Ymd'), array_map(fn ($f) => __($f['label']), $columns), $rows, $type);
        }
        if ($r->get('template')) {
            $fields = array_filter($spec['fields'], fn ($f) => ! in_array($f['type'], ['image', 'file', 'repeater', 'datetime-display']) && empty($f['readonly']));

            return Excel::download($resource.'-template', array_keys($fields), [], 'xlsx');
        }

        return view('crud.index', [
            'spec' => $spec,
            'rows' => $q->paginate((int) $r->get('per_page', 25))->withQueryString(),
            'columns' => $columns,
        ]);
    }

    public function create(string $resource)
    {
        $spec = $this->spec($resource, 'create');
        $cls = $spec['model'];

        $row = new $cls;
        // prefill from the query string, e.g. ?order_id=5 (only declared, non-file fields)
        foreach (request()->query() as $k => $v) {
            if (is_string($v) && isset($spec['fields'][$k]) && ! in_array($spec['fields'][$k]['type'] ?? 'text', ['image', 'file', 'repeater'])) {
                $row->$k = $v;
            }
        }

        return view('crud.form', ['spec' => $spec, 'row' => $row]);
    }

    public function store(Request $r, string $resource)
    {
        $spec = $this->spec($resource, 'create');
        $cls = $spec['model'];
        $row = new $cls;
        $this->fill($row, $spec, $r);
        $row->save();

        return redirect()->route('res.index', $resource)->with('ok', __('Saved successfully.'));
    }

    public function edit(string $resource, int $id)
    {
        $spec = $this->spec($resource, 'edit');
        $row = $spec['model']::findOrFail($id);

        return view('crud.form', ['spec' => $spec, 'row' => $row]);
    }

    public function update(Request $r, string $resource, int $id)
    {
        $spec = $this->spec($resource, 'edit');
        $row = $spec['model']::findOrFail($id);
        $this->fill($row, $spec, $r);
        $row->save();

        return redirect()->route('res.index', $resource)->with('ok', __('Updated successfully.'));
    }

    public function destroy(string $resource, int $id)
    {
        $spec = $this->spec($resource, 'delete');
        $row = $spec['model']::findOrFail($id);
        try {
            $row->delete();
        } catch (QueryException $e) {
            return back()->with('err', __('This record is in use and cannot be deleted.'));
        }

        return back()->with('ok', __('Deleted.'));
    }

    public function import(Request $r, string $resource)
    {
        $spec = $this->spec($resource, 'create');
        $r->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:10240']);
        $file = $r->file('file');
        $rows = Excel::read($file->getRealPath(), $file->getClientOriginalExtension());
        $cls = $spec['model'];
        $ok = 0;
        $errors = [];
        foreach ($rows as $i => $data) {
            $row = new $cls;
            $fake = new Request(array_intersect_key($data, $spec['fields']));
            try {
                $this->fill($row, $spec, $fake, true);
                $row->save();
                $ok++;
            } catch (\Throwable $e) {
                $errors[] = __('Row').' '.($i + 2).': '.($e instanceof \Illuminate\Validation\ValidationException ? implode(', ', Arr::flatten($e->errors())) : $e->getMessage());
            }
        }

        return back()->with('ok', __(':n rows imported.', ['n' => $ok]))->with('err', $errors ? implode(' | ', array_slice($errors, 0, 5)) : null);
    }

    /** Validate and copy request values into the model. */
    protected function fill($row, array $spec, Request $r, bool $import = false): void
    {
        $rules = [];
        foreach ($spec['fields'] as $k => $f) {
            if (! empty($f['readonly']) && $row->exists) {
                continue;
            }
            $rule = $f['rules'] ?? 'nullable';
            if (in_array($f['type'], ['image']) && ! $import) {
                $rule .= '|nullable|image|max:4096';
            } elseif ($f['type'] === 'file' && ! $import) {
                $rule .= '|nullable|file|max:10240';
            } elseif ($f['type'] === 'number' && ! str_contains($rule, 'numeric')) {
                $rule .= '|nullable|numeric';
            } elseif ($f['type'] === 'repeater') {
                $rule = 'nullable|array';
            }
            $rules[$k] = $rule;
        }
        $data = $r->validate($rules);

        foreach ($spec['fields'] as $k => $f) {
            if (! empty($f['readonly'])) {
                if (! $row->exists && isset($f['default'])) {
                    $row->$k = is_callable($f['default']) ? $f['default']() : $f['default'];
                }

                continue;
            }
            switch ($f['type']) {
                case 'image':
                case 'file':
                    if ($r->hasFile($k)) {
                        $row->$k = $r->file($k)->store($spec['key'], 'public');
                    }
                    break;
                case 'checkbox':
                    $row->$k = $r->boolean($k);
                    break;
                case 'month':
                    $row->$k = isset($data[$k]) && $data[$k] ? Carbon::parse(substr($data[$k], 0, 7).'-01')->toDateString() : null;
                    break;
                case 'repeater':
                    $items = array_values(array_filter($data[$k] ?? [], fn ($it) => array_filter((array) $it, fn ($v) => $v !== null && $v !== '')));
                    $row->$k = $items;
                    break;
                case 'datetime-display':
                    break;
                default:
                    if (array_key_exists($k, $data)) {
                        $row->$k = $data[$k] === '' ? null : $data[$k];
                    }
            }
        }
        if (isset($spec['saving'])) {
            ($spec['saving'])($row, $r);
        }
        // generic: amount = qty x unit price when blank
        if (array_key_exists('unit_price', $spec['fields']) && empty($row->amount)) {
            $row->amount = round((float) $row->quantity * (float) $row->unit_price, 2);
        }
    }

    /** Render one cell. */
    public static function display($row, array $f, bool $plain = false): string
    {
        $k = $f['name'];
        $v = $row->$k;
        if (isset($f['relation'])) {
            $rel = $row->{$f['relation']};

            return e($rel?->label ?? '');
        }
        switch ($f['type']) {
            case 'image':
                return $v && ! $plain ? '<img src="'.asset('storage/'.$v).'" class="h-10 w-10 rounded-lg object-cover border border-line">' : (string) $v;
            case 'file':
                return $v && ! $plain ? '<a class="text-primary underline" target="_blank" href="'.asset('storage/'.$v).'">'.e(__('Open')).'</a>' : (string) $v;
            case 'checkbox':
                return $v ? __('Yes') : __('No');
            case 'date':
                $out = $v ? fdate($v) : '';
                if (! $plain && ! empty($f['expiry']) && $v) {
                    $days = now()->startOfDay()->diffInDays(Carbon::parse($v), false);
                    $cls = $days < 0 ? 'badge-red' : ($days <= (int) ($row->alert_days ?? 30) ? 'badge-amber' : 'badge-green');

                    return '<span class="badge '.$cls.'">'.e($out).'</span>';
                }

                return e($out);
            case 'month':
                return $v ? e(fmonth($v)) : '';
            case 'datetime-display':
                return $v ? e(fdate($v, 'd M Y h:i A')) : '';
            case 'number':
                return $v === null ? '' : e(n($v, (floor((float) $v) == (float) $v) ? 0 : 2));
            case 'select':
                $opts = $f['options'] ?? [];
                $txt = isset($opts[$v]) ? __($opts[$v]) : (string) $v;
                if (! $plain && ! empty($f['badge'])) {
                    return '<span class="badge '.self::badgeClass((string) $v).'">'.e($txt).'</span>';
                }

                return e($txt);
            case 'repeater':
                return e(count((array) $v).' '.__('items'));
            case 'time':
                return $v ? e(bn_digits(substr($v, 0, 5))) : '';
            default:
                return e(is_array($v) ? json_encode($v) : bn_digits((string) $v));
        }
    }

    public static function badgeClass(string $v): string
    {
        return match ($v) {
            'present', 'approved', 'selected', 'joined', 'active', 'paid', 'realized', 'shipped', 'pass', 'locked', 'done', 'closed', 'posted', 'received', 'settled' => 'badge-green',
            'absent', 'rejected', 'cancelled', 'delayed', 'fail', 'terminated' => 'badge-red',
            'late', 'half_day', 'pending', 'in_progress', 'review', 'resubmit', 'shortlisted', 'interviewed', 'running', 'processing', 'open', 'draft', 'booked', 'sent', 'partial' => 'badge-amber',
            default => 'badge-gray',
        };
    }
}
