<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A user-written poem with an auto-generated slug, publish/draft state,
 * and soft deletes. Belongs to the user who wrote it.
 */
class Poem extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<string>
     */
    protected $fillable = [
        'title',
        'body',
        'slug',
        'is_published',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_published' => 'boolean',
        'created_at'   => 'datetime',
        'updated_at'   => 'datetime',
        'deleted_at'   => 'datetime',
    ];

    // ────────────────────────────────────────────────
    //  Boot / Lifecycle Hooks
    // ────────────────────────────────────────────────

    /**
     * Register lifecycle hooks: auto-generate a unique slug on create,
     * and regenerate it on update when the title changes.
     */
    protected static function booted(): void
    {
        static::creating(function (Poem $poem) {
            if (empty($poem->slug)) {
                $poem->slug = self::generateUniqueSlug($poem->title);
            }
        });

        static::updating(function (Poem $poem) {
            // If the title changed and no slug was set in the same update,
            // regenerate a unique slug based on the new title.
            if ($poem->isDirty('title') && ! $poem->isDirty('slug')) {
                $poem->slug = self::generateUniqueSlug($poem->title, $poem->id);
            }
        });
    }

    /**
     * Generate a unique slug for the given title.
     * If $exceptId is provided, exclude that record when checking uniqueness (useful on updates).
     */
    protected static function generateUniqueSlug(string $title, ?int $exceptId = null): string
    {
        // Cap the base at 248 chars: the slug column is a 255-char string
        // and the collision suffix below adds 7 more ("-xxxxxx"), so a
        // near-255-char title slug could overflow the column on insert.
        $base = rtrim(Str::limit(Str::slug($title), 248, ''), '-');

        // A title made only of symbols (or with no ASCII transliteration)
        // slugifies to an empty string, which would break slug-based URLs —
        // fall back to a plain base and let the uniqueness loop suffix it.
        if ($base === '') {
            $base = 'poem';
        }

        $slug = $base;

        $attempts = 0;
        while (
            // "create" is reserved: GET /poems/create (the write form) is
            // registered before GET /poems/{poem:slug}, so a poem slugged
            // "create" could never be opened. Treat it as taken.
            $slug === 'create' ||
            // withTrashed: the slug column has a unique index, so a slug held
            // by a soft-deleted poem still blocks reuse at the database level
            // even though the default query scope hides trashed rows.
            self::withTrashed()->where('slug', $slug)
                ->when($exceptId, fn($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            // Append a short unique suffix and try again
            $slug = $base . '-' . substr(uniqid(), -6);
            $attempts++;
            if ($attempts > 10) {
                // Fallback to random string if many collisions (very unlikely)
                $slug = $base . '-' . Str::random(6);
                break;
            }
        }

        return $slug;
    }

    /**
     * Use `slug` for route model binding by default.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ────────────────────────────────────────────────
    //  Relationships
    // ────────────────────────────────────────────────

    /**
     * The user who wrote this poem
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ────────────────────────────────────────────────
    //  Accessors / Helpers
    // ────────────────────────────────────────────────

    /**
     * Get a short excerpt for previews/cards
     */
    public function getExcerptAttribute(): string
    {
        // Squash first: verse line breaks and blank lines counted
        // towards the 160 characters and ate the cards' line-clamp
        // lines, so a poem with short lines previewed only a few
        // words. The full body keeps its line breaks on the poem page.
        return Str::limit(Str::squash($this->body), 160);
    }

    /**
     * Get the poem's word count
     */
    public function getWordCountAttribute(): int
    {
        // str_word_count() only recognises ASCII letters, so a poem in
        // Devanagari (or any non-Latin script) counted as 0 words and its
        // reading time was always the 1-minute floor. Count whitespace-
        // separated tokens instead, which works for any script.
        return preg_match_all('/\S+/u', $this->body) ?: 0;
    }

    /**
     * Get approximate reading time in minutes
     */
    public function getReadingTimeAttribute(): int
    {
        return max(1, (int) ceil($this->word_count / 200)); // ~200 words per minute
    }

    /**
     * Check if the current authenticated user is the owner
     */
    public function isOwnedByCurrentUser(): bool
    {
        return auth()->check() && $this->user_id === auth()->id();
    }
}