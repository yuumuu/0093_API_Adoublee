<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ConfigFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property array $key_columns
 * @property bool $normalize_case
 * @property bool $normalize_trim
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Config extends Model
{
    /** @use HasFactory<ConfigFactory> */
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'key_columns', 'normalize_case', 'normalize_trim'];

    protected $casts = [
        'key_columns' => 'array',
        'normalize_case' => 'boolean',
        'normalize_trim' => 'boolean',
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
