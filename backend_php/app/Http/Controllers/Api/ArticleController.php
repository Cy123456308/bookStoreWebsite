<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('articles');
        if ($request->input('featured') === 'true') {
            $query->where('featured', true);
        }
        $items = $query->orderBy('sortWeight', 'desc')
            ->orderBy('publishedAt', 'desc')
            ->get()
            ->map(fn($a) => $this->toArray($a))
            ->toArray();
        return response()->json($this->paginate($items, $request->input('page'), $request->input('pageSize')));
    }

    public function show(string $id): JsonResponse
    {
        $a = DB::table('articles')->where('id', $id)->first();
        if (!$a) {
            return response()->json(['error' => 'not found'], 404);
        }
        return response()->json($this->toArray($a));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        if (empty($data['id'])) {
            $data['id'] = Str::random(20);
        }
        $data['featured'] = $data['featured'] ?? false;
        $data['sortWeight'] = $data['sortWeight'] ?? 0;
        DB::table('articles')->insert($data);
        return response()->json($this->toArray((object) $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('articles')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        unset($data['id']);
        DB::table('articles')->where('id', $id)->update($data);
        $updated = DB::table('articles')->where('id', $id)->first();
        return response()->json($this->toArray($updated));
    }

    public function destroy(string $id): JsonResponse
    {
        $a = DB::table('articles')->where('id', $id)->first();
        if (!$a) {
            return response()->json(['error' => 'not found'], 404);
        }
        DB::table('articles')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function toArray($a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'excerpt' => $a->excerpt,
            'cover' => $a->cover,
            'body' => $a->body,
            'category' => $a->category,
            'publishedAt' => $a->publishedAt,
            'sortWeight' => (int) $a->sortWeight,
            'featured' => (bool) $a->featured,
        ];
    }

    private function paginate(array $items, $page, $pageSize): array
    {
        $page = max(1, (int) ($page ?? 1));
        $pageSize = max(1, min(100, (int) ($pageSize ?? 20)));
        $total = count($items);
        $offset = ($page - 1) * $pageSize;
        $sliced = array_slice($items, $offset, $pageSize);
        return ['items' => array_values($sliced), 'total' => $total, 'page' => $page, 'pageSize' => $pageSize];
    }
}
