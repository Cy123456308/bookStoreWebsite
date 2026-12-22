<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NavController extends Controller
{
    public function adminIndex(): JsonResponse
    {
        $items = DB::table('nav_items')->orderBy('order', 'asc')->get();
        return response()->json($items->map(fn($n) => $this->toArray($n))->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        if (empty($data['id'])) {
            $data['id'] = Str::random(20);
        }
        $data['visible'] = $data['visible'] ?? true;
        $data['order'] = $data['order'] ?? 0;
        DB::table('nav_items')->insert($data);
        return response()->json($this->toArray((object) $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('nav_items')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        unset($data['id']);
        DB::table('nav_items')->where('id', $id)->update($data);
        $updated = DB::table('nav_items')->where('id', $id)->first();
        return response()->json($this->toArray($updated));
    }

    public function destroy(string $id): JsonResponse
    {
        $n = DB::table('nav_items')->where('id', $id)->first();
        if (!$n) {
            return response()->json(['error' => 'not found'], 404);
        }
        DB::table('nav_items')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $items = $request->json()->input('items', []);
        foreach ($items as $item) {
            DB::table('nav_items')
                ->where('id', $item['id'])
                ->update(['order' => $item['order']]);
        }
        return response()->json(['ok' => true]);
    }

    private function toArray($n): array
    {
        return [
            'id' => $n->id,
            'label' => $n->label,
            'to' => $n->to,
            'order' => (int) $n->order,
            'visible' => (bool) $n->visible,
        ];
    }
}
