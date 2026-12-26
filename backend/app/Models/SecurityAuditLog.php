<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'actor_user_id',
    'action',
    'entity_type',
    'entity_id',
    'ip_address',
    'user_agent',
    'before_state',
    'after_state',
    'created_at',
])]
class SecurityAuditLog extends Model
{
    /**
     * Tabel hanya memiliki kolom created_at tanpa updated_at.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Menegakkan sifat immutable (append-only) pada catatan audit keamanan.
     */
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Catatan security_audit_logs bersifat immutable dan tidak dapat diubah.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Catatan security_audit_logs bersifat immutable dan tidak dapat dihapus.');
        });
    }

    /**
     * Pengguna yang memicu aksi sensitif.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Konfigurasi casting atribut JSON dan waktu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before_state' => 'array',
            'after_state' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
