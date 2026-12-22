<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactMessageController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:254'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:60'],
            'organization' => ['nullable', 'string', 'max:255'],
            'postalCode' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'subject' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:10000'],
        ]);

        DB::table('contact_messages')->insert([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'organization' => $data['organization'] ?? null,
            'postalCode' => $data['postalCode'] ?? null,
            'address' => $data['address'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'createdAt' => now()->toIso8601String(),
            'readAt' => null,
        ]);

        return response()->json(['ok' => true], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $pageSize = 20;
        $query = DB::table('contact_messages');
        $total = (clone $query)->count();
        $unread = (clone $query)->whereNull('readAt')->count();
        $items = $query->orderByDesc('createdAt')->orderByDesc('id')
            ->offset(($page - 1) * $pageSize)->limit($pageSize)->get();

        return response()->json(compact('items', 'total', 'unread', 'page', 'pageSize'));
    }

    public function markRead(int $id): JsonResponse
    {
        $query = DB::table('contact_messages')->where('id', $id);
        if (!$query->exists()) {
            return response()->json(['error' => 'not found'], 404);
        }

        $query->whereNull('readAt')->update(['readAt' => now()->toIso8601String()]);
        return response()->json(DB::table('contact_messages')->where('id', $id)->first());
    }
}
