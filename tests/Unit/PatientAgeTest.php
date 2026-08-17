<?php

namespace Tests\Unit;

use App\Models\Patient;
use Tests\TestCase;

class PatientAgeTest extends TestCase
{
    /**
     * Test various age component cases and expected output displays.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('ageDataProvider')]
    public function test_age_formatting_edge_cases(array $detailData, string $expectedDisplay): void
    {
        // Create an anonymous partial mock of Patient to mock getAgeDetailOn
        $patient = $this->getMockBuilder(Patient::class)
            ->onlyMethods(['getAgeDetailOn'])
            ->disableOriginalConstructor()
            ->getMock();

        $patient->method('getAgeDetailOn')->willReturn($detailData);

        $this->assertEquals($expectedDisplay, $patient->getAgeDisplayOn());
    }

    public static function ageDataProvider(): array
    {
        return [
            '0 years, 0 months, 1 day' => [
                ['years' => 0, 'months' => 0, 'days' => 1],
                '1 Day',
            ],
            '0 years, 0 months, 2 days' => [
                ['years' => 0, 'months' => 0, 'days' => 2],
                '2 Days',
            ],
            '0 years, 1 month, 0 days' => [
                ['years' => 0, 'months' => 1, 'days' => 0],
                '1 Month',
            ],
            '0 years, 2 months, 0 days' => [
                ['years' => 0, 'months' => 2, 'days' => 0],
                '2 Months',
            ],
            '1 year, 0 months, 0 days' => [
                ['years' => 1, 'months' => 0, 'days' => 0],
                '1 Year',
            ],
            '2 years, 0 months, 0 days' => [
                ['years' => 2, 'months' => 0, 'days' => 0],
                '2 Years',
            ],
            '1 year, 2 months, 0 days' => [
                ['years' => 1, 'months' => 2, 'days' => 0],
                '1 Year 2 Months',
            ],
            '1 year, 0 months, 5 days' => [
                ['years' => 1, 'months' => 0, 'days' => 5],
                '1 Year 5 Days',
            ],
            '2 years, 3 months, 7 days' => [
                ['years' => 2, 'months' => 3, 'days' => 7],
                '2 Years 3 Months 7 Days',
            ],
            '0 years, 0 months, 0 days' => [
                ['years' => 0, 'months' => 0, 'days' => 0],
                '0 Days',
            ],
        ];
    }
}
