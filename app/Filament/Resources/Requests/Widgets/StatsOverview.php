<?php

namespace App\Filament\Resources\Requests\Widgets;

use App\Filament\Resources\Requests\RequestResource;
use App\Models\Request;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user_requests = Request::attachedToCurrentUser()
            ->with('last_updated_by')
            ->whereNot('state_id', 5)
            ->latest('updated_at')
            ->get();

        $items = $user_requests->map(function (Request $request): array {
            $updated_by = $request->last_updated_by?->name;

            if ($request->last_updated_by_id === auth()->id()) {
                $updated_by = 'You';
            } elseif (! filled($updated_by)) {
                $updated_by = 'Unknown User'; //failsafe for errors
            }

            return [
                'code' => $request->getRequestCode(),
                'updated' => $request->updated_at?->diffForHumans(),
                'by' => $updated_by,
                'url' => RequestResource::getUrl('edit', ['record' => $request]),
            ];
        })->all();

        return [
            Stat::make(
                label: '# of Open Requests',
                value: $user_requests->count(),
            ),
            Stat::make(
                label: 'Requests Last Updated At:',
                value: view('filament.widgets.request-updates', ['items' => $items]),
            )
                ->columnSpan(2),
        ];
    }
}
