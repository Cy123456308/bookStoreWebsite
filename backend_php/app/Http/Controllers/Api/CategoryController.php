<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $items = DB::table('categories')->get();
        return response()->json($items->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->toArray());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        $id = !empty($data['id']) ? $data['id'] : 'c_' . Str::random(16);
        $name = $data['name'] ?? '';
        if (!$name) {
            return response()->json(['error' => 'name is required'], 422);
        }
        $exists = DB::table('categories')->where('id', $id)->exists();
        if ($exists) {
            return response()->json(['error' => 'category already exists'], 409);
        }
        DB::table('categories')->insert(['id' => $id, 'name' => $name]);
        return response()->json(['id' => $id, 'name' => $name], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $existing = DB::table('categories')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $data = $request->json()->all();
        $name = $data['name'] ?? $existing->name;
        DB::table('categories')->where('id', $id)->update(['name' => $name]);
        return response()->json(['id' => $id, 'name' => $name]);
    }

    public function destroy(string $id): JsonResponse
    {
        $existing = DB::table('categories')->where('id', $id)->first();
        if (!$existing) {
            return response()->json(['error' => 'not found'], 404);
        }
        $bookCount = DB::table('books')->where('category', $id)->count();
        if ($bookCount > 0) {
            return response()->json(['error' => 'Cannot delete category with books'], 409);
        }
        DB::table('categories')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
