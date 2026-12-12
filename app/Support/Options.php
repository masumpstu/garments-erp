<?php

namespace App\Support;

use App\Models;

/** Select-box option lists used across modules. */
class Options
{
    protected static array $cache = [];

    protected static function list(string $cls, string $order = 'name'): array
    {
        return static::$cache[$cls] ??= $cls::query()->orderBy($order)->get()->mapWithKeys(fn ($m) => [$m->id => $m->label])->all();
    }

    public static function factories(): array { return static::list(Models\Factory::class); }
    public static function units(): array { return static::list(Models\Unit::class); }
    public static function departments(): array { return static::list(Models\Department::class); }
    public static function sections(): array { return static::list(Models\Section::class); }
    public static function lines(): array { return static::list(Models\Line::class); }
    public static function designations(): array { return static::list(Models\Designation::class); }
    public static function grades(): array { return static::list(Models\WageGrade::class, 'sort'); }
    public static function shifts(): array { return static::list(Models\Shift::class); }
    public static function leaveTypes(): array { return static::list(Models\LeaveType::class, 'id'); }
    public static function buyers(): array { return static::list(Models\Buyer::class); }
    public static function suppliers(): array { return static::list(Models\Supplier::class); }
    public static function items(): array { return static::list(Models\Item::class); }
    public static function operations(): array { return static::list(Models\Operation::class); }
    public static function accountHeads(): array { return static::list(Models\AccountHead::class, 'code'); }

    public static function orders(bool $running = false): array
    {
        $q = Models\Order::query()->latest('id');
        if ($running) {
            $q->whereNotIn('status', ['shipped', 'cancelled', 'closed']);
        }

        return $q->get()->mapWithKeys(fn ($o) => [$o->id => $o->label])->all();
    }

    public static function employees(bool $activeOnly = true): array
    {
        $q = Models\Employee::query()->orderBy('employee_code');
        if ($activeOnly) {
            $q->active();
        }

        return $q->get(['id', 'employee_code', 'name', 'name_bn'])->mapWithKeys(fn ($e) => [$e->id => $e->label])->all();
    }

    public static function enum(array $values): array
    {
        return collect($values)->mapWithKeys(fn ($v) => [$v => label($v)])->all();
    }
}
