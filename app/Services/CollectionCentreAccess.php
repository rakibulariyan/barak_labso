<?php

namespace App\Services;

use App\Models\CollectionCentre;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class CollectionCentreAccess
{
    public static function user(): ?User { return Auth::user(); }
    public static function isCcUser(?User $user = null): bool
    {
        return (($user ?: self::user())?->account_type) === 'collection_centre';
    }
    public static function centre(?User $user = null): ?CollectionCentre
    {
        return ($user ?: self::user())?->collectionCentre;
    }
    public static function id(?User $user = null): ?int
    {
        return self::isCcUser($user) ? self::centre($user)?->id : null;
    }
    public static function scope(Builder $query, string $column = 'collection_centre_id'): Builder
    {
        return self::isCcUser() ? $query->where($column, self::id()) : $query;
    }
    public static function assertCentre(?int $centreId): void
    {
        if (self::isCcUser() && (int) $centreId !== (int) self::id()) {
            abort(403, 'This collection-centre account may only access its assigned centre.');
        }
        if (self::isCcUser() && (!self::centre() || !self::centre()->is_active)) {
            abort(403, 'The assigned collection centre is inactive.');
        }
    }
}
