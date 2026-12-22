<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BannerController extends Controller
{
    public function index(): JsonResponse
    {
        $items = DB::table('banners')->orderBy('sortWeight', 'asc')->get();
        return response()->json($items->map(fn($b) => $this->toArray($b))->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => 'nullable|string|max:100|unique:banners,id',
            'image' => 'required|string|max:255',
            'title' => 'nullable|string|max:255',
            'link' => 'nullable|string|max:255',
            'order' => 'nullable|integer',
            'sortWeight' => 'nullable|integer',
        ]);
        $data['id'] = filled($data['id'] ?? null) ? $data['id'] : Str::random(20);
        $data['order'] = $data['order'] ?? 0;
        $data['sortWeight'] = $data['sortWeight'] ?? 0;
        DB::table('banners')->insert($data);
        return response()->json($this->toArray((object) $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('banners')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        unset($data['id']);
        DB::table('banners')->where('id', $id)->update($data);
        $updated = DB::table('banners')->where('id', $id)->first();
        return response()->json($this->toArray($updated));
    }

    public function destroy(string $id): JsonResponse
    {
        $b = DB::table('banners')->where('id', $id)->first();
        if (!$b) {
            return response()->json(['error' => 'not found'], 404);
        }
        DB::table('banners')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function toArray($b): array
    {
        return [
            'id' => $b->id,
            'image' => $b->image,
            'title' => $b->title,
            'link' => $b->link,
            'order' => (int) $b->order,
            'sortWeight' => (int) $b->sortWeight,
        ];
    }
}
