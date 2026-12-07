<?php

namespace App\Http\Controllers;

use App\Services\RecruitmentGoogleSheetSyncService;
use Illuminate\Http\Request;

class RecruitmentSheetSyncController extends Controller
{
    protected RecruitmentGoogleSheetSyncService $syncService;

    public function __construct(RecruitmentGoogleSheetSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * Pull latest data from all department sheets via Google Apps Script Web App.
     */
    public function syncNow(Request $request)
    {
        if (! auth()->user()->can('candidate.view')) {
            abort(403, 'Unauthorized action.');
        }

        $configId = $request->filled('config_id') ? (int) $request->input('config_id') : null;
        $pushedLocal = $this->syncService->pushPendingLocalCandidates($configId);
        $result = $this->syncService->syncFromWebApp($configId, true);
        if (! empty($result['success']) && $pushedLocal > 0) {
            $result['message'] = "Pushed {$pushedLocal} local candidate(s) to Drive. " . $result['message'];
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result, ! empty($result['success']) ? 200 : 422);
        }

        if (! empty($result['success'])) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message']);
    }

    /**
     * Save Google Sheet sync configuration (Web App URL, secret, auto-sync toggle).
     */
    public function saveConfig(Request $request)
    {
        if (! auth()->user()->can('candidate.create') && ! auth()->user()->can('candidate.update')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'config_id' => 'nullable|integer|min:1',
            'spreadsheet_url' => 'nullable|url|max:500',
            'webapp_url' => 'nullable|url|max:500',
            'sync_secret' => 'nullable|string|max:120',
            'auto_sync_enabled' => 'nullable|boolean',
        ]);

        $configId = ! empty($validated['config_id']) ? (int) $validated['config_id'] : null;
        $spreadsheetId = null;
        if (! empty($validated['spreadsheet_url']) && preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]+)#', $validated['spreadsheet_url'], $m)) {
            $spreadsheetId = $m[1];
        }

        $saved = $this->syncService->saveConfig([
            'spreadsheet_id' => $spreadsheetId,
            'spreadsheet_url' => $validated['spreadsheet_url'] ?? null,
            'webapp_url' => $validated['webapp_url'] ?? '',
            'sync_secret' => $validated['sync_secret'] ?? null,
            'auto_sync_enabled' => $request->has('auto_sync_enabled') ? (bool) $request->input('auto_sync_enabled') : true,
        ], $configId);

        if (! empty($validated['webapp_url']) && $request->boolean('sync_after_save')) {
            $targetCfgId = $saved ? (int) $saved->id : $configId;
            $pushedLocal = $this->syncService->pushPendingLocalCandidates($targetCfgId);
            $syncResult = $this->syncService->syncFromWebApp($targetCfgId, true);
            if (! empty($syncResult['success'])) {
                $prefix = $pushedLocal > 0 ? "Pushed {$pushedLocal} pending local candidate(s). " : '';
                return redirect()->back()->with('success', 'Google Sheet connected! ' . $prefix . $syncResult['message']);
            }
            return redirect()->back()->with('error', 'Config saved, but initial live sync returned: ' . ($syncResult['message'] ?? 'Unknown error'));
        }

        return redirect()->back()->with('success', 'Google Sheet sync configuration saved.');
    }

    /**
     * Manual multi-sheet .xlsx upload sync (fallback if Web App isn't deployed yet).
     */
    public function syncFromFile(Request $request)
    {
        if (! auth()->user()->can('candidate.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'config_id' => 'nullable|integer|min:1',
            'sheet_file' => 'required|file|mimes:xlsx|max:20480',
        ]);

        $configId = $request->filled('config_id') ? (int) $request->input('config_id') : null;
        $file = $request->file('sheet_file');
        $result = $this->syncService->syncFromXlsx($file->getRealPath(), $configId, $request->boolean('prune_missing'));

        if (! empty($result['success'])) {
            return redirect()->back()->with('success', $result['message']);
        }

        return redirect()->back()->with('error', $result['message'] ?? 'Failed to sync spreadsheet.');
    }
}
