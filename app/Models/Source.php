<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\SourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $name
 * @property string|null $original_name
 * @property string|null $storage_path
 * @property string|null $source_url
 * @property string|null $sheet_gid
 * @property array|null $columns
 * @property int $row_count
 * @property string $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Source extends Model
{
    /** @use HasFactory<SourceFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'type', 'name', 'original_name', 'storage_path', 'source_url', 'sheet_gid', 'columns', 'row_count', 'status'];

    protected $hidden = [];

    protected $casts = [
        'columns' => 'array',
        'row_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }
}
