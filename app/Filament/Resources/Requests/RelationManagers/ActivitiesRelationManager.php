<?php

namespace App\Filament\Resources\Requests\RelationManagers;

use App\Models\Category;
use App\Models\Priority;
use App\Models\RequestActivity;
use App\Models\State;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The "Progress" tab on a request's page: the request's activity history, newest first.
 * Users will add comments as ticket progresses
 * Agents additionally can add "internal comments" for other agents regarding this request
 */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'Progress';

    private const FIELD_LABELS = [
        'title' => 'Title',
        'description' => 'Description',
        'category_id' => 'Category',
        'priority_id' => 'Priority',
        'state_id' => 'State',
        'assigned_agent_id' => 'Assigned Agent',
    ];

    // the form in the "Add comment" pop-up
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            RichEditor::make('body')
                ->hiddenLabel()
                ->placeholder('Add a comment…')
                ->required()
                ->fileAttachmentsDisk('local')
                ->fileAttachmentsVisibility('private')
                ->fileAttachmentsDirectory('comment-attachments')
                ->columnSpanFull(),
            Toggle::make('is_internal_comment')
                ->label('Internal comment (only agents can see this)')
                ->visible(fn (): bool => auth()->user()->isAgent()),
        ]);
    }

    //necessary for "Add Comment" to show for requesters
    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => $this->getOwnerRecord()->title)
            ->modifyQueryUsing(function (Builder $query): Builder {
                if (! auth()->user()->isAgent()) {
                    $query->where('is_internal_comment', false);
                }

                return $query;
            })
            ->headerActions([
                CreateAction::make()
                    ->label('Add Comment')
                    ->visible(fn (): bool => (int) $this->getOwnerRecord()->state_id !== 5) //no comments may be added to closed requests
                    ->modalHeading('Add Comment')
                    ->createAnother(false)
                    ->using(function (array $data): RequestActivity {
                        $user = auth()->user();

                        $isInternalComment = false;
                        if ($user->isAgent()) {
                            $isInternalComment = (bool) ($data['is_internal_comment'] ?? false);
                        }

                        return $this->getOwnerRecord()->addActivity(
                            'comment',
                            $user,
                            [
                                'body' => $data['body'],
                                'is_internal_comment' => $isInternalComment,
                            ]
                        );
                    }),
            ])
            ->columns([
                Stack::make([
                    // "[name] @ [datetime]: [activity]"
                    TextColumn::make('summary')
                        ->state(function (RequestActivity $record): string {
                            $name = $record->user?->name ?? 'System';
                            $when = $record->created_at->format('M j, Y g:i A');

                            $action = match (true) {
                                $record->type === 'created' => 'created this request regarding:',
                                $record->type === 'comment' => 'commented:',
                                $record->field === 'description' => 'changed the description:',
                                default => 'changed ' .
                                    (self::FIELD_LABELS[$record->field] ?? $record->field) .
                                    ' from ' .
                                    $this->displayValue($record->field, $record->old_value) .
                                    ' -> ' .
                                    $this->displayValue($record->field, $record->new_value),
                            };

                            return "{$name} @ {$when}: {$action}";
                        })
                        ->weight('bold')
                        ->color(function (RequestActivity $record): ?string {
                            if ($record->type !== 'comment') {
                                return null;
                            }

                            if ($record->is_internal_comment) {
                                return 'info';
                            }

                            return $record->user_id === auth()->id() ? 'primary' : 'warning';
                        }),
                    TextColumn::make('internal_label')
                        ->state(fn (RequestActivity $record): ?string => $record->is_internal_comment
                            ? 'Shown to Agents Only'
                            : null)
                        ->badge()
                        ->color('info'),

                    ViewColumn::make('body')
                        ->view('filament.tables.columns.comment-box')
                        ->state(function (RequestActivity $record): ?RichContentRenderer {
                            return match ($record->type) {
                                'created' => RichContentRenderer::make($record->body ?? $this->getOwnerRecord()->description)
                                    ->fileAttachmentsDisk('public'),
                                'comment' => RichContentRenderer::make($record->body)
                                    ->fileAttachmentsDisk('local')
                                    ->fileAttachmentsVisibility('private'),
                                default => null,
                            };
                        }),

                    // description changes: [old] → [new] (stacked on mobile)
                    Split::make([
                        ViewColumn::make('description_old')
                            ->view('filament.tables.columns.comment-box')
                            ->viewData(['cardClass' => 'request-change-card request-change-card-old'])
                            ->state(fn (RequestActivity $record): ?RichContentRenderer => $record->field === 'description'
                                ? RichContentRenderer::make($record->old_value)->fileAttachmentsDisk('public')
                                : null),
                        IconColumn::make('description_arrow')
                            ->state(fn (RequestActivity $record): ?bool => $record->field === 'description' ? true : null)
                            ->icon(Heroicon::ArrowLongRight)
                            ->color('gray')
                            ->extraAttributes(['style' => 'align-items: center;'])
                            ->grow(false),
                        ViewColumn::make('description_new')
                            ->view('filament.tables.columns.comment-box')
                            ->viewData(['cardClass' => 'request-change-card request-change-card-new'])
                            ->state(fn (RequestActivity $record): ?RichContentRenderer => $record->field === 'description'
                                ? RichContentRenderer::make($record->new_value)->fileAttachmentsDisk('public')
                                : null),
                    ])
                        ->from('md')
                        ->extraAttributes(['style' => 'align-items: stretch;']),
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
