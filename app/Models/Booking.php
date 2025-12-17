<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'booking_reference',
        'event_space_id',
        'full_name',
        'email',
        'phone',
        'organization',
        'event_date',
        'event_start_time',
        'event_end_time',
        'guest_count',
        'event_type',
        'additional_details',
        'status',
        'notes',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the event space for this booking.
     */
    public function eventSpace(): BelongsTo
    {
        return $this->belongsTo(EventSpace::class);
    }

    /**
     * Get the user who created this booking.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who approved this booking.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the technicians assigned to this booking.
     */
    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'booking_technicians', 'booking_id', 'technician_id')
            ->withPivot('assigned_by', 'assigned_at', 'notes')
            ->withTimestamps();
    }
}
