<?php

namespace App\Jobs;

use App\Actions\Billing\GenerateBillingsAction;
use App\Models\FeeType;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class GenerateBillingsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 600;

    public function __construct(
        public int $feeTypeId,
        public string $periodLabel,
        public ?string $dueDate = null,
        public ?int $chapterId = null,
        public ?int $generatedBy = null,
    ) {}

    public function uniqueId(): string
    {
        return "{$this->feeTypeId}:{$this->periodLabel}:{$this->chapterId}";
    }

    public function handle(GenerateBillingsAction $action): void
    {
        $feeType = FeeType::query()->find($this->feeTypeId);

        if ($feeType === null) {
            return;
        }

        $action->handle(
            $feeType,
            $this->periodLabel,
            $this->dueDate ? Carbon::parse($this->dueDate) : null,
            $this->chapterId,
            $this->generatedBy ? User::query()->find($this->generatedBy) : null,
        );
    }
}
