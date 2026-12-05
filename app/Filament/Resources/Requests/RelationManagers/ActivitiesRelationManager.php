<?php

namespace App\Filament\Resources\Requests\RelationManagers;

use App\Models\Category;
use App\Models\Priority;
use App\Models\RequestActivity;
use App\Models\State;
use App\Models\User;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The "Progress" tab on a request's page: the request's activity history, newest first.
 * Read-only: there are no create/edit/delete actions, so history can't be changed from here.
 */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Progress';

    private const FIELD_LABELS = [
        'title' => 'Title',
        'category_id' => 'Category',
        'priority_id' => 'Priority',
        'state_id' => 'State',
        'assigned_agent_id' => 'Assigned Agent',
    ];

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => $this->getOwnerRecord()->title)
            ->modifyQueryUsing(function (Builder $query): Builder {
                // "internal comments" are for agents only
                if (! auth()->user()->isAgent()) {
                    $query->where('is_internal_comment', false);
                }

                return $query;
            })
            ->columns([
                Stack::make([
                    // "[name] @ [datetime]: [activity]"
                    TextColumn::make('summary')
                        ->state(function (RequestActivity $record): string {
                            $name = $record->user?->name ?? 'System';
                            $when = $record->created_at->format('M j, Y g:i A');

                            $action = match ($record->type) {
                                'created' => 'created this request regarding:',
                                'comment' => 'commented:',
                                default => 'changed ' .
                                    (self::FIELD_LABELS[$record->field] ?? $record->field) .
                                    ' from ' .
                                    $this->displayValue($record->field, $record->old_value) .
                                    ' -> ' .
                                    $this->displayValue($record->field, $record->new_value),
                            };

                            return "{$name} @ {$when}: {$action}";
                        })
                        ->weight('bold'),

                    ViewColumn::make('body')
                        ->view('filament.tables.columns.comment-box')
                        ->state(function (RequestActivity $record): ?RichContentRenderer {
                            return match ($record->type) {
                                'created' => RichContentRenderer::make($this->getOwnerRecord()->description)
                                    ->fileAttachmentsDisk('public'),
                                'comment' => RichContentRenderer::make($record->body)
                                    ->fileAttachmentsDisk('local')
                                    ->fileAttachmentsVisibility('private'),
                                default => null,
                            };
                        }),
                ]),
            ]);
    }

    private function displayValue(string $field, ?string $value): string
    {
        if (blank($value)) {
            return 'None';
        }

        $name = match ($field) {
            'category_id' => Category::find($value)?->category_name,
            'priority_id' => Priority::find($value)?->priority_name,
            'state_id' => State::find($value)?->state_name,
            'assigned_agent_id' => User::withTrashed()->find($value)?->name,
            default => $value,
        };

        return $name ?? '(removed)';
    }
}
