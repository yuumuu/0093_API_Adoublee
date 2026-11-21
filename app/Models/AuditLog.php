<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $actor_id
 * @property string $action
 * @property string $target_type
 * @property int $target_id
 * @property string|null $ip
 * @property \Carbon\CarbonInterface $created_at
 */
class AuditLog extends Model
{
    /** @use HasFactory<\Database\Factories\AuditLogFactory> */
    use HasFactory;

    protected $fillable = ['actor_id', 'action', 'target_type', 'target_id', 'ip', 'created_at'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
