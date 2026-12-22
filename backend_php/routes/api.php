<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\DownloadController;
use App\Http\Controllers\Api\NavController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\RightsBookController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\UploadController;
use Illuminate\Support\Facades\Route;

// --------------------------------------------------------------------------
// Public routes (no auth)
// --------------------------------------------------------------------------
Route::get('/site', [PublicController::class, 'getSite']);
Route::get('/banners', [PublicController::class, 'getBanners']);
Route::get('/categories', [PublicController::class, 'getCategories']);
Route::get('/categories/usage', [PublicController::class, 'getCategoriesUsage']);
Route::get('/books', [PublicController::class, 'getBooks']);
Route::get('/books/{id}', [PublicController::class, 'getBook']);
Route::get('/rights-books', [RightsBookController::class, 'index']);
Route::get('/articles', [PublicController::class, 'getArticles']);
Route::get('/articles/{id}', [PublicController::class, 'getArticle']);
Route::get('/downloads', [PublicController::class, 'getDownloads']);
Route::get('/nav', [PublicController::class, 'getNav']);
Route::post('/contact', [ContactMessageController::class, 'store'])->middleware('throttle:5,1');

// --------------------------------------------------------------------------
// Admin auth (no token check)
// --------------------------------------------------------------------------
Route::post('/admin/login', [AuthController::class, 'login']);
Route::post('/admin/logout', [AuthController::class, 'logout']);

// --------------------------------------------------------------------------
// Write routes — auth required, NO /admin prefix (matches frontend)
// --------------------------------------------------------------------------
Route::middleware('admin.token')->group(function () {
    Route::get('/admin/contact-messages', [ContactMessageController::class, 'index']);
    Route::patch('/admin/contact-messages/{id}/read', [ContactMessageController::class, 'markRead']);
    // Upload
    Route::post('/admin/upload', [UploadController::class, 'upload']);

    // Categories
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Books
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{id}', [BookController::class, 'update']);
    Route::delete('/books/{id}', [BookController::class, 'destroy']);

    Route::get('/admin/rights-books', [RightsBookController::class, 'adminIndex']);
    Route::post('/rights-books', [RightsBookController::class, 'store']);
    Route::put('/rights-books/{id}', [RightsBookController::class, 'update']);
    Route::delete('/rights-books/{id}', [RightsBookController::class, 'destroy']);

    // Articles
    Route::post('/articles', [ArticleController::class, 'store']);
    Route::put('/articles/{id}', [ArticleController::class, 'update']);
    Route::delete('/articles/{id}', [ArticleController::class, 'destroy']);

    // Banners
    Route::post('/banners', [BannerController::class, 'store']);
    Route::put('/banners/{id}', [BannerController::class, 'update']);
    Route::delete('/banners/{id}', [BannerController::class, 'destroy']);

    // Downloads
    Route::post('/downloads', [DownloadController::class, 'store']);
    Route::put('/downloads/{id}', [DownloadController::class, 'update']);
    Route::delete('/downloads/{id}', [DownloadController::class, 'destroy']);

    // Site settings
    Route::put('/site', [SiteController::class, 'update']);

    // Admin-specific nav routes (under /admin prefix)
    Route::get('/admin/nav', [NavController::class, 'adminIndex']);
    Route::post('/admin/nav', [NavController::class, 'store']);
    Route::put('/admin/nav/{id}', [NavController::class, 'update']);
    Route::delete('/admin/nav/{id}', [NavController::class, 'destroy']);
    Route::put('/admin/nav/reorder', [NavController::class, 'reorder']);
});
