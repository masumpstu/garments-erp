<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records who changed what and when (old/new values) in audit_logs.
 */
trait Auditable
{
    public static bool $auditingDisabled = false;

    protected static array $auditHidden = ['password', 'remember_token', 'api_token', 'updated_at', 'created_at'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'created', [], $m->getAttributes()));
        static::updated(function (Model $m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if (! $changes) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            static::writeAudit($m, 'updated', $old, $changes);
        });
        static::deleted(fn (Model $m) => static::writeAudit($m, 'deleted', $m->getAttributes(), []));
    }

    protected static function writeAudit(Model $m, string $event, array $old, array $new): void
    {
        if (static::$auditingDisabled || $m instanceof AuditLog || app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }
        $strip = fn ($a) => collect($a)->except(static::$auditHidden)->map(fn ($v) => is_scalar($v) || $v === null ? $v : (string) json_encode($v))->all();
        try {
            AuditLog::create([
                'user_id' => auth()->id(),
                'company_id' => $m->getAttribute('company_id') ?? (function_exists('company_id') ? company_id() : null),
                'auditable_type' => class_basename($m),
                'auditable_id' => $m->getKey(),
                'event' => $event,
                'old_values' => $old ? json_encode($strip($old), JSON_UNESCAPED_UNICODE) : null,
                'new_values' => $new ? json_encode($strip($new), JSON_UNESCAPED_UNICODE) : null,
                'ip' => request()?->ip(),
                'url' => substr((string) request()?->fullUrl(), 0, 250),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
