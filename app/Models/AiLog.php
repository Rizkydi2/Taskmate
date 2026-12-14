<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    public const FEATURES = ['tagging', 'priority', 'summary'];
    public const STATUSES = ['sukses', 'gagal', 'timeout', 'tidak_valid'];

    protected $fillable = [
        'user_id',
        'feature',
        'status',
        'latency_ms',
        'used_fallback',
        'error_code',
        'created_at',
    ];

    protected $casts = [
        'latency_ms' => 'integer',
        'used_fallback' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /* ------------------------------------------------------------------
     |  Accessors kompatibel dengan Blade View admin/log-ai.blade.php
     * ----------------------------------------------------------------*/
    public function getWaktuAttribute(): Carbon
    {
        return $this->created_at->copy()->timezone('Asia/Jakarta');
    }

    public function getPenggunaAttribute(): string
    {
        return 'U-'.str_pad((string) $this->user_id, 4, '0', STR_PAD_LEFT);
    }

    public function getFiturAttribute(): string
    {
        return $this->feature;
    }

    public function getLatensiAttribute(): ?int
    {
        return $this->latency_ms;
    }

    public function getFallbackAttribute(): bool
    {
        return (bool) $this->used_fallback;
    }

    public function getKodeAttribute(): ?string
    {
        return $this->error_code;
    }
}
