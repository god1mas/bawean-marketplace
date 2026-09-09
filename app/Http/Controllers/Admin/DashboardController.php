<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductModerationStatus;
use App\Enums\ReportStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\VerificationRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Report;
use App\Models\SellerProfile;
use App\Models\VerificationRequest;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'reports_pending' => Report::query()->where('status', ReportStatus::Pending)->count(),
                'reports_reviewing' => Report::query()->where('status', ReportStatus::Reviewing)->count(),
                'verifications_pending' => VerificationRequest::query()->where('status', VerificationRequestStatus::Pending)->count(),
                'verifications_reviewing' => VerificationRequest::query()->where('status', VerificationRequestStatus::Reviewing)->count(),
                'products_pending' => Product::query()->where('moderation_status', ProductModerationStatus::PendingReview)->count(),
                'products_revision' => Product::query()->where('moderation_status', ProductModerationStatus::RevisionRequired)->count(),
                'products_suspended' => Product::query()->where('moderation_status', ProductModerationStatus::Suspended)->count(),
                'sellers_suspended' => SellerProfile::query()->where('operational_status', SellerOperationalStatus::Suspended)->count(),
            ],
        ]);
    }
}
