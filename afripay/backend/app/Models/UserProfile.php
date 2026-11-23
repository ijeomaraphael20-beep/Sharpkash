<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date_of_birth',
        'gender',
        'address',
        'city',
        'state',
        'postal_code',
        'country_code',
        'bvn',
        'nin',
        'profile_photo',
        'bio',
        'preferences',
    ];

    protected $hidden = [
        'bvn',
        'nin',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'bvn'           => 'encrypted',
            'nin'           => 'encrypted',
            'preferences'   => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
