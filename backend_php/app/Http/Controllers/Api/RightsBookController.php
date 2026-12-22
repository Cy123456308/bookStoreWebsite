<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RightsBookController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return $this->list($request, false);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        return $this->list($request, true);
    }

    private function list(Request $request, bool $includeHidden): JsonResponse
    {
        $query = DB::table('rights_books');
        if (!$includeHidden) $query->where('visible', true);
        $page = max(1, (int) $request->input('page', 1));
        $pageSize = max(1, min(100, (int) $request->input('pageSize', 24)));
        $total = (clone $query)->count();
        $items = $query->orderBy('sortOrder')->orderBy('id')
            ->offset(($page - 1) * $pageSize)->limit($pageSize)->get();

        return response()->json(compact('items', 'total', 'page', 'pageSize'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = array_merge([
            'title' => '',
            'author' => '',
            'publisher' => '',
        ], $this->validated($request));
        $data['id'] = Str::random(20);
        DB::table('rights_books')->insert($data);
        return response()->json($data, 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (!DB::table('rights_books')->where('id', $id)->exists()) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $this->validated($request);
        DB::table('rights_books')->where('id', $id)->update($data);
        return response()->json(DB::table('rights_books')->where('id', $id)->first());
    }

    public function destroy(string $id): JsonResponse
    {
        if (!DB::table('rights_books')->where('id', $id)->delete()) {
            return response()->json(['error' => 'not found'], 404);
        }
        return response()->json(['ok' => true]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'cover' => ['required', 'string', 'max:2048'],
            'publisherUrl' => ['required', 'url', 'regex:/^https:\/\//i', 'max:2048'],
            'sortOrder' => ['required', 'integer', 'min:0'],
            'visible' => ['required', 'boolean'],
        ]);
    }
}
