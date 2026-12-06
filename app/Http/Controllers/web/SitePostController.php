<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\SitePost;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SitePostController extends Controller
{
    public function index(Request $request)
    {
        $posts = SitePost::query()
            ->visibleOnSite()
            ->when(in_array($request->query('type'), [SitePost::TYPE_NEWS, SitePost::TYPE_PROMOTION], true), fn ($query) => $query->where('type', $request->query('type')))
            ->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->orderByDesc('created_at')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('News/Index', [
            'posts' => $posts,
            'filters' => $request->only('type'),
        ]);
    }

    public function show(int $sitePost)
    {
        $post = SitePost::query()->visibleOnSite()->findOrFail($sitePost);

        return Inertia::render('News/Show', [
            'post' => $post,
        ]);
    }
}
