<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestStaffConfirmRequest;
use App\Http\Requests\GuestStaffRejectRequest;
use App\Models\GuestAppointmentPendingBooking;
use App\Models\MasterDataItem;
use App\Models\Role;
use App\Services\Appointment\GuestStaffReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestStaffReviewController extends Controller
{
    public function __construct(private GuestStaffReviewService $reviews)
    {
        parent::__construct();
    }

    public function queue(Request $request, string $roleSlug): View
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        return view('appointments.guest-pending-index', [
            'requests' => $this->reviews->queue([
                'search' => trim((string) $request->query('search', '')),
                'status' => trim((string) $request->query('status', 'all')),
            ], $request->user(), $this->activeRoleName($request)),
        ]);
    }

    public function detail(Request $request, string $roleSlug, int $pending): View
    {
        abort_unless($request->user()->can('appointments.view'), 403);

        $detail = $this->reviews->detail($pending, $request->user(), $this->activeRoleName($request));
        abort_if($detail === null, 404);

        return view('appointments.guest-pending-show', [
            'pending' => $detail['pending'],
            'submittedPhone' => $detail['submitted_phone'],
            'submittedEmail' => $detail['submitted_email'],
            'identityCandidates' => $detail['identity_candidates'],
            'genderOptions' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'gender'))
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function confirm(GuestStaffConfirmRequest $request, string $roleSlug, int $pending): RedirectResponse
    {
        $result = $this->reviews->confirm($pending, $request->validated(), $request->user(), $this->activeRoleName($request));

        if (! $result->success) {
            return back()->with('error', $result->message ?? 'The guest request could not be confirmed.');
        }

        return redirect()
            ->route('role.guest-pending-bookings.index', ['roleSlug' => $roleSlug])
            ->with('success', $result->message);
    }

    public function reject(GuestStaffRejectRequest $request, string $roleSlug, int $pending): RedirectResponse
    {
        $result = $this->reviews->reject(
            $pending,
            (string) $request->validated('rejection_reason'),
            $request->user(),
            $this->activeRoleName($request),
        );

        if (! $result->success) {
            return back()->with('error', $result->message ?? 'The guest request could not be rejected.');
        }

        return redirect()
            ->route('role.guest-pending-bookings.index', ['roleSlug' => $roleSlug])
            ->with('success', $result->message);
    }

    private function activeRoleName(Request $request): ?string
    {
        $activeRole = $request->attributes->get('activeRole');

        return $activeRole instanceof Role ? $activeRole->name : null;
    }
}
