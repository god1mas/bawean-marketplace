<?php

namespace App\Models;

use App\Enums\VerificationEvidenceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([])]
#[Hidden(['disk', 'path'])]
class VerificationEvidence extends Model
{
    protected $table = 'verification_evidences';

    public function verificationRequest(): BelongsTo
    {
        return $this->belongsTo(VerificationRequest::class);
    }

    protected function casts(): array
    {
        return [
            'category' => VerificationEvidenceType::class,
            'size' => 'integer',
        ];
    }
}
