@if (count($items))
    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.25rem;">
        @foreach ($items as $item)
            <x-filament::button
                tag="a"
                :href="$item['url']"
                color="gray"
                outlined
                size="sm"
                icon="heroicon-s-arrow-right-circle"
                icon-position="after"
                style="width: 100%; justify-content: space-between;"
            >
                <span style="display: inline-flex; align-items: center; gap: 0.5rem; text-align: left;">
                    <x-filament::badge color="primary">{{ $item['code'] }}</x-filament::badge>
                    <span @class(['request-updated-by-other' => $item['by'] !== 'You'])>
                        Updated {{ $item['updated'] }} by {{ $item['by'] }}
                    </span>
                </span>
            </x-filament::button>
        @endforeach
    </div>
@else
    <span>{{ $emptyMessage ?? 'You currently have no open requests.' }}</span>
@endif
