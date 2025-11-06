<?php

namespace App\Filament\Resources;

use App\Models\Rim;
use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\ImageColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\RimResource\Pages;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\RimResource\RelationManagers;


class RimResource extends Resource
{
    protected static ?string $model = Rim::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([


                Fieldset::make('Details')
                    ->schema([
                        TextInput::make('name')->required()->maxLength(225),
                        FileUpload::make('thumbnail')->image()->required(),
                        TextInput::make('price')->numeric()->required()->prefix('MYR'),
                        // relationship : Rim -> photo : RimPhoto
                        Repeater::make('photos')->relationship('photos')->schema([
                            FileUpload::make('photo')->image()->required(),
                        ]),
                        Repeater::make('sizes')->relationship('sizes')->schema([
                            TextInput::make('size')->required()->maxLength(225)
                        ])
                    ]),

                Fieldset::make('Additional')
                    ->schema([
                        Textarea::make('about')->required(),
                        Select::make('category_id')->relationship('category', 'name')->searchable()->preload()->required(),
                        Select::make('brand_id')->relationship('brand', 'name')->searchable()->preload()->required(),
                        TextInput::make('stock')->numeric()->required()->prefix('Qty')

                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('category.name'),
                ImageColumn::make('thumbnail')
            ])
            ->filters([
                SelectFilter::make('category_id')->label('Category')->relationship('category', 'name'),
                SelectFilter::make('brand_id')->label('Brand')->relationship('brand', 'name')
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                ViewAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRims::route('/'),
            'create' => Pages\CreateRim::route('/create'),
            'edit' => Pages\EditRim::route('/{record}/edit'),
        ];
    }
}
