<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Task extends Model
{
    use HasFactory;

    public const STATUSES = [
        'Belum Dikerjakan',
        'Sedang Dikerjakan',
        'Selesai',
    ];

    public const PRIORITIES = [
        'High',
        'Medium',
        'Low',
    ];

    public const SOURCE_MANUAL = 'manual';
    public const SOURCE_MOODLE = 'moodle';

    protected $fillable = [
        'user_id',
        'title',
        'course_name',
        'deadline',
        'description',
        'status',
        'priority',
        'completed_at',
        'source',
        'moodle_assignment_id',
        'moodle_course_id',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'completed_at' => 'datetime',
        'moodle_assignment_id' => 'integer',
        'moodle_course_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'task_tag');
    }

    /**
     * Sync maksimal 5 tag (maksimal 30 karakter per tag) sesuai FR-02 AC3.
     *
     * @param  array<int, mixed>  $rawTags
     */
    public function syncTagNames(array $rawTags): void
    {
        $cleanNames = collect($rawTags)
            ->map(fn ($name) => mb_substr(trim((string) $name), 0, 30))
            ->filter(fn (string $name) => $name !== '')
            ->unique()
            ->take(5)
            ->values();

        if ($cleanNames->isEmpty()) {
            $this->tags()->sync([]);

            return;
        }

        $tagIds = $cleanNames->map(function (string $name) {
            return Tag::firstOrCreate(['name' => $name])->id;
        })->all();

        $this->tags()->sync($tagIds);
    }

    /* ------------------------------------------------------------------
     |  Accessors kompatibel dengan Blade View frontend TaskMate
     * ----------------------------------------------------------------*/
    public function getJudulAttribute(): string
    {
        return $this->title;
    }

    public function getMatkulAttribute(): string
    {
        return $this->course_name;
    }

    public function getPrioritasAttribute(): string
    {
        return $this->priority;
    }

    public function getDeskripsiAttribute(): string
    {
        return $this->description ?? '';
    }

    public function getSelesaiAttribute(): ?Carbon
    {
        return $this->completed_at?->copy()->timezone('Asia/Jakarta');
    }

    /**
     * @return array<int, string>
     */
    public function getTagAttribute(): array
    {
        return $this->tags->pluck('name')->values()->all();
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->status !== 'Selesai'
            && $this->deadline !== null
            && $this->deadline->copy()->timezone('Asia/Jakarta')->isPast();
    }

    public function getKelasStatusAttribute(): string
    {
        return match ($this->status) {
            'Selesai' => 't-ok',
            'Sedang Dikerjakan' => 't-or',
            default => '',
        };
    }

    public function getKelasPrioritasAttribute(): string
    {
        return match ($this->priority) {
            'High' => 'text-warn',
            'Low' => 'text-ok',
            default => 'text-or',
        };
    }
}
