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

class RequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)
                    ->columnSpanFull()
                    ->schema([
                        Section::make()
                            ->heading()
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('request_notice')
                                    ->hiddenLabel()
                                    ->state(new HtmlString(__('messages.request_body')))
                            ])->columnSpanFull(),
                        TextInput::make('title')
                            ->label('Short description of your request')
                            ->placeholder('ex. I need help resetting my password')
                            ->required()
                            ->maxLength(240)
                            ->columnSpanFull(),
                        RichEditor::make('description')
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
                            ->placeholder('ex. I have a Windows 11 Dell Laptop that was recently updated. The Wi-Fi sign-in page keeps giving me this error (screenshot attached).')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('attachments')
                            ->fileAttachmentsVisibility('private')
                            ->hint('Please include as much relevant information as possible to help us diagnose and resolve your issue faster.')
                            ->columnSpanFull(),
                        Select::make('category_id')
                            ->label('Category')
                            ->relationship(
                                name: 'category',
                                titleAttribute: 'category_name'
                            )
                            ->required()
                            ->columnSpan(1),
                        Select::make('priority_id')
                            ->label('Priority')
                            ->relationship(
                                name: 'priority',
                                titleAttribute: 'priority_name'
                            )
                            ->required()
                            ->columnSpan(1),
                    ])
            ]);
    }
}
