<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeIdCard;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeIdCardService
{
    /**
     * Issue a new ID card or replace an existing active card.
     */
    public static function generateOrReplaceCard(
        int $employeeId,
        ?string $issueDate = null,
        ?string $expiryDate = null,
        ?int $createdBy = null
    ): EmployeeIdCard {
        return DB::transaction(function () use ($employeeId, $issueDate, $expiryDate, $createdBy) {
            $employee = Employee::findOrFail($employeeId);
            $year = (int)date('Y');
            $issue = $issueDate ? Carbon::parse($issueDate) : Carbon::today();
            // Default 3 years validity from issue date
            $expiry = $expiryDate ? Carbon::parse($expiryDate) : (clone $issue)->addYears(3)->subDay();

            // Find existing active card
            $existingActive = EmployeeIdCard::where('employee_id', $employeeId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            $latestVersion = (int)EmployeeIdCard::where('employee_id', $employeeId)->max('version') ?: 0;
            $newVersion = $latestVersion + 1;

            if ($existingActive) {
                $existingActive->update([
                    'status' => 'replaced',
                    'replaced_at' => now(),
                ]);
            }

            // Generate unique card number: e.g. BPL-ID-2026-000001
            $cardNumber = self::generateNextCardNumber($year);

            // Generate cryptographically random, non-guessable verification token (48 hex chars)
            $token = Str::random(32) . bin2hex(random_bytes(8));

            $card = EmployeeIdCard::create([
                'employee_id' => $employeeId,
                'card_number' => $cardNumber,
                'issue_date' => $issue->format('Y-m-d'),
                'expiry_date' => $expiry->format('Y-m-d'),
                'version' => $newVersion,
                'status' => 'active',
                'verification_token' => $token,
                'created_by' => $createdBy,
            ]);

            if (function_exists('activity')) {
                activity('id_card')
                    ->performedOn($card)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'employee_id' => $employee->user->employee_id ?? $employeeId,
                        'card_number' => $cardNumber,
                        'version' => $newVersion,
                        'is_replacement' => ($existingActive !== null),
                    ])
                    ->log("Issued ID Card '{$cardNumber}' (v{$newVersion}) for employee {$employee->full_name}");
            }

            return $card;
        });
    }

    /**
     * Generate the next sequential card number with locking.
     */
    public static function generateNextCardNumber(int $year): string
    {
        $prefix = "BPL-ID-{$year}-";

        // Query the highest existing card number for the given year
        $lastCard = EmployeeIdCard::where('card_number', 'like', "{$prefix}%")
            ->orderByDesc('card_number')
            ->lockForUpdate()
            ->first();

        if ($lastCard) {
            $lastSeq = (int)substr($lastCard->card_number, strlen($prefix));
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad((string)$nextSeq, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Regenerate the cryptographically secure QR verification token for an existing card.
     */
    public static function regenerateQrToken(int $cardId, ?int $userId = null): EmployeeIdCard
    {
        return DB::transaction(function () use ($cardId, $userId) {
            $card = EmployeeIdCard::with('employee')->findOrFail($cardId);
            $oldToken = $card->verification_token;
            $newToken = Str::random(32) . bin2hex(random_bytes(8));

            $card->update([
                'verification_token' => $newToken,
            ]);

            if (function_exists('activity')) {
                activity('id_card')
                    ->performedOn($card)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'card_number' => $card->card_number,
                        'employee_id' => $card->employee->user->employee_id ?? $card->employee_id,
                    ])
                    ->log("Regenerated QR verification token for ID Card {$card->card_number}");
            }

            return $card;
        });
    }

    /**
     * Revoke an active ID card.
     */
    public static function revokeCard(int $cardId, ?int $userId = null, ?string $reason = null): EmployeeIdCard
    {
        return DB::transaction(function () use ($cardId, $userId, $reason) {
            $card = EmployeeIdCard::with('employee')->findOrFail($cardId);

            $card->update([
                'status' => 'revoked',
                'revoked_at' => now(),
                'remarks' => $reason,
            ]);

            if (function_exists('activity')) {
                activity('id_card')
                    ->performedOn($card)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'card_number' => $card->card_number,
                        'reason' => $reason,
                    ])
                    ->log("Revoked ID Card {$card->card_number} for employee {$card->employee->full_name}");
            }

            return $card;
        });
    }

    /**
     * Get the public verification URL for a given token.
     */
    public static function getVerificationUrl(string $token): string
    {
        return url('/verify/employee/' . $token);
    }

    /**
     * Generate an SVG data URI QR code for a card's verification token.
     */
    public static function getCardQrSvgDataUri(EmployeeIdCard $card, int $size = 140): string
    {
        $url = self::getVerificationUrl($card->verification_token);
        return QrCodeService::svgDataUri($url, $size);
    }

    /**
     * Generate a crisp PNG data URI QR code for a card's verification token.
     */
    public static function getCardQrPngDataUri(EmployeeIdCard $card, int $moduleSize = 6, int $margin = 2): string
    {
        $url = self::getVerificationUrl($card->verification_token);
        return QrCodeService::pngDataUri($url, $moduleSize, $margin);
    }
}
