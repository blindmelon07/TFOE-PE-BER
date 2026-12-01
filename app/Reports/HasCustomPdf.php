<?php

namespace App\Reports;

use App\Models\User;
use Barryvdh\DomPDF\PDF;

/**
 * A report that prints as its own document instead of the generic table layout.
 */
interface HasCustomPdf
{
    /**
     * @param  array{settings: array<string, string|null>, user: User}  $context
     */
    public function toPdf(array $context): PDF;
}
