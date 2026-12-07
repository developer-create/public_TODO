<?php

namespace Modules\ManagementDiscussion\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class BaseController extends Controller
{
    protected function businessId(): int
    {
        if (request()->hasSession()) {
            return (int) request()->session()->get('user.business_id');
        }

        return (int) (auth()->check() ? auth()->user()->business_id : 0);
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (
            $user->can('superadmin')
            || $user->can('management_discussion.view')
            || $user->can('project_checklist.view')
        ) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }

    protected function authorizeCreate(): void
    {
        $user = auth()->user();
        if ($user->can('superadmin') || $user->can('management_discussion.create') || $user->can('project_checklist.create')) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }

    protected function authorizeUpdate(): void
    {
        $user = auth()->user();
        if ($user->can('superadmin') || $user->can('management_discussion.update') || $user->can('project_checklist.update')) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }

    protected function authorizeDelete(): void
    {
        $user = auth()->user();
        if ($user->can('superadmin') || $user->can('management_discussion.delete') || $user->can('project_checklist.delete')) {
            return;
        }
        abort(403, 'Unauthorized action.');
    }

    protected function canApprove(): bool
    {
        $user = auth()->user();

        return $user->can('superadmin') || $user->can('management_discussion.approve');
    }

    protected function dateRange(Request $request): array
    {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            return [
                substr((string) $request->input('start_date'), 0, 10),
                substr((string) $request->input('end_date'), 0, 10),
            ];
        }

        return [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()];
    }
}
