<?php

namespace App\Enums;

enum ProductModerationStatus: string
{
    case None = 'none';
    case PendingReview = 'pending_review';
    case RevisionRequired = 'revision_required';
    case Suspended = 'suspended';
    case Rejected = 'rejected';
}
