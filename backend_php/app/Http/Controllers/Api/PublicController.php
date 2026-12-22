<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicController extends Controller
{
    public function getSite(): JsonResponse
    {
        $s = DB::table('site_settings')->first();
        return response()->json($s ? $this->siteToArray($s) : []);
    }

    public function getBanners(): JsonResponse
    {
        $items = DB::table('banners')->orderBy('sortWeight', 'asc')->get();
        return response()->json($items->map(fn($b) => $this->bannerToArray($b))->toArray());
    }

    public function getCategories(): JsonResponse
    {
        $items = DB::table('categories')->get();
        return response()->json($items->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->toArray());
    }

    public function getCategoriesUsage(): JsonResponse
    {
        $categories = DB::table('categories')->orderBy('name', 'asc')->get();
        $result = [];
        foreach ($categories as $c) {
            $count = DB::table('books')->where('category', $c->id)->count();
            $result[] = ['id' => $c->id, 'name' => $c->name, 'bookCount' => $count];
        }
        return response()->json($result);
    }

    public function getBooks(Request $request): JsonResponse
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
            ->map(fn($b) => $this->bookToArray($b))
            ->toArray();
        return response()->json($this->paginate($items, $request->input('page'), $request->input('pageSize')));
    }

    public function getBook(string $id): JsonResponse
    {
        $b = DB::table('books')->where('id', $id)->first();
        if (!$b) {
            return response()->json(['error' => 'not found'], 404);
        }
        return response()->json($this->bookToArray($b));
    }

    public function getArticles(Request $request): JsonResponse
    {
        $query = DB::table('articles');
        if ($request->input('featured') === 'true') {
            $query->where('featured', true);
        }
        $items = $query->orderBy('sortWeight', 'desc')
            ->orderBy('publishedAt', 'desc')
            ->get()
            ->map(fn($a) => $this->articleToArray($a))
            ->toArray();
        return response()->json($this->paginate($items, $request->input('page'), $request->input('pageSize')));
    }

    public function getArticle(string $id): JsonResponse
    {
        $a = DB::table('articles')->where('id', $id)->first();
        if (!$a) {
            return response()->json(['error' => 'not found'], 404);
        }
        return response()->json($this->articleToArray($a));
    }

    public function getDownloads(): JsonResponse
    {
        $items = DB::table('downloads')->get();
        return response()->json($items->map(fn($d) => $this->downloadToArray($d))->toArray());
    }

    public function getNav(): JsonResponse
    {
        $items = DB::table('nav_items')
            ->where('visible', true)
            ->orderBy('order', 'asc')
            ->get();
        return response()->json($items->map(fn($n) => $this->navToArray($n))->toArray());
    }

    private function bookToArray($b): array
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

    private function articleToArray($a): array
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

    private function bannerToArray($b): array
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

    private function downloadToArray($d): array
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

    private function navToArray($n): array
    {
        return [
            'id' => $n->id,
            'label' => $n->label,
            'to' => $n->to,
            'order' => (int) $n->order,
            'visible' => (bool) $n->visible,
        ];
    }

    private function siteToArray($s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'intro' => $s->intro,
            'twitterUrl' => $s->twitterUrl,
            'twitterText' => $s->twitterText,
            'email' => $s->email,
            'address' => $s->address,
            'phone' => $s->phone,
            'company' => $s->company ? json_decode($s->company, true) : null,
            'services' => $s->services ? json_decode($s->services, true) : null,
            'clients' => $s->clients ? json_decode($s->clients, true) : null,
            'homeSections' => $s->homeSections ? json_decode($s->homeSections, true) : null,
            'logoUrl' => $s->logoUrl,
            'businessLead' => $s->businessLead,
            'businessIntro' => $s->businessIntro,
            'businessNote' => $s->businessNote,
            'rightsIntro' => $s->rightsIntro,
            'rightsProcess' => $s->rightsProcess,
            'rightsClosing' => $s->rightsClosing,
            'contactPanelMode' => $s->contactPanelMode,
            'contactPanelText' => $s->contactPanelText,
            'contactPanelImage' => $s->contactPanelImage,
            'contactPanelImage2' => $s->contactPanelImage2,
        ];
    }

    private function paginate(array $items, $page, $pageSize): array
    {
        $page = max(1, (int) ($page ?? 1));
        $pageSize = max(1, min(100, (int) ($pageSize ?? 20)));
        $total = count($items);
        $offset = ($page - 1) * $pageSize;
        $sliced = array_slice($items, $offset, $pageSize);
        return [
            'items' => array_values($sliced),
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
        ];
    }
}
