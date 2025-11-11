<?php

namespace App\Services;

use App\Models\ProductTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Repositories\Contracts\RimRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use App\Repositories\Contracts\PromoCodeRepositoryInterface;

class OrderService
{
    protected $categoryRepository;
    protected $orderRepository;
    protected $rimRepository;
    protected $promoCodeRepository;

    public function __construct(CategoryRepositoryInterface $categoryRepository, OrderRepositoryInterface $orderRepository, RimRepositoryInterface $rimRepository, PromoCodeRepositoryInterface $promoCodeRepository)
    {

        $this->categoryRepository = $categoryRepository;
        $this->orderRepository = $orderRepository;
        $this->rimRepository = $rimRepository;
        $this->promoCodeRepository = $promoCodeRepository;
    }

    // method
    public function beginOrder(array $data)
    {
        $orderData = [
            'rim_size' => $data['rim_size'],
            'size_id' => $data['size_id'],
            'rim_id' => $data['rim_id'],

        ];

        $this->orderRepository->saveTosession($orderData);
    }

    public function getOrderDetails()
    {
        $orderData = $this->orderRepository->getOrderDatafromSession();
        $rim = $this->rimRepository->find($orderData['rim_id']);

        // $rim = Rim::find($orderData['rim_id'])

        $quantity = isset($orderData['quantity']) ? $orderData['quantity'] : 1;
        $subTotalAmount = $rim->price * $quantity;

        $orderData['sub_total_amount'] = $subTotalAmount;

        return compact('orderData', 'rim');
    }

    public function applyPromoCode(string $code, int $subTotalAmount)
    {
        $promo = $this->promoCodeRepository->findByCode($code);

        if ($promo) {
            $discount = $promo->discount_amount;
            $grandTotalAmount = $subTotalAmount - $discount;
            $promoCodeId = $promo->id;
            return ['discount' => $discount, 'grandTotalAmount' => $grandTotalAmount, 'promoCodeId' => $promoCodeId];
        }

        return ['error' => 'Promo code is invalid'];
    }

    public function saveBookingTransaction(array $data)
    {
        $this->orderRepository->saveToSession($data);
    }

    public function updateCustomerData(array $data)
    {
        $this->orderRepository->updateSessionData($data);
    }

    public function paymentConfirm(array $validated)
    {
        $orderData = $this->orderRepository->getOrderDataFromSession();

        $productTransactionId = null;

        try {

            // closure based transaction
            DB::transaction(function () use ($validated, &$productTransactionId, $orderData) {
                if (isset($validated['proof'])) {
                    $proofPath = $validated['proof']->store('proof', 'public');
                    $validated['proof'] = $proofPath;
                }

                $validated['name'] = $orderData['name'];
                $validated['email'] = $orderData['email'];
                $validated['phone'] = $orderData['phone'];
                $validated['address'] = $orderData['address'];
                $validated['post_code'] = $orderData['post_code'];
                $validated['city'] = $orderData['city'];
                $validated['quantity'] = $orderData['quantity'];
                $validated['sub_total_amount'] = $orderData['sub_total_amount'];
                $validated['grand_total_amount'] = $orderData['grand_total_amount'];
                $validated['discount_amount'] = $orderData['discount_amount'];
                $validated['promo_code_id'] = $orderData['promo_code_id'];
                $validated['rim_id'] = $orderData['rim_id'];
                $validated['rim_size'] = $orderData['rim_size'];
                $validated['is_paid'] = false;
                $validated['booking_transaction_id'] = ProductTransaction::generateUniqueTrxId();

                $newTransaction = $this->orderRepository->createTransaction($validated);

                $productTransactionId = $newTransaction->id;
            });
        } catch (\Exception $e) {
            Log::error('Error in payment confirmation' . $e->getMessage());
            session()->flash('error', $e->getMessage());
            return null;
        }

        return $productTransactionId;
    }
}
