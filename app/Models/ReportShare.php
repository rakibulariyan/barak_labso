<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportShare extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('collection_centre_access', function ($query) {
            if (\App\Services\CollectionCentreAccess::isCcUser()) {
                $query->whereHas('labOrder', fn($orders) => $orders->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()));
            }
        });
    }
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_WHATSAPP_API = 'whatsapp_api';
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_QR = 'qr';

    public const STATUS_LINK_GENERATED = 'link_generated';
    public const STATUS_WHATSAPP_OPENED = 'whatsapp_opened';
    public const STATUS_EMAIL_SUBMITTED = 'email_submitted';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'lab_order_id',
        'report_id',
        'report_version',
        'shared_by',
        'channel',
        'recipient_contact',
        'recipient_masked',
        'scope',
        'selected_order_test_ids',
        'attach_pdf',
        'custom_message',
        'token_hash',
        'status',
        'provider_message_id',
        'error_message',
        'consent_confirmed_at',
        'recipient_confirmed_at',
        'expires_at',
        'revoked_at',
        'revoked_by',
        'revoke_reason',
        'otp_hash',
        'otp_expires_at',
        'otp_attempts',
        'otp_verified_at',
        'last_accessed_at',
        'access_count',
    ];

    protected function casts(): array
    {
        return [
            'recipient_contact' => 'encrypted',
            'selected_order_test_ids' => 'array',
            'attach_pdf' => 'boolean',
            'consent_confirmed_at' => 'datetime',
            'recipient_confirmed_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_verified_at' => 'datetime',
            'last_accessed_at' => 'datetime',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shared_by');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public static function hashToken(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    public static function maskContact(string $contact, string $channel): string
    {
        $contact = trim($contact);

        if ($channel === self::CHANNEL_EMAIL || str_contains($contact, '@')) {
            $parts = explode('@', $contact, 2);
            $local = $parts[0] ?? '';
            $domain = $parts[1] ?? '';
            if (strlen($local) <= 2) {
                $maskedLocal = substr($local, 0, 1) . '***';
            } else {
                $maskedLocal = substr($local, 0, 2) . str_repeat('*', max(3, strlen($local) - 2));
            }
            return $domain !== '' ? $maskedLocal . '@' . $domain : $maskedLocal;
        }

        $digits = preg_replace('/\D+/', '', $contact);
        $len = strlen($digits);
        if ($len <= 4) {
            return str_repeat('*', max(4, $len));
        }
        $prefix = str_starts_with($contact, '+') ? '+' . substr($digits, 0, 2) . ' ' : '';
        $tail = substr($digits, -4);
        $maskLen = max(4, $len - ($prefix !== '' ? 6 : 4));

        return $prefix . str_repeat('*', $maskLen) . $tail;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null || $this->status === self::STATUS_REVOKED;
    }

    public function isReportValid(): bool
    {
        return $this->report !== null
            && $this->report->status === 'released'
            && $this->labOrder !== null
            && $this->labOrder->status === 'released';
    }

    public function isAccessible(): bool
    {
        return !$this->isExpired() && !$this->isRevoked() && $this->isReportValid();
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->isRevoked()) {
            return self::STATUS_REVOKED;
        }
        if ($this->isExpired()) {
            return 'expired';
        }
        return $this->status;
    }

    public function getChannelLabelAttribute(): string
    {
        return match ($this->channel) {
            self::CHANNEL_WHATSAPP_API => 'WhatsApp Business API',
            self::CHANNEL_WHATSAPP => 'WhatsApp',
            self::CHANNEL_EMAIL => 'Email',
            self::CHANNEL_QR => 'QR Code',
            default => ucfirst($this->channel),
        };
    }

    public function revoke(?int $userId = null, string $reason = 'Revoked by staff'): void
    {
        if ($this->revoked_at !== null) {
            return;
        }

        $this->update([
            'status' => self::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_by' => $userId,
            'revoke_reason' => $reason,
        ]);
    }
}
