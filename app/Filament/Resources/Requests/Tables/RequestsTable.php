<?php

namespace App\Filament\Resources\Requests\Tables;

use App\Models\Priority;
use App\Models\Request;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class RequestsTable
{
    /**
     * @param Table $table
     * @return Table
     *
     * requesters cannot see requester_id since
     * each requester can only see their own requests
     *
     * requesters also cannot see assigned_agent_id
     * so that they do not attempt to reach out to agents directly
     */
    public static function configure(Table $table): Table
    {
        $isLastUpdatedByCurrentUser = fn (Request $record): bool =>
            $record->last_updated_by_id === auth()->id();

        return $table
            ->striped()
            ->searchPlaceholder('Search by Request Title')
            ->columns([
                TextColumn::make('request_id')
                    ->label('Request Number')
                    ->wrapHeader()
                    ->state(fn (Request $record): string => $record->getRequestCode())
                    ->searchable()
                    ->sortable()
                    ->color('primary')
                    ->weight('bold')
                    ->size('large')
                    ->width('10%'),
                TextColumn::make('title')
                    ->label('Title')
                    ->lineClamp(2)
                    ->wrap()
                    ->description(fn (Request $record): ?string => $record->category?->category_name)
                    ->searchable()
                    ->sortable()
                    ->width('15%'),
                TextColumn::make('description')
                    ->label('Description')
                    ->lineClamp(2)
                    ->html()
                    ->wrap()
                    ->searchable()
                    ->sortable()
                    ->width('25%'),
                TextColumn::make('state.state_name')
                    ->label('State')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'New' => 'info',
                        'In Progress' => 'warning',
                        'On Hold' => 'danger',
                        'Resolved' => 'success',
                        default => 'gray', // Closed
                    })
                    ->size('large'),
                TextColumn::make('priority.priority_name')
                    ->label('Priority')
                    ->color(fn (string $state): string => match ($state) {
                        'Low' => 'info',
                        'Medium' => 'warning',
                        'High' => 'danger',
                        default => 'gray',
                    })
                    ->size('large'),
                TextColumn::make('requester.name')
                    ->wrap()
                    ->visible(fn()=>auth()->user()->isAgent()),
                TextColumn::make('assigned_agent.name')
                    ->wrap()
                    ->visible(fn()=>auth()->user()->isAgent()),
                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->since()
                    ->dateTimeTooltip()
                    ->description(function (Request $record) use ($isLastUpdatedByCurrentUser): HtmlString {
                        $updatedBy = match (true) {
                            $isLastUpdatedByCurrentUser($record) => 'You',
                            filled($record->last_updated_by?->name) => $record->last_updated_by->name,
                            default => 'Unknown User', //failsafe for errors
                        };

                        // class is defined in resources/views/filament/styles.blade.php
                        $class = $updatedBy === 'You' ? '' : ' class="request-updated-by-other"';

                        return new HtmlString("by <span{$class}>" . e($updatedBy) . '</span>');
                    })
                    ->sortable()
                    ->wrapHeader()
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('state_id')
                    ->label('State')
                    ->relationship(
                        name: 'state',
                        titleAttribute: 'state_name',
                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('state_id'),
                    )
                    ->multiple()
                    ->preload()
                    ->default([1, 2, 3, 4]), // everything except Closed
                Filter::make('priority')
                    ->form([
                        CheckboxList::make('priority_ids')
                            ->label('Priority')
                            ->default([])
                            ->options(fn () => Priority::orderBy('priority_id')->pluck('priority_name', 'priority_id'))
                            ->columns(3),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        //filters by priority_id, shows all if none selected

                        $selectedPriorities = $data['priority_ids'] ?? [];
                        if (! is_array($selectedPriorities)) {
                            $selectedPriorities = [];
                        }
                        if (empty($selectedPriorities)) {
                            return $query;
                        }
                        return $query->whereIn('priority_id', $selectedPriorities);
                    })
                    ->indicateUsing(function (array $data): ?string {
                        $selectedPriorities = $data['priority_ids'] ?? [];

                        if (! is_array($selectedPriorities)) {
                            $selectedPriorities = [];
                        }
                        if (empty($selectedPriorities)) {
                            return null;
                        }
                        return 'Priority: ' . Priority::whereIn('priority_id', $selectedPriorities)
                            ->orderBy('priority_id')
                            ->pluck('priority_name')
                            ->join(', ');
                    }),

                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'category_name',
                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('category_id'),
                    )
                    ->multiple()
                    ->preload(),

                Filter::make('assignment')
                    ->form([
                        CheckboxList::make('quick_agent_filters')
                            ->label('Assigned To')
                            ->default([])
                            ->options([
                                'me' => 'Assigned to You',
                                'unassigned' => 'Unassigned',
                            ]),
                        Select::make('agent_ids')
                            ->label('Other Agents')
                            ->options(fn (): array => User::agents()
                                ->whereKeyNot(auth()->id())
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->multiple()
                            ->searchable(),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        $quickPicks = $data['quick_agent_filters'] ?? [];
                        $agentIds = $data['agent_ids'] ?? [];

                        if (! is_array($quickPicks)) {
                            $quickPicks = [];
                        }

                        if (! is_array($agentIds)) {
                            $agentIds = [];
                        }

                        if (empty($quickPicks) && empty($agentIds)) {
                            return $query;
                        }

                        if (in_array('me', $quickPicks)) {
                            $agentIds[] = auth()->id();
                        }

                        return $query->where(function (Builder $query) use ($agentIds, $quickPicks) {
                            if (! empty($agentIds)) {
                                $query->whereIn('assigned_agent_id', $agentIds);
                            }

                            if (in_array('unassigned', $quickPicks)) {
                                $query->orWhereNull('assigned_agent_id');
                            }
                        });
                    })
                    ->indicateUsing(function (array $data): ?string {
                        $quickPicks = $data['quick_agent_filters'] ?? [];
                        $agentIds = $data['agent_ids'] ?? [];

                        if (! is_array($quickPicks)) {
                            $quickPicks = [];
                        }

                        if (! is_array($agentIds)) {
                            $agentIds = [];
                        }
                        $labels = [];

                        if (in_array('me', $quickPicks)) {
                            $labels[] = 'You';
                        }

                        if (in_array('unassigned', $quickPicks)) {
                            $labels[] = 'Unassigned';
                        }

                        if (! empty($agentIds)) {
                            $agentNames = User::whereIn('id', $agentIds)->orderBy('name')->pluck('name')->all();
                            $labels = [...$labels, ...$agentNames];
                        }

                        if (empty($labels)) {
                            return null;
                        }

                        return 'Assigned: ' . implode(', ', $labels);
                    })
                    ->visible(fn () => auth()->user()->isAgent()),
                SelectFilter::make('requester_id')
                    ->label('Requester')
                    ->relationship(
                        name: 'requester',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('name'),
                    )
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(fn () => auth()->user()->isAgent()),
            ], layout: FiltersLayout::Dropdown)
            ->deferFilters(false)
            ->persistFiltersInSession()
            ->filtersFormColumns(1)
            ->filtersFormWidth(Width::SixExtraLarge)
            ->filtersFormSchema(fn (array $filters): array => [
                Grid::make(3)
                    ->columnSpanFull()
                    ->schema([
                        $filters['state_id']
                            ->columnSpan(1),
                        $filters['priority']
                            ->columnSpan(1),
                        $filters['category_id']
                            ->columnSpan(1),

                        //agent-only filters
                        ...(auth()->user()->isAgent() ? [
                            $filters['assignment']
                                ->columnSpan(2),
                            $filters['requester_id']
                                ->columnSpan(1),
                        ] : []),
                    ]),
            ])
            ->recordActions([
                //relevant requesters can view, agents get sent to edit
                ActionGroup::make([
                   ViewAction::make('view')
                       ->hidden(fn (Request $record): bool => auth()->user()->can('update', $record)),
                   EditAction::make('edit'),

                ]),
            ], RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
            ]);
    }
}
