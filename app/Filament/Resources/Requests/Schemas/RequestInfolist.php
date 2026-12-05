<?php

namespace App\Filament\Resources\Requests\Schemas;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RequestInfolist
{
    /**
     * Read-only Details on the view page (for requesters)
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->heading()
                    ->hiddenLabel()
                    ->schema([
                        Grid::make(3)
                            ->columnSpanFull()
                            ->schema([
                                TextEntry::make('title')
                                    ->label('Title')
                                    ->columnSpanFull(),
                                TextEntry::make('description')
                                    ->label('Description')
                                    ->state(fn ($record) => RichContentRenderer::make($record->description)
                                        ->fileAttachmentsDisk('public'))
                                    ->columnSpanFull(),
                                TextEntry::make('category.category_name')
                                    ->label('Category')
                                    ->columnSpan(1),
                                TextEntry::make('priority.priority_name')
                                    ->label('Priority')
                                    ->columnSpan(1),
                                TextEntry::make('state.state_name')
                                    ->label('State')
                                    ->badge()
                                    ->columnSpan(1),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
