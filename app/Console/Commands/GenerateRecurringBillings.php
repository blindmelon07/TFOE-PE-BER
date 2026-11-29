<?php

namespace App\Console\Commands;

use App\Actions\Billing\GenerateBillingsAction;
use App\Enums\FeeFrequency;
use App\Models\FeeType;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('billings:generate-recurring {--date= : Generate as if today were this date (Y-m-d)}')]
#[Description('Generate billings for the current period of every active recurring fee type')]
class GenerateRecurringBillings extends Command
{
    public function handle(GenerateBillingsAction $generate): int
    {
        $today = $this->option('date') ? now()->parse((string) $this->option('date')) : now();

        $feeTypes = FeeType::query()
            ->where('is_active', true)
            ->where('frequency', '!=', FeeFrequency::OneTime)
            ->orderBy('id')
            ->get();

        foreach ($feeTypes as $feeType) {
            [$period, $dueDate] = self::period($feeType->frequency, $today);

            $count = $generate->handle($feeType, $period, $dueDate);

            $this->components->info("{$feeType->name} ({$period}): {$count} billing(s) created.");
        }

        return self::SUCCESS;
    }

    /**
     * Period label and due date for the period containing the given date.
     *
     * @return array{0: string, 1: CarbonInterface}
     */
    public static function period(FeeFrequency $frequency, CarbonInterface $date): array
    {
        return match ($frequency) {
            FeeFrequency::Monthly => [$date->format('Y-m'), $date->endOfMonth()->startOfDay()],
            FeeFrequency::Quarterly => [$date->format('Y').'-Q'.$date->quarter, $date->endOfQuarter()->startOfDay()],
            FeeFrequency::Annual => [$date->format('Y'), $date->endOfYear()->startOfDay()],
            FeeFrequency::OneTime => [$date->format('Y-m-d'), $date->addDays(30)->startOfDay()],
        };
    }
}
