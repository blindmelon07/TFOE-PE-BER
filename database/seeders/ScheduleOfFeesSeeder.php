<?php

namespace Database\Seeders;

use App\Enums\FeeFrequency;
use App\Enums\ShareAllocation;
use App\Models\FeeType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The national Schedule of Fees (EY 2026), itemized. Safe to run again: fee types are matched by code
 * and their items replaced.
 */
class ScheduleOfFeesSeeder extends Seeder
{
    public function run(): void
    {
        $national = ShareAllocation::National;
        $region = ShareAllocation::Region;
        $district = ShareAllocation::District;

        $fees = [
            'NEW-MEMBER' => [
                'name' => 'New Member',
                'frequency' => FeeFrequency::OneTime,
                'description' => 'Membership fees of a new Eagle.',
                'items' => [
                    ['National Dues', 600, $national],
                    ['Affiliation', 200, $national],
                    ['Accident Insurance', 100, $national],
                    ['Alalayang Agila', 100, $national],
                    ['Disaster Fund', 200, $national],
                    ['Magna Carta', 400, $national],
                    ['Orients', 300, $national],
                    ['ID', 100, $national],
                    ['PIN', 100, $national],
                    ['Building Fund', 100, $national],
                    ['Regional Governor', 100, $region],
                    ['District Governor', 100, $district],
                    ['Yakap ng Agila Media', 100, $national],
                ],
            ],
            'RENEW-REGULAR' => [
                'name' => 'Renewal of Regular Member',
                'frequency' => FeeFrequency::Annual,
                'description' => 'Yearly renewal of a regular Eagle.',
                'items' => [
                    ['National Dues', 600, $national],
                    ['Accident Insurance', 100, $national],
                    ['Alalayang Agila', 100, $national],
                    ['Disaster Fund', 200, $national],
                    ['ID', 100, $national],
                    ['Building Fund', 100, $national],
                    ['Regional Governor', 100, $region],
                    ['District Governor', 100, $district],
                    ['Yakap ng Agila Media', 100, $national],
                ],
            ],
            'LADY-RECOG' => [
                'name' => 'Recognition of Lady Eagle',
                'frequency' => FeeFrequency::OneTime,
                'description' => 'Recognition fees of a new Lady Eagle. Magna Carta is billed separately (optional).',
                'items' => [
                    ['National Dues', 400, $national],
                    ['Affiliation', 200, $national],
                    ['Accident Insurance', 100, $national],
                    ['Alalayang Agila', 100, $national],
                    ['Disaster Fund', 200, $national],
                    ['Orients', 300, $national],
                    ['ID', 100, $national],
                    ['PIN', 100, $national],
                    ['Building Fund', 100, $national],
                    ['Regional Governor', 100, $region],
                    ['District Governor', 100, $district],
                    ['Yakap ng Agila Media', 100, $national],
                ],
            ],
            'LADY-MAGNA' => [
                'name' => 'Magna Carta (Lady Eagles, optional)',
                'frequency' => FeeFrequency::OneTime,
                'description' => 'Optional Magna Carta for Lady Eagles.',
                'items' => [
                    ['Magna Carta', 400, $national],
                ],
            ],
            'RENEW-LADY' => [
                'name' => 'Renewal of Lady Eagle',
                'frequency' => FeeFrequency::Annual,
                'description' => 'Yearly renewal of a Lady Eagle.',
                'items' => [
                    ['National Dues', 400, $national],
                    ['Accident Insurance', 100, $national],
                    ['Alalayang Agila', 100, $national],
                    ['Disaster Fund', 200, $national],
                    ['ID', 100, $national],
                    ['Building Fund', 100, $national],
                    ['Regional Governor', 100, $region],
                    ['District Governor', 100, $district],
                    ['Yakap ng Agila Media', 100, $national],
                ],
            ],
            'JUNIOR' => [
                'name' => 'Junior Eagle',
                'frequency' => FeeFrequency::OneTime,
                'description' => 'Junior Eagle fees. May be paid by the sponsoring club.',
                'items' => [
                    ['ID', 70, $national],
                    ['Orientation', 150, $national],
                    ["Governor's Fund (District)", 40, $district],
                    ["Governor's Fund (Region)", 40, $region],
                    ['Accident Insurance', 100, $national],
                ],
            ],
            'RENEW-JUNIOR' => [
                'name' => 'Renewal of Junior Eagle',
                'frequency' => FeeFrequency::Annual,
                'description' => 'Yearly renewal of a Junior Eagle.',
                'items' => [
                    ['ID', 70, $national],
                    ["Governor's Fund (District)", 40, $district],
                    ["Governor's Fund (Region)", 40, $region],
                    ['Accident Insurance', 100, $national],
                ],
            ],
        ];

        DB::transaction(function () use ($fees): void {
            foreach ($fees as $code => $fee) {
                $feeType = FeeType::query()->updateOrCreate(['code' => $code], [
                    'name' => $fee['name'],
                    'frequency' => $fee['frequency'],
                    'description' => $fee['description'],
                    'amount' => array_sum(array_column($fee['items'], 1)) * 100,
                    'is_active' => true,
                ]);

                $feeType->syncItems(array_map(fn (array $item): array => [
                    'name' => $item[0],
                    'amount' => $item[1] * 100,
                    'allocation' => $item[2],
                ], $fee['items']));
            }
        });
    }
}
