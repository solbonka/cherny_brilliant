<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SyncOneCCatalog extends Command
{
    protected $signature = 'onec:sync-catalog';

    protected $description = 'Synchronize products, retail prices, stock, and product groups from 1C OData';

    public function handle(): int
    {
        $baseUrl = rtrim((string) config('services.onec.url'), '/').'/';
        $username = (string) config('services.onec.username');
        $password = (string) config('services.onec.password');

        if ($baseUrl === '/' || $username === '' || $password === '') {
            $this->error('Set ONEC_ODATA_URL, ONEC_ODATA_USERNAME, and ONEC_ODATA_PASSWORD first.');

            return self::FAILURE;
        }

        try {
            $items = $this->fetchAll($baseUrl, 'Catalog_Номенклатура', [
                '$select' => 'Ref_Key,Description,Parent_Key,IsFolder,DeletionMark,Артикул,НаименованиеПолное',
            ]);
            $priceTypes = $this->fetchAll($baseUrl, 'Catalog_ВидыЦен', [
                '$select' => 'Ref_Key,Description',
            ]);
            $priceTypeRef = collect($priceTypes)
                ->firstWhere('Description', config('onec.price_type_name'))['Ref_Key'] ?? null;

            if (! $priceTypeRef) {
                throw new RuntimeException('Configured 1C price type was not found.');
            }

            $prices = $this->fetchAll($baseUrl, 'InformationRegister_ЦеныНоменклатуры', [
                '$select' => 'Номенклатура_Key,Характеристика_Key,ВидЦен_Key,Цена,Period,Актуальность',
                '$filter' => "ВидЦен_Key eq guid'{$priceTypeRef}'",
            ]);
            $stockRows = $this->fetchAll($baseUrl, 'InformationRegister_ОстаткиТоваров', [
                '$select' => 'Номенклатура_Key,Характеристика_Key,Количество,Резерв',
            ]);
            $characteristics = $this->fetchAll($baseUrl, 'Catalog_ХарактеристикиНоменклатуры', [
                '$select' => 'Ref_Key,Description,НаименованиеДляПечати,Owner',
            ]);

            $pricesByVariant = $this->pricesByVariant($prices, $priceTypeRef);
            $stockByVariant = $this->stockByVariant($stockRows);
            $characteristicsByRef = collect($characteristics)->keyBy(fn (array $row): string => Str::lower((string) ($row['Ref_Key'] ?? '')));
            $folders = collect($items)->filter(fn (array $item): bool => (bool) ($item['IsFolder'] ?? false));
            $goods = collect($items)->filter(fn (array $item): bool => ! (bool) ($item['IsFolder'] ?? false));

            if ($items === [] || ($goods->isNotEmpty() && $pricesByVariant === [])) {
                throw new RuntimeException('1C returned an empty catalog or no prices for the configured price type.');
            }

            $activeRefs = [];
            $syncedProducts = 0;
            $skippedWithoutPrice = 0;

            DB::transaction(function () use ($folders, $goods, $pricesByVariant, $stockByVariant, $characteristicsByRef, &$activeRefs, &$syncedProducts, &$skippedWithoutPrice): void {
                $categoryIds = Category::query()
                    ->whereNotNull('onec_ref')
                    ->get(['id', 'onec_ref'])
                    ->mapWithKeys(fn (Category $category): array => [Str::lower($category->onec_ref) => $category->id])
                    ->all();
                $pendingFolders = $folders->keyBy('Ref_Key');

                while ($pendingFolders->isNotEmpty()) {
                    $madeProgress = false;

                    foreach ($pendingFolders as $ref => $folder) {
                        $sourceRef = (string) $ref;
                        $ref = Str::lower((string) $ref);
                        $parentRef = $folder['Parent_Key'] ?? null;
                        $parentId = $this->categoryParentId($parentRef, $categoryIds);

                        if ($this->hasParentReference($parentRef) && $parentId === null) {
                            continue;
                        }

                        $category = Category::query()->whereRaw('LOWER(onec_ref) = ?', [$ref])->first();
                        if (! $category) {
                            $category = new Category(['onec_ref' => $ref]);
                        }
                        $category->fill(['name' => $folder['Description'] ?? 'Без названия', 'parent_id' => $parentId])->save();
                        $categoryIds[$ref] = $category->id;
                        $pendingFolders->forget($sourceRef);
                        $madeProgress = true;
                    }

                    if (! $madeProgress) {
                        throw new RuntimeException('1C group hierarchy contains a parent reference that could not be resolved.');
                    }
                }

                foreach ($goods as $item) {
                    $ref = isset($item['Ref_Key']) ? Str::lower((string) $item['Ref_Key']) : null;

                    if (! $ref) {
                        continue;
                    }

                    if ((bool) ($item['DeletionMark'] ?? false)) {
                        $activeRefs[] = $ref;
                        Product::query()->whereRaw('LOWER(onec_ref) = ?', [$ref])->update(['stock' => 0]);

                        continue;
                    }

                    $variants = collect($pricesByVariant)
                        ->filter(fn (array $entry): bool => $entry['item_ref'] === Str::lower($ref))
                        ->values();

                    if ($variants->isEmpty()) {
                        $skippedWithoutPrice++;

                        continue;
                    }

                    $parentRef = $item['Parent_Key'] ?? null;
                    $variantData = $variants->map(function (array $entry) use ($stockByVariant, $characteristicsByRef): array {
                        $characteristic = $characteristicsByRef->get($entry['characteristic_ref']);
                        $description = trim((string) ($characteristic['Description'] ?? ''));
                        $printName = trim((string) ($characteristic['НаименованиеДляПечати'] ?? ''));
                        $parts = array_map('trim', explode(',', $description));

                        return [
                            'onec_characteristic_ref' => $entry['characteristic_ref'],
                            'name' => $printName !== '' ? $printName : ($description !== '' ? $description : null),
                            'size' => $printName !== '' ? $printName : ($parts[0] ?? null),
                            'color' => count($parts) > 1 ? $parts[1] : null,
                            'price' => round($entry['price'], 0),
                            'stock' => $stockByVariant[$entry['item_ref'].'|'.($entry['characteristic_ref'] ?? 'default')] ?? 0,
                        ];
                    });
                    $product = Product::query()->whereRaw('LOWER(onec_ref) = ?', [$ref])->first();
                    if (! $product) {
                        $product = new Product(['onec_ref' => $ref]);
                    }
                    $product->fill([
                            'category_id' => $this->categoryParentId($parentRef, $categoryIds),
                            'title' => $item['Description'] ?? 'Без названия',
                            'description' => $item['НаименованиеПолное'] ?? null,
                            'price' => $variantData->min('price'),
                            'stock' => $variantData->sum('stock'),
                        ])->save();

                    $seenVariantRefs = [];
                    foreach ($variantData as $variant) {
                        $seenVariantRefs[] = $variant['onec_characteristic_ref'];
                        $product->variants()->updateOrCreate(
                            ['onec_characteristic_ref' => $variant['onec_characteristic_ref']],
                            $variant,
                        );
                    }
                    if ($seenVariantRefs !== []) {
                        $product->variants()->whereNotIn('onec_characteristic_ref', $seenVariantRefs)->update(['stock' => 0]);
                    }

                    $activeRefs[] = $ref;
                    $syncedProducts++;
                }

                Product::query()
                    ->whereNotNull('onec_ref')
                    ->whereNotIn(DB::raw('LOWER(onec_ref)'), $activeRefs)
                    ->update(['stock' => 0]);
            });

            $this->info("Synchronized {$syncedProducts} products and {$folders->count()} groups.");

            if ($skippedWithoutPrice > 0) {
                $this->warn("Skipped {$skippedWithoutPrice} products without a current price in the selected price type.");
            }

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            report($exception);
            $this->error('1C catalog synchronization failed. Check the application log for details.');

            return self::FAILURE;
        }
    }

    /**
     * @param array<string, mixed> $query
     * @return list<array<string, mixed>>
     */
    private function fetchAll(string $baseUrl, string $entitySet, array $query = []): array
    {
        $username = (string) config('services.onec.username');
        $password = (string) config('services.onec.password');
        $url = $baseUrl.rawurlencode($entitySet);
        $pageSize = (int) config('onec.page_size', 500);
        $query['$top'] = $pageSize;
        $query['$orderby'] ??= match ($entitySet) {
            'InformationRegister_ЦеныНоменклатуры' => 'Period,ВидЦен_Key,Номенклатура_Key,Характеристика_Key',
            'InformationRegister_ОстаткиТоваров' => 'Организация_Key,СтруктурнаяЕдиница_Type,СтруктурнаяЕдиница,Номенклатура_Key,Характеристика_Key,Партия_Key',
            default => 'Ref_Key',
        };
        $skip = (int) ($query['$skip'] ?? 0);
        $rows = [];
        $nextUrl = null;
        $offsetFallback = true;

        do {
            $response = Http::withBasicAuth($username, $password)
                ->acceptJson()
                ->timeout(60)
                ->get($url, $query)
                ->throw();
            $payload = $response->json();
            $pageRows = data_get($payload, 'value', data_get($payload, 'd.results', []));

            if (! is_array($pageRows)) {
                throw new RuntimeException("Unexpected OData response for {$entitySet}.");
            }

            array_push($rows, ...$pageRows);
            $nextUrl = data_get($payload, '@odata.nextLink')
                ?? data_get($payload, 'odata.nextLink')
                ?? data_get($payload, 'd.__next');

            if ($nextUrl) {
                if (! str_starts_with($nextUrl, 'http')) {
                    $nextUrl = $baseUrl.ltrim($nextUrl, '/');
                }

                $nextHost = parse_url($nextUrl, PHP_URL_HOST);
                $baseHost = parse_url($baseUrl, PHP_URL_HOST);

                if ($nextHost && $nextHost !== $baseHost) {
                    throw new RuntimeException('OData pagination returned a link to another host.');
                }

                $url = $nextUrl;
                $query = [];
                $offsetFallback = false;
            } else {
                $nextUrl = null;
                if ($offsetFallback && count($pageRows) >= $pageSize) {
                    $skip += $pageSize;
                    $query['$skip'] = $skip;
                }
            }
        } while ($nextUrl || ($offsetFallback && count($pageRows) >= $pageSize));

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $prices
     * @return array<string, float>
     */
    private function pricesByVariant(array $prices, string $priceTypeRef): array
    {
        $latest = [];
        $emptyCharacteristic = '00000000-0000-0000-0000-000000000000';

        foreach ($prices as $price) {
            $itemRef = isset($price['Номенклатура_Key']) ? Str::lower((string) $price['Номенклатура_Key']) : null;
            $characteristicRef = $price['Характеристика_Key'] ?? $emptyCharacteristic;

            if (Str::lower((string) ($price['ВидЦен_Key'] ?? '')) !== Str::lower($priceTypeRef)
                || ($price['Актуальность'] ?? true) === false
                || ! $itemRef) {
                continue;
            }

            $characteristicRef = in_array(Str::lower((string) $characteristicRef), ['', $emptyCharacteristic], true) ? null : Str::lower((string) $characteristicRef);
            $key = $itemRef.'|'.($characteristicRef ?? 'default');
            $period = (string) ($price['Period'] ?? '');

            if (! isset($latest[$key]) || $period >= $latest[$key]['period']) {
                $latest[$key] = [
                    'item_ref' => $itemRef,
                    'characteristic_ref' => $characteristicRef,
                    'period' => $period,
                    'price' => (float) ($price['Цена'] ?? 0),
                ];
            }
        }

        return array_values($latest);
    }

    /**
     * @param list<array<string, mixed>> $stockRows
     * @return array<string, float>
     */
    private function stockByVariant(array $stockRows): array
    {
        $stock = [];
        $emptyCharacteristic = '00000000-0000-0000-0000-000000000000';

        foreach ($stockRows as $row) {
            $itemRef = isset($row['Номенклатура_Key']) ? Str::lower((string) $row['Номенклатура_Key']) : null;

            if (! $itemRef) {
                continue;
            }

            $characteristicRef = $row['Характеристика_Key'] ?? $emptyCharacteristic;
            $characteristicRef = in_array(Str::lower((string) $characteristicRef), ['', $emptyCharacteristic], true) ? 'default' : Str::lower((string) $characteristicRef);
            $key = $itemRef.'|'.$characteristicRef;
            $quantity = (float) ($row['Количество'] ?? 0);
            $reserved = (float) ($row['Резерв'] ?? 0);
            $stock[$key] = ($stock[$key] ?? 0) + max(0, $quantity - $reserved);
        }

        return $stock;
    }

    /** @param array<string, int> $categoryIds */
    private function categoryParentId(?string $parentRef, array $categoryIds): ?int
    {
        if (! $this->hasParentReference($parentRef)) {
            return null;
        }

        return $categoryIds[Str::lower($parentRef)] ?? null;
    }

    private function hasParentReference(?string $parentRef): bool
    {
        return $parentRef !== null
            && $parentRef !== ''
            && ! Str::is('00000000-0000-0000-0000-000000000000', $parentRef);
    }
}
