<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventSpace extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'capacity',
        'size_sqft',
        'description',
        'full_description',
        'amenities',
        'ideal_for',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'ideal_for' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get bookings for this event space.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
