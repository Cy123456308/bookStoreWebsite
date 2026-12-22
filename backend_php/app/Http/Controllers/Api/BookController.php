<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DB::table('books');
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }
        if ($request->input('onSale') === 'true') {
            $query->where('onSale', true);
        }
        if ($request->input('featured') === 'true') {
            $query->where('featured', true);
        }
        if ($q = trim(strtolower($request->input('q', '')))) {
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('author', 'like', "%{$q}%");
            });
        }
        $items = $query->orderBy('sortWeight', 'desc')
            ->get()
            ->map(fn($b) => $this->toArray($b))
            ->toArray();
        return response()->json($this->paginate($items, $request->input('page'), $request->input('pageSize')));
    }

    public function show(string $id): JsonResponse
    {
        $b = DB::table('books')->where('id', $id)->first();
        if (!$b) {
            return response()->json(['error' => 'not found'], 404);
        }
        return response()->json($this->toArray($b));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        if (empty($data['id'])) {
            $data['id'] = Str::random(20);
        }
        $data['relatedIds'] = isset($data['relatedIds']) ? json_encode($data['relatedIds']) : null;
        $data['sampleImages'] = isset($data['sampleImages']) ? json_encode($data['sampleImages']) : null;
        $data['onSale'] = $data['onSale'] ?? true;
        $data['featured'] = $data['featured'] ?? false;
        $data['sortWeight'] = $data['sortWeight'] ?? 0;
        DB::table('books')->insert($data);
        return response()->json($this->toArray((object) $data), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('books')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        unset($data['id']);
        if (isset($data['relatedIds'])) {
            $data['relatedIds'] = json_encode($data['relatedIds']);
        }
        if (isset($data['sampleImages'])) {
            $data['sampleImages'] = json_encode($data['sampleImages']);
        }
        DB::table('books')->where('id', $id)->update($data);
        $updated = DB::table('books')->where('id', $id)->first();
        return response()->json($this->toArray($updated));
    }

    public function destroy(string $id): JsonResponse
    {
        $b = DB::table('books')->where('id', $id)->first();
        if (!$b) {
            return response()->json(['error' => 'not found'], 404);
        }
        DB::table('books')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    private function toArray($b): array
    {
        return [
            'id' => $b->id,
            'title' => $b->title,
            'author' => $b->author,
            'cover' => $b->cover,
            'price' => (float) $b->price,
            'isbn' => $b->isbn,
            'publishDate' => $b->publishDate,
            'category' => $b->category,
            'description' => $b->description,
            'onSale' => (bool) $b->onSale,
            'amazonUrl' => $b->amazonUrl,
            'relatedIds' => $b->relatedIds ? json_decode($b->relatedIds, true) : [],
            'sampleImages' => $b->sampleImages ? json_decode($b->sampleImages, true) : [],
            'sortWeight' => (int) $b->sortWeight,
            'featured' => (bool) $b->featured,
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
