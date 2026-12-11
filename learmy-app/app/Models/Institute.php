<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Institute extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'email',
        'phone',
        'logo_url',
        'tagline',
        'primary_color',
        'custom_domain',
        'plan',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * The single institution for this deployment: the configured slug,
     * otherwise the oldest active institute.
     */
    public static function primary(): ?self
    {
        $slug = config('learmy.primary_institute_slug');

        if ($slug) {
            $bySlug = static::where('slug', $slug)->where('is_active', true)->first();
            if ($bySlug) {
                return $bySlug;
            }
        }

        return static::where('is_active', true)->orderBy('id')->first();
    }

    public static function slugFor(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'institute';
        $slug = $base;
        $suffix = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function homeworkAssignments(): HasMany
    {
        return $this->hasMany(HomeworkAssignment::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(DemoLead::class);
    }
}
