<?php

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');
        $customer = $request->user('web');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
            ],
            'customerFavoriteIds' => $customer
                ? $customer->favoriteProducts()->pluck('products.id')->map(fn ($id): int => (int) $id)
                : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'categories' => Cache::remember(
                'inertia.shared.categories',
                now()->addMinutes(5),
                fn () => Category::with('childrenRecursive')->whereNull('parent_id')->orderBy('id')->get(),
            ),
            'saleCategoryIds' => Cache::remember(
                'inertia.shared.sale_category_ids',
                now()->addMinutes(5),
                function (): array {
                    $saleCategoryIds = Product::query()
                        ->where('is_published', true)
                        ->whereNotNull('old_price')
                        ->whereColumn('old_price', '>', 'price')
                        ->whereNotNull('category_id')
                        ->distinct()
                        ->pluck('category_id')
                        ->map(fn ($id): int => (int) $id)
                        ->all();

                    if ($saleCategoryIds === []) {
                        return [];
                    }

                    $roots = Category::with('childrenRecursive')->whereNull('parent_id')->get();
                    $result = [];

                    foreach ($roots as $root) {
                        $subtreeIds = collect([(int) $root->id]);
                        $queue = collect([$root]);

                        while ($queue->isNotEmpty()) {
                            $current = $queue->pop();
                            if ($current->childrenRecursive?->isNotEmpty()) {
                                $subtreeIds = $subtreeIds->merge($current->childrenRecursive->pluck('id'));
                                $queue = $queue->merge($current->childrenRecursive);
                            }
                        }

                        if ($subtreeIds->intersect($saleCategoryIds)->isNotEmpty()) {
                            $result[] = (int) $root->id;
                        }
                    }

                    return $result;
                },
            ),
        ];
    }
}
