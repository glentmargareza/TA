<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'rating',
        'comment',
        'city',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
    ];

    public static function sanitizeText(?string $value, bool $multiline = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = strip_tags($value);
        $clean = str_replace("\0", '', $clean);

        if ($multiline) {
            $clean = str_replace(["\r\n", "\r"], "\n", $clean);
            $clean = preg_replace('/[\x00-\x09\x0B-\x1F\x7F]/u', '', $clean) ?? '';
            $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? '';
            $clean = preg_replace('/[^\S\n]+/u', ' ', $clean) ?? '';
        } else {
            $clean = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $clean) ?? '';
            $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
        }

        $clean = trim($clean);

        return $clean === '' ? null : $clean;
    }

    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }
}
