<?php

namespace App\Filament\Resources;

use App\Models\Rim;
use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use App\Models\PromoCode;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Models\ProductTransaction;
use Filament\Forms\Components\Grid;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Columns\ImageColumn;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\ToggleButtons;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\ProductTransactionResource\Pages;
use App\Filament\Resources\ProductTransactionResource\RelationManagers;


class ProductTransactionResource extends Resource
{
    protected static ?string $model = ProductTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([


                Wizard::make([
                    Step::make('Product and Price')
                        ->schema([

                            // rim
                            // rim size
                            // qunatity
                            // promo code
                            // sub total amount
                            // grand total amount

                            Grid::make(2)
                                // ->columns([
                                //     2
                                // ])
                                ->schema([
                                    Select::make('rim_id')->relationship('rim', 'name')->searchable()->preload()->required()->live()->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        // check rim
                                        // get rim price
                                        // get rim quantity
                                        // get sub total amount
                                        // get grand total amount after discount

                                        $rim = Rim::find($state);
                                        $price = $rim ? $rim->price : 0;
                                        $quantity = $get('quantity') ?? 1;
                                        $subTotalAmount = $price * $quantity;

                                        $set('price', $price);
                                        $set('sub_total_amount', $subTotalAmount);

                                        $discountAmount = $get('discount_amount') ?? 0;
                                        $grandTotalAmount = $subTotalAmount - $discountAmount;

                                        $set('grand_total_amount', $grandTotalAmount);


                                        // get rim all sizes
                                        $sizes = $rim ? $rim->sizes->pluck('size', 'id')->toArray() : [];
                                        $set('rim_sizes', $sizes);
                                    })->afterStateHydrated(function ($state, callable $get, callable $set) {
                                        // current rim all sizes
                                        $rimId = $state;
                                        if ($rimId) {
                                            $rim = Rim::find($rimId);
                                            $sizes = $rim ? $rim->sizes->pluck('size', 'id')->toArray() : [];
                                            $set('rim_sizes', $sizes);
                                        }
                                    }),

                                    // select size from rim all sizes
                                    Select::make('rim_size')->label('Rim Size')->options(function (callable $get) {
                                        $sizes = $get('rim_sizes');
                                        return is_array($sizes) ? $sizes : [];
                                    })->required()->live(),

                                    // quantity
                                    TextInput::make('quantity')->numeric()->required()->prefix('Qty')->live()->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        // update grand total amount
                                        $quantity = $state;
                                        $price = $get('price');

                                        $subTotalAmount = $price * $quantity;
                                        $set('sub_total_amount', $subTotalAmount);

                                        $discountAmount = $get('discount_amount') ?? 0;
                                        $grandTotalAmount = $subTotalAmount - $discountAmount;

                                        $set('grand_total_amount', $grandTotalAmount);
                                    }),

                                    // promo code
                                    Select::make('promo_code_id')->relationship('promoCode', 'code')->searchable()->preload()->live()->afterStateUpdated(function ($state, callable $get, callable $set) {
                                        // check promo code
                                        // get discount amonut
                                        // calculate grand total amount
                                        $promoCode = PromoCode::find($state);
                                        $discount = $promoCode ? $promoCode->discount_amount : 0;

                                        $set('discount_amount', $discount);
                                        $subTotalAmount = $get('sub_total_amount');

                                        $grandTotalAmount = $subTotalAmount - $discount;
                                        $set('grand_total_amount', $grandTotalAmount);
                                    }),

                                    // sub total amount
                                    TextInput::make('sub_total_amount')->required()->readOnly()->numeric()->prefix('MYR'),

                                    // discount amount
                                    TextInput::make('discount_amount')->numeric()->prefix('MYR'),

                                    // grand total amount
                                    TextInput::make('grand_total_amount')->required()->readOnly()->numeric()->prefix('MYR'),

                                ])
                        ]),
                    Step::make('Customer Information')
                        ->schema([
                            Grid::make(2)->schema([
                                TextInput::make('name')->required()->maxLength(225),
                                TextInput::make('phone')->required()->maxLength(225)->prefix('+60'),
                                TextInput::make('email')->required()->maxLength(225),
                                Textarea::make('address')->rows(5)->required(),
                                TextInput::make('post_code')->required()->maxLength(225),
                                TextInput::make('city')->required()->maxLength(225),

                            ])
                        ]),
                    Step::make('Payment')
                        ->schema([
                            TextInput::make('booking_transaction_id')->required()->maxLength(225),
                            ToggleButtons::make('is_paid')->label('Paid')->boolean()->inline()->icons([
                                true => 'heroicon-o-check-circle',
                                false => 'heroicon-o-x-circle',

                            ])->required(),
                            FileUpload::make('proof')->image()->required(),
                        ]),
                ])->columnSpan('full')->columns(1)->skippable(),


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('rim.thumbnail'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('booking_transaction_id')->searchable()->label('Booking ID'),
                IconColumn::make('is_paid')->boolean()->trueColor('success')->falseColor('danger')->trueIcon('heroicon-o-check-circle')->falseIcon('heroicon-o-x-circle')->label('Paid'),
            ])
            ->filters([
                SelectFilter::make('rim_id')->relationship('rim', 'name')->label('Rim'),
                SelectFilter::make('rim.brand_id')->relationship('rim.brand', 'name')->label('Brand'),

            ])
            ->actions([
                ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    ViewAction::make(),

                    // approve here is required as unique name since using Action
                    Action::make('approve')->action(function (ProductTransaction $record) {
                        $record->is_paid = true;
                        $record->save();

                        Notification::make()->title('Order Approved')->success()->body('The order has been successfully approved')->send();
                    })->color('success')->requiresConfirmation()->visible(fn(ProductTransaction $record) => !$record->is_paid)->icon('heroicon-o-check')

                ])->color('gray')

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
            'index' => Pages\ListProductTransactions::route('/'),
            'create' => Pages\CreateProductTransaction::route('/create'),
            'edit' => Pages\EditProductTransaction::route('/{record}/edit'),
        ];
    }
}
