<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\Rule;

class Vehicle extends Model
{
    use SoftDeletes;

    public const TYPES = ['Sedan', 'Hatchback', 'SUV', 'Pickup', 'Van', 'Truck', 'Motorcycle', 'Other'];

    protected $fillable = ['user_id', 'vehicle_type', 'year', 'make', 'model', 'plate_number'];

    /** Validation rules shared by registration, user management and "My Vehicles". */
    public static function rules(?int $ignoreId = null): array
    {
        return [
            'vehicle_type' => ['required', Rule::in(self::TYPES)],
            'year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'make' => ['required', 'string', 'max:60'],
            'model' => ['required', 'string', 'max:60'],
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($ignoreId)],
        ];
    }

    public static function messages(): array
    {
        return ['plate_number.unique' => 'This plate number is already registered (it may belong to a deleted vehicle - restore that one instead).'];
    }

    public function setPlateNumberAttribute($value): void
    {
        $this->attributes['plate_number'] = strtoupper(trim($value));
    }

    /** e.g. "2018 Toyota Vios (Sedan)" */
    public function getFullLabelAttribute(): string
    {
        return "{$this->year} {$this->make} {$this->model} ({$this->vehicle_type})" . ($this->trashed() ? ' (inactive)' : '');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
