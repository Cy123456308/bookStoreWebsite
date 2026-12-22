<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DownloadController extends Controller
{
    public function index(): JsonResponse
    {
        $items = DB::table('downloads')->get();
        return response()->json($items->map(fn($d) => $this->toArray($d))->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        if (empty($data['id'])) {
            $data['id'] = Str::random(20);
        }
        DB::table('downloads')->insert($data);
        return response()->json($this->toArray((object) $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('downloads')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        unset($data['id']);
        DB::table('downloads')->where('id', $id)->update($data);
        $updated = DB::table('downloads')->where('id', $id)->first();
        return response()->json($this->toArray($updated));
    }

    public function destroy(string $id): JsonResponse
    {
        $d = DB::table('downloads')->where('id', $id)->first();
        if (!$d) {
            return response()->json(['error' => 'not found'], 404);
        }
        DB::table('downloads')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function toArray($d): array
    {
        return [
            'id' => $d->id,
            'name' => $d->name,
            'url' => $d->url,
            'size' => $d->size,
            'description' => $d->description,
            'publishedAt' => $d->publishedAt,
        ];
    }
}
