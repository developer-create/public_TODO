<?php

namespace App\Http\Controllers;

use App\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function view($id)
    {
        $media = Media::findOrFail($id);
        $path = $this->resolveMediaPath($media);

        if (empty($path) || ! file_exists($path)) {
            abort(404, 'File not found');
        }

        return response()->file($path);
    }

    public function download($id)
    {
        $media = Media::findOrFail($id);
        $path = $this->resolveMediaPath($media);

        if (empty($path) || ! file_exists($path)) {
            abort(404, 'File not found');
        }

        return response()->download($path, $media->display_name);
    }

    protected function resolveMediaPath(Media $media)
    {
        $file_name = (string) $media->file_name;
        $decoded_file_name = urldecode($file_name);
        $normalized_file_name = str_replace('\\', '/', $decoded_file_name);
        $base_name = basename($normalized_file_name);

        $direct_candidates = [
            $file_name,
            $decoded_file_name,
            $normalized_file_name,
            $base_name,
        ];

        $candidates = [];
        foreach ($direct_candidates as $name) {
            if (empty($name)) {
                continue;
            }

            $trimmed = ltrim($name, '/');
            $candidates[] = public_path($trimmed);
            $candidates[] = storage_path('app/'.$trimmed);
            $candidates[] = public_path('uploads/media/'.$trimmed);
            $candidates[] = public_path('uploads/'.$trimmed);
            $candidates[] = storage_path('app/media/'.$trimmed);
            $candidates[] = storage_path('app/public/media/'.$trimmed);
            $candidates[] = storage_path('app/public/uploads/media/'.$trimmed);
        }

        foreach ($candidates as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        // Check via local/public disks to support different filesystem roots.
        $disk_candidates = [
            'media/'.$base_name,
            'uploads/media/'.$base_name,
            $normalized_file_name,
            ltrim($normalized_file_name, '/'),
        ];
        foreach (['local', 'public'] as $disk) {
            foreach ($disk_candidates as $relative_path) {
                if (empty($relative_path)) {
                    continue;
                }
                if (Storage::disk($disk)->exists($relative_path)) {
                    return Storage::disk($disk)->path($relative_path);
                }
            }
        }

        // Fallback for legacy records where filename may not include generated prefix.
        $search_dirs = [
            storage_path('app'),
            public_path('uploads/media'),
            public_path('uploads'),
            storage_path('app/media'),
            storage_path('app/public/media'),
            storage_path('app/public/uploads/media'),
        ];
        foreach ($search_dirs as $dir) {
            if (! is_dir($dir) || empty($base_name)) {
                continue;
            }

            $matches = glob($dir.DIRECTORY_SEPARATOR.'*_'.$base_name);
            if (! empty($matches) && file_exists($matches[0])) {
                return $matches[0];
            }

            $exact = $dir.DIRECTORY_SEPARATOR.$base_name;
            if (file_exists($exact)) {
                return $exact;
            }
        }

        return null;
    }
}
