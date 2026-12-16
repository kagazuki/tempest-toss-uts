<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\LetterApplication;
use App\Models\LetterDocument;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        if ($request->user()->isAdmin()) {
            return view('admin.dashboard', [
                'userStats' => $this->userStats(),
                'recentUsers' => User::with('student')->latest()->limit(6)->get(),
            ]);
        }

        if ($request->user()->isCoordinator()) {
            return view('coordinator.dashboard', [
                'reviewStats' => $this->reviewStats($request),
                'queue' => LetterApplication::with(['letterType', 'student.user'])
                    ->where('status', 'waiting')
                    ->oldest('submitted_at')
                    ->limit(8)
                    ->get(),
                'pendingSignedLetters' => LetterDocument::with(['application.letterType', 'application.student.user', 'uploader'])
                    ->where('document_kind', 'issued_letter')
                    ->where('review_status', 'pending')
                    ->oldest('uploaded_at')
                    ->limit(8)
                    ->get(),
                'pendingSignedLetterCount' => LetterDocument::where('document_kind', 'issued_letter')->where('review_status', 'pending')->count(),
                'myDecisions' => Approval::with('application.letterType', 'application.student.user')
                    ->where('approver_user_id', $request->user()->id)
                    ->latest('decided_at')
                    ->limit(5)
                    ->get(),
            ]);
        }

        $query = LetterApplication::where('student_id', $request->user()->student?->id ?? 0);

        $applications = (clone $query)
            ->with(['letterType', 'signedLetters'])
            ->latest('submitted_at')
            ->limit(6)
            ->get();

        $counts = (clone $query)
            ->selectRaw("status, COUNT(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('dashboard', compact('applications', 'counts'));
    }

    public function stats(Request $request): JsonResponse
    {
        if ($request->user()->isAdmin()) {
            return response()->json($this->userStats());
        }

        if ($request->user()->isCoordinator()) {
            return response()->json($this->reviewStats($request));
        }

        $query = LetterApplication::where('student_id', $request->user()->student?->id ?? 0);

        return response()->json([
            'waiting' => (clone $query)->where('status', 'waiting')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(),
            'rejected' => (clone $query)->where('status', 'rejected')->count(),
        ]);
    }

    private function reviewStats(Request $request): array
    {
        $decidedToday = Approval::whereDate('decided_at', today());

        return [
            'waiting' => LetterApplication::where('status', 'waiting')->count(),
            'approved_today' => (clone $decidedToday)->where('decision', 'approved')->count(),
            'rejected_today' => (clone $decidedToday)->where('decision', 'rejected')->count(),
            'mine' => Approval::where('approver_user_id', $request->user()->id)->count(),
        ];
    }

    private function userStats(): array
    {
        $byRole = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return [
            User::ROLE_STUDENT => (int) ($byRole[User::ROLE_STUDENT] ?? 0),
            User::ROLE_COORDINATOR => (int) ($byRole[User::ROLE_COORDINATOR] ?? 0),
            User::ROLE_ADMIN => (int) ($byRole[User::ROLE_ADMIN] ?? 0),
            'inactive' => User::where('is_active', false)->count(),
        ];
    }
}
