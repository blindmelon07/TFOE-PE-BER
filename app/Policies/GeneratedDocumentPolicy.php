<?php

namespace App\Policies;

use App\Models\GeneratedDocument;
use App\Models\User;

class GeneratedDocumentPolicy
{
    /**
     * Staff with document access, or the member the document belongs to.
     */
    public function download(User $user, GeneratedDocument $document): bool
    {
        if ($user->can('documents.view')) {
            return true;
        }

        return $user->member !== null && $user->member->id === $document->member_id;
    }
}
