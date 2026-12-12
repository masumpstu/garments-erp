<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        $q = AuditLog::with('user')->latest('id');
        if (! auth()->user()->isSuperAdmin()) {
            $q->where(fn ($w) => $w->where('company_id', company_id())->orWhereNull('company_id'));
        }
        foreach (['user_id', 'event'] as $f) {
            if ($r->filled($f)) {
                $q->where($f, $r->$f);
            }
        }
        if ($r->filled('type')) {
            $q->where('auditable_type', 'like', '%'.$r->type.'%');
        }
        if ($r->filled('from')) {
            $q->where('created_at', '>=', $r->from);
        }
        if ($r->filled('to')) {
            $q->where('created_at', '<=', $r->to.' 23:59:59');
        }
        if ($r->filled('record')) {
            $q->where('auditable_id', $r->record);
        }

        return view('admin.audit', ['logs' => $q->paginate(30)->withQueryString(), 'users' => User::pluck('name', 'id')]);
    }

    public function logins(Request $r)
    {
        $q = LoginHistory::with('user')->latest('id');
        if ($r->filled('user_id')) {
            $q->where('user_id', $r->user_id);
        }

        return view('admin.logins', ['rows' => $q->paginate(30)->withQueryString(), 'users' => User::pluck('name', 'id')]);
    }
}
