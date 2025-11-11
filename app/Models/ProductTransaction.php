<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'post_code',
        'city',
        'rim_id',
        'rim_size',
        'quantity',
        'sub_total_amount',
        'promo_code_id',
        'discount_amount',
        'grand_total_amount',
        'booking_transaction_id',
        'is_paid',
        'proof'
    ];

    public function rim(): BelongsTo
    {
        return $this->belongsTo(Rim::class, 'rim_id');
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }

    public static function generateUniqueTrxId()
    {
        $prefix = 'RW';
        do {
            $randomString = $prefix . mt_rand(1000, 9999);
        } while (self::where('booking_transaction_id', $randomString)->exists()); //check if randomize id exist already, if not return randomize id
        return $randomString;
    }
}
