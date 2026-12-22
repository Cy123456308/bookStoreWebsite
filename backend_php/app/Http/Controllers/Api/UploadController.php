<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    private const ALLOWED_MIME = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
    private const MAX_SIZE = 5 * 1024 * 1024; // 5MB

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file',
        ]);

        $file = $request->file('file');

        if (!in_array($file->getMimeType(), self::ALLOWED_MIME, true)) {
            return response()->json(['error' => 'Unsupported file type'], 422);
        }

        if ($file->getSize() > self::MAX_SIZE) {
            return response()->json(['error' => 'File too large (max 5MB)'], 422);
        }

        $filename = Str::random(20) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('uploads', $filename, 'public');
        if ($path === false) {
            return response()->json(['error' => 'Could not store uploaded file'], 500);
        }

        $url = '/uploads/' . $filename;

        $publicBaseUrl = env('PUBLIC_BASE_URL');
        if ($publicBaseUrl) {
            $url = rtrim($publicBaseUrl, '/') . $url;
        }

        return response()->json(['url' => $url]);
    }
}
