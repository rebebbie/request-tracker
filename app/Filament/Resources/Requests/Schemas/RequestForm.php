<?php

namespace App\Filament\Resources\Requests\Schemas;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Database\Eloquent\Builder;

class RequestForm
{
    /**
     * Templates the default form used for any Request (seen on create + edit pages).
     * Relationships stem from the Request model.
     * Native FilamentPHP fields have built-in server input validation.
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->heading()
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('request_notice')
                            ->hiddenLabel()
                            ->state(new HtmlString(__('messages.request_body')))
                    ])
                    ->columnSpanFull()
                    ->hiddenOn('edit'),
                Section::make()
                    ->heading()
                    ->hiddenLabel()
                    ->schema([
                        TextInput::make('title')
                            ->label('Short description of your request')
                            ->placeholder(__('messages.request_title_example'))
                            ->required()
                            ->maxLength(240)
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->validationAttribute('additional information')
                            ->label('Additional information about your request')
                            ->required()
                            ->toolbarButtons([
                                [
                                    'bold', 'italic', 'underline', 'strike', 'link',
                                    'blockquote', 'codeBlock', 'bulletList', 'orderedList',
                                    'attachFiles',
                                    'undo', 'redo'
                                ],
                            ])
                            ->placeholder(__('messages.request_description_example'))
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('attachments')
                            ->fileAttachmentsVisibility('private')
                            ->belowLabel(fn (string $operation): ?string => $operation === 'create'
                                ? __('messages.request_description_hint')
                                : null
                            )
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                Section::make()
                    ->heading()
                    ->hiddenLabel()
                    ->schema([
                        Grid::make(2)
                            ->columnSpanFull()
                            ->schema([
                                Select::make('category_id')
                                    ->label('Category')
                                    ->relationship(
                                        name: 'category',
                                        titleAttribute: 'category_name',
                                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('category_id'),
                                    )
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(1),
                                Select::make('priority_id')
                                    ->label('Priority')
                                    ->relationship(
                                        name: 'priority',
                                        titleAttribute: 'priority_name',
                                        modifyQueryUsing: fn (Builder $query) => $query->orderBy('priority_id'),
                                    )
                                    ->default(1)
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(1),
                            ])
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
