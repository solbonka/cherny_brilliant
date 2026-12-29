<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\SitePost;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = rtrim(config('app.url'), '/');

        $staticPages = [
            ['loc' => $baseUrl.'/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $baseUrl.'/catalog', 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $baseUrl.'/news', 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => $baseUrl.'/info/delivery', 'priority' => '0.3', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl.'/info/sizes', 'priority' => '0.3', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl.'/info/installment', 'priority' => '0.3', 'changefreq' => 'monthly'],
            ['loc' => $baseUrl.'/info/privacy', 'priority' => '0.2', 'changefreq' => 'yearly'],
        ];

        $categories = Category::query()
            ->whereHas('products', fn ($query) => $query->where('is_published', true))
            ->get(['id']);

        $products = Product::query()
            ->where('is_published', true)
            ->get(['id', 'updated_at']);

        $posts = SitePost::query()
            ->visibleOnSite()
            ->get(['id', 'updated_at']);

        return response()
            ->view('sitemap', compact('staticPages', 'categories', 'products', 'posts', 'baseUrl'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
