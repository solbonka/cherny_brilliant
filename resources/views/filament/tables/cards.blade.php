<style>
    .fi-ta-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr));
        gap: 1rem;
        padding: 1rem;
    }

    .fi-ta-card-fields {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 1rem;
        row-gap: .5rem;
    }

    .fi-ta-card-field-primary {
        grid-column: 1 / -1;
    }

    .fi-ta-card-image {
        height: 12rem;
        margin-bottom: .75rem;
        overflow: hidden;
        border-radius: .625rem;
        background: #f5f3ef;
    }

    .fi-ta-card-image-empty {
        height: 3.5rem;
    }

    .fi-ta-card-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
</style>

<div class="fi-ta-card-grid">
    @foreach ($records as $record)
        @php
            $recordKey = $table->getRecordKey($record);
            $productImage = $record instanceof \App\Models\Product
                ? ($record->images->firstWhere('is_main', true) ?? $record->images->first())
                : null;
        @endphp

        <article class="min-w-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            @if ($record instanceof \App\Models\Product)
                <div @class(['fi-ta-card-image', 'fi-ta-card-image-empty' => ! $productImage])>
                    @if ($productImage)
                        <img src="{{ $productImage->url }}" alt="{{ $record->title }}" loading="lazy">
                    @else
                        <div class="flex h-full items-center justify-center text-sm text-gray-400">Нет фото</div>
                    @endif
                </div>
            @elseif ($record instanceof \App\Models\SitePost)
                <div @class(['fi-ta-card-image', 'fi-ta-card-image-empty' => ! $record->image])>
                    @if ($record->image)
                        <img src="{{ $record->image_url }}" alt="{{ $record->title }}" loading="lazy">
                    @else
                        <div class="flex h-full items-center justify-center text-sm text-gray-400">Без изображения</div>
                    @endif
                </div>
            @endif

            <div class="fi-ta-card-fields">
                @foreach ($columns as $column)
                    @php
                        $column->record($record);
                    @endphp
                    @continue(! $column->isVisible() || $column->isToggledHidden())

                    @php
                        $responsiveClass = match ($column->getHiddenFrom()) {
                            'sm' => 'sm:hidden',
                            'md' => 'md:hidden',
                            'lg' => 'lg:hidden',
                            'xl' => 'xl:hidden',
                            '2xl' => '2xl:hidden',
                            default => match ($column->getVisibleFrom()) {
                                'sm' => 'hidden sm:block',
                                'md' => 'hidden md:block',
                                'lg' => 'hidden lg:block',
                                'xl' => 'hidden xl:block',
                                '2xl' => 'hidden 2xl:block',
                                default => '',
                            },
                        };
                    @endphp

                    <div @class(['fi-ta-card-field grid min-w-0 gap-1', $responsiveClass, 'fi-ta-card-field-primary' => $loop->first])>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ $column->getLabel() }}
                        </span>

                        <x-filament-tables::columns.column
                            :column="$column"
                            :record="$record"
                            :record-key="$recordKey"
                        />
                    </div>
                @endforeach
            </div>

            @if (count($table->getActions()))
                <div class="mt-2 border-t border-gray-100 pt-2 dark:border-white/10">
                    <x-filament-tables::actions
                        :actions="$table->getActions()"
                        :record="$record"
                        alignment="end"
                        wrap="-sm"
                    />
                </div>
            @endif
        </article>
    @endforeach
</div>
