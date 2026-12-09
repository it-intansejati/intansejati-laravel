<?php

namespace App\Models;

use App\Support\UrlNormalizer;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * old_url keeps the original value; old_url_hash is SHA-256 of its normalised form (22 §7.3-7.4).
 */
#[Fillable(['old_url', 'new_url', 'method', 'status_code', 'is_active', 'hit_count'])]
#[Hidden(['old_url_hash'])]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hit_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            if ($redirect->isDirty('old_url') || $redirect->old_url_hash === null) {
                $redirect->old_url_hash = UrlNormalizer::hash($redirect->old_url);
            }
        });
    }
}
