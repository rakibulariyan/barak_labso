<?php

namespace App\Services;

use App\Models\PrefixIdConfig;
use App\Models\PrefixIdSequence;
use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PrefixIdService
{
    public const SUPPORTED_TOKENS = ['{PREFIX}', '{YYYY}', '{YY}', '{MM}', '{DD}', '{SEQ}'];

    /**
     * Authoritatively generate the next formatted identifier for a given entity key.
     * Concurrency-safe via database transaction and row-level locking.
     *
     * @param string $entityKey
     * @param DateTimeInterface|null $date
     * @return string
     */
    public static function generate(string $entityKey, ?DateTimeInterface $date = null): string
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $evalDate = $date ?? new DateTime('now', new DateTimeZone($tz));

        return DB::transaction(function () use ($entityKey, $evalDate) {
            $config = PrefixIdConfig::where('entity_key', $entityKey)
                ->lockForUpdate()
                ->first();

            if (!$config) {
                throw new InvalidArgumentException("Prefix ID configuration for entity '{$entityKey}' not found.");
            }

            if (!$config->is_active) {
                throw new RuntimeException("Prefix ID configuration for entity '{$config->display_name}' is currently inactive.");
            }

            $periodKey = self::resolvePeriodKey($config->reset_period, $evalDate);

            $sequence = PrefixIdSequence::where('prefix_id_config_id', $config->id)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = PrefixIdSequence::create([
                    'prefix_id_config_id' => $config->id,
                    'period_key' => $periodKey,
                    'current_number' => max(0, $config->starting_number - 1),
                ]);
            }

            $nextVal = $sequence->current_number + 1;
            $sequence->current_number = $nextVal;
            $sequence->save();

            return self::formatIdentifier(
                $config->format,
                $config->prefix,
                $nextVal,
                $config->padding,
                $evalDate
            );
        });
    }

    /**
     * Preview an identifier format string with arbitrary parameters without consuming or touching the database sequence.
     *
     * @param PrefixIdConfig|array $config
     * @param int|null $seqNumber
     * @param DateTimeInterface|null $date
     * @return string
     */
    public static function preview($config, ?int $seqNumber = null, ?DateTimeInterface $date = null): string
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $evalDate = $date ?? new DateTime('now', new DateTimeZone($tz));

        $format = is_array($config) ? ($config['format'] ?? '{PREFIX}-{YYYY}-{SEQ}') : $config->format;
        $prefix = is_array($config) ? ($config['prefix'] ?? '') : $config->prefix;
        $padding = is_array($config) ? (int)($config['padding'] ?? 5) : (int)$config->padding;
        $startingNumber = is_array($config) ? (int)($config['starting_number'] ?? 1) : (int)$config->starting_number;

        $sequence = $seqNumber ?? $startingNumber;

        return self::formatIdentifier($format, $prefix, $sequence, $padding, $evalDate);
    }

    /**
     * Get both current identifier and next previewed identifier for an existing configuration.
     *
     * @param PrefixIdConfig $config
     * @param DateTimeInterface|null $date
     * @return array
     */
    public static function getCurrentAndNext(PrefixIdConfig $config, ?DateTimeInterface $date = null): array
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $evalDate = $date ?? new DateTime('now', new DateTimeZone($tz));
        $periodKey = self::resolvePeriodKey($config->reset_period, $evalDate);

        $seqRow = PrefixIdSequence::where('prefix_id_config_id', $config->id)
            ->where('period_key', $periodKey)
            ->first();

        $currentNumber = $seqRow ? (int)$seqRow->current_number : max(0, $config->starting_number - 1);
        $nextNumber = $currentNumber > 0 ? ($currentNumber + 1) : $config->starting_number;

        $currentId = $currentNumber > 0 ? self::formatIdentifier($config->format, $config->prefix, $currentNumber, $config->padding, $evalDate) : 'None (Starts at ' . $config->starting_number . ')';
        $nextId = self::formatIdentifier($config->format, $config->prefix, $nextNumber, $config->padding, $evalDate);

        return [
            'period_key' => $periodKey,
            'current_number' => $currentNumber,
            'next_number' => $nextNumber,
            'current_id' => $currentId,
            'next_id' => $nextId,
        ];
    }

    /**
     * Resolve the period key based on reset option and date.
     *
     * @param string $resetPeriod
     * @param DateTimeInterface $date
     * @return string
     */
    public static function resolvePeriodKey(string $resetPeriod, DateTimeInterface $date): string
    {
        return match (strtolower($resetPeriod)) {
            'yearly' => $date->format('Y'),
            'monthly' => $date->format('Y-m'),
            'daily' => $date->format('Y-m-d'),
            default => 'all',
        };
    }

    /**
     * Replace tokens into a formatted business identifier.
     *
     * @param string $format
     * @param string $prefix
     * @param int $sequence
     * @param int $padding
     * @param DateTimeInterface $date
     * @return string
     */
    public static function formatIdentifier(
        string $format,
        string $prefix,
        int $sequence,
        int $padding,
        DateTimeInterface $date
    ): string {
        $paddedSeq = sprintf('%0' . max(1, $padding) . 'd', $sequence);

        $replacements = [
            '{PREFIX}' => $prefix,
            '{YYYY}' => $date->format('Y'),
            '{YY}' => $date->format('y'),
            '{MM}' => $date->format('m'),
            '{DD}' => $date->format('d'),
            '{SEQ}' => $paddedSeq,
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $format);
    }

    /**
     * Validate format template string against supported tokens and required {SEQ}.
     *
     * @param string $format
     * @return array [bool $isValid, string|null $errorMessage]
     */
    public static function validateFormat(string $format): array
    {
        if (trim($format) === '') {
            return [false, 'Format pattern is required.'];
        }

        if (!str_contains($format, '{SEQ}')) {
            return [false, 'Format pattern must contain the sequence token {SEQ}.'];
        }

        // Find all tokens in {TOKEN} form
        preg_match_all('/\{[A-Z0-9_]+\}/', $format, $matches);
        $foundTokens = $matches[0] ?? [];

        foreach ($foundTokens as $token) {
            if (!in_array($token, self::SUPPORTED_TOKENS, true)) {
                return [false, "Unsupported token {$token}. Allowed tokens are: " . implode(', ', self::SUPPORTED_TOKENS)];
            }
        }

        return [true, null];
    }
}
