<?php

namespace App\Http\Controllers;

use App\Tutorial;
use Illuminate\Http\Request;

class TutorialController extends Controller
{
    /**
     * Check if current user is Admin/Superadmin or has the given tutorial permission.
     */
    private function canTutorial(string $ability): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        $businessId = (int) request()->session()->get('user.business_id');
        if ($user->can('superadmin') || $user->hasRole('Admin#' . $businessId) || (int) ($user->roleId ?? 0) === 1) {
            return true;
        }

        return $user->can('tutorial.' . $ability);
    }

    public function index()
    {
        if (! $this->canTutorial('view') && ! $this->canTutorial('create') && ! $this->canTutorial('update') && ! $this->canTutorial('delete')) {
            abort(403, 'Unauthorized action.');
        }

        $businessId = (int) request()->session()->get('user.business_id');
        $tutorials = Tutorial::where('business_id', $businessId)
            ->with('creator')
            ->orderBy('created_at', 'desc')
            ->get();

        $canCreate = $this->canTutorial('create');
        $canUpdate = $this->canTutorial('update');
        $canDelete = $this->canTutorial('delete');

        return view('tutorials.index', compact('tutorials', 'canCreate', 'canUpdate', 'canDelete'));
    }

    public function store(Request $request)
    {
        if (! $this->canTutorial('create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'nullable|string',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska|max:102400',
            'video_url' => 'nullable|url|max:500',
        ]);

        if (! $request->hasFile('video_file') && ! $request->filled('video_url')) {
            return redirect()->back()->withInput()->with('status', [
                'success' => 0,
                'msg' => 'Please upload a video file or provide a video URL.',
            ]);
        }

        $businessId = (int) $request->session()->get('user.business_id');
        $videoPath = null;

        if ($request->hasFile('video_file')) {
            $file = $request->file('video_file');
            $dir = public_path('uploads/tutorials/' . $businessId);
            if (! file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file->getClientOriginalName());
            $file->move($dir, $filename);
            $videoPath = 'uploads/tutorials/' . $businessId . '/' . $filename;
        }

        Tutorial::create([
            'business_id' => $businessId,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'video_path' => $videoPath,
            'video_url' => $request->input('video_url') ?: null,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('tutorials.index')->with('status', [
            'success' => 1,
            'msg' => 'Tutorial added successfully.',
        ]);
    }

    public function update(Request $request, $id)
    {
        if (! $this->canTutorial('update')) {
            abort(403, 'Unauthorized action.');
        }

        $businessId = (int) $request->session()->get('user.business_id');
        $tutorial = Tutorial::where('business_id', $businessId)->findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'nullable|string',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime,video/x-matroska|max:102400',
            'video_url' => 'nullable|url|max:500',
        ]);

        $videoPath = $tutorial->video_path;
        if ($request->hasFile('video_file')) {
            if (! empty($tutorial->video_path) && file_exists(public_path($tutorial->video_path))) {
                @unlink(public_path($tutorial->video_path));
            }
            $file = $request->file('video_file');
            $dir = public_path('uploads/tutorials/' . $businessId);
            if (! file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
            $filename = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $file->getClientOriginalName());
            $file->move($dir, $filename);
            $videoPath = 'uploads/tutorials/' . $businessId . '/' . $filename;
        }

        $tutorial->update([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'video_path' => $videoPath,
            'video_url' => $request->input('video_url') ?: null,
        ]);

        return redirect()->route('tutorials.index')->with('status', [
            'success' => 1,
            'msg' => 'Tutorial updated successfully.',
        ]);
    }

    public function destroy($id)
    {
        if (! $this->canTutorial('delete')) {
            abort(403, 'Unauthorized action.');
        }

        $businessId = (int) request()->session()->get('user.business_id');
        $tutorial = Tutorial::where('business_id', $businessId)->findOrFail($id);

        if (! empty($tutorial->video_path) && file_exists(public_path($tutorial->video_path))) {
            @unlink(public_path($tutorial->video_path));
        }

        $tutorial->delete();

        return response()->json([
            'success' => true,
            'msg' => 'Tutorial deleted successfully.',
        ]);
    }
}
