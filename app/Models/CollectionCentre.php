<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class CollectionCentre extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'mobile',
        'alternative_mobile',
        'email',
        'state', 'district', 'police_station', 'pincode',
        'address',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $centre) {
            if (!$centre->code) {
                $last = DB::table('collection_centres')->lockForUpdate()->max('id');
                $centre->code = 'CC' . str_pad((string) (($last ?: 0) + 1), 3, '0', STR_PAD_LEFT);
                while (self::withTrashed()->where('code', $centre->code)->exists()) {
                    $last++;
                    $centre->code = 'CC' . str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'collection_centre_id');
    }

    public function users(): HasMany { return $this->hasMany(User::class); }
    public function getDisplayNameAttribute(): string { return ($this->code ? $this->code . ' — ' : '') . $this->name; }
}
