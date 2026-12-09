<?php

namespace App\Models;

use App\Models\Concerns\HasDateRangeScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasDateRangeScope;
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('labOrders', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
    }
    protected $fillable = [
        'patient_id',
        'name',
        'gender',
        'dob',
        'age',
        'age_years',
        'age_months',
        'age_days',
        'mobile',
        'email',
        'blood_group',
        'emergency_contact',
        'address',
        'city',
        'state',
        'pincode',
        'is_active',
        'registered_by',
    ];

    public static function generateUniquePatientId(): string
    {
        return \App\Services\PrefixIdService::generate('patient');
    }

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getAgeDisplayAttribute()
    {
        return $this->getAgeDisplayOn();
    }

    public function getAgeDisplayOn($referenceDate = null)
    {
        $ageData = $this->getAgeDetailOn($referenceDate);
        
        $years = (int)$ageData['years'];
        $months = (int)$ageData['months'];
        $days = (int)$ageData['days'];
        
        $parts = [];
        
        if ($years > 0) {
            $parts[] = $years . ' ' . ($years === 1 ? 'Year' : 'Years');
        }
        
        if ($months > 0) {
            $parts[] = $months . ' ' . ($months === 1 ? 'Month' : 'Months');
        }
        
        if ($days > 0) {
            $parts[] = $days . ' ' . ($days === 1 ? 'Day' : 'Days');
        }
        
        return !empty($parts) ? implode(' ', $parts) : '0 Days';
    }

    public function getAgeDetailOn($referenceDate = null)
    {
        if ($this->dob) {
            $dob = \Carbon\Carbon::parse($this->dob);
            $ref = $referenceDate ? \Carbon\Carbon::parse($referenceDate) : \Carbon\Carbon::today();
            
            if ($dob->greaterThan($ref)) {
                return ['years' => 0, 'months' => 0, 'days' => 0];
            }
            
            $diff = $dob->diff($ref);
            return [
                'years' => $diff->y,
                'months' => $diff->m,
                'days' => $diff->d,
            ];
        }
        
        return [
            'years' => (int)($this->age_years ?? $this->age ?? 0),
            'months' => (int)($this->age_months ?? 0),
            'days' => (int)($this->age_days ?? 0),
        ];
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class)->orderByDesc('created_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('created_at');
    }
}
