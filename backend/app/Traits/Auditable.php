<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 * @method mixed getKey()
 * @method static void created(\Closure $callback)
 * @method static void updated(\Closure $callback)
 * @method static void deleted(\Closure $callback)
 */
trait Auditable
{
    public static function bootAuditable()
    {
        static::created(function ($model) {
            $model->logAudit('created', null, $model->toArray());
        });

        static::updated(function ($model) {
            $model->logAudit('updated', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function ($model) {
            $model->logAudit('deleted', $model->toArray(), null);
        });
    }

    public function logAudit(string $action, ?array $oldValues, ?array $newValues): void
    {
        $user = Auth::user();

        // Skip kalau tidak ada perubahan berarti (misal hanya updated_at)
        if ($action === 'updated' && $newValues) {
            $meaningfulChanges = array_diff_key($newValues, array_flip(['updated_at']));
            if (empty($meaningfulChanges)) return;
        }

        AuditLog::create([
            'user_id'     => $user?->id,
            'user_name'   => $user?->name ?? 'System',
            'action'      => $action,
            'model_type'  => class_basename($this),
            'model_id'    => $this->getKey(),
            'description' => $this->getAuditDescription($action),
            'old_values'  => $oldValues,
            'new_values'  => $newValues,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);
    }

    protected function getAuditDescription(string $action): string
    {
        $modelName = class_basename($this);
        $label     = $this->auditLabel ?? ($this->name ?? $this->title ?? "#{$this->getKey()}");

        return match ($action) {
            'created' => "Membuat {$modelName}: {$label}",
            'updated' => "Mengupdate {$modelName}: {$label}",
            'deleted' => "Menghapus {$modelName}: {$label}",
            default   => "{$action} {$modelName}: {$label}",
        };
    }
}