<?php

namespace App\Filament\Resources\Requests\Widgets;

use App\Filament\Resources\Requests\RequestResource;
use App\Models\Request;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;


/**
 * An Agent-only widget to see all the unassigned requests
 */
class UnassignedQueue extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->isAgent() ?? false;
    }

    protected function getStats(): array
    {
        $unassigned_requests = Request::accessibleToCurrentUser()
            ->with('last_updated_by')
            ->whereNull('assigned_agent_id')
            ->whereNot('state_id', 5)
            ->oldest('created_at')
            ->get();

        $items = $unassigned_requests->map(function (Request $request): array {
            $updated_by = $request->last_updated_by?->name;

            if ($request->last_updated_by_id === auth()->id()) {
                $updated_by = 'You';
            } elseif (!filled($updated_by)) {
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
                label: '# of Unassigned Requests',
                value: $unassigned_requests->count(),
            ),
            Stat::make(
                label: 'Unassigned Requests:',
                value: view('filament.widgets.request-updates', [
                    'items' => $items,
                    'emptyMessage' => 'There are no unassigned requests.',
                ]),
            )
                ->columnSpan(2),
        ];
    }
}
