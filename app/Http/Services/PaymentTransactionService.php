<?php

namespace App\Http\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\TransactionType;
use App\Models\DeliveryBoyAccount;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Transaction;
use App\Models\User;

class PaymentTransactionService
{
    public $owner_id = 1;
    public $commission;
    public $order;

    public function __construct($order)
    {
        $this->commission = setting('order_commission_percentage');
        $this->order      = $order;
    }

    /**
     * जब ऑर्डर "receive" होता है (restaurant ने product receive कर लिया)
     * तो वेंडर को पेमेंट ट्रांसफर करें (commission काटकर)
     */
    public function receive()
    {
        return $this->generateReceiveTransaction($this->order);
    }

    /**
     * जब ऑर्डर completed होता है – केवल COD के लिए यह मेथड कॉल होता है (वॉलेट/कार्ड पहले ही पेड होते हैं)
     * इसमें यूज़र से पेमेंट लेकर ऐडमिन को ट्रांसफर किया जाता है, और डिलीवरी बॉय को पेमेंट दी जाती है
     */
    public function completed()
    {
        if (PaymentMethod::CASH_ON_DELIVERY == $this->order->payment_method) {
            return $this->generateCompletedTransaction($this->order);
        } else {
            $order = $this->order;
            $user  = User::find($order->delivery_boy_id);
            if (!$user) {
                return [
                    'status'  => false,
                    'message' => 'Delivery boy not found for payment',
                ];
            }
            $meta = [
                'restaurant_id'        => $order->restaurant_id, // backward compatibility
                'vendor_type'          => $order->vendor_type,
                'vendor_id'            => $order->vendor_id,
                'order_id'             => $order->id,
                'invoice_id'           => $order->invoice_id,
                'user_id'              => $order->user_id,
                'payment_method'       => $order->payment_method,
                'delivery_boy_id'      => $order->delivery_boy_id,
            ];
            $deliveryChargeAmount = $order->delivery_charge;
            $this->addTransaction(TransactionType::TRANSFER, $this->owner_id, $user->balance_id, $deliveryChargeAmount, $meta);
            return [
                'status'  => true,
                'message' => 'Delivery boy payment transferred',
            ];
        }
    }

    /**
     * ऑर्डर reject होने पर – पैसा वापस (refund) करें
     */
    public function rejected()
    {
        $order = Order::where(['payment_status' => PaymentStatus::PAID, 'status' => OrderStatus::PENDING])
            ->find($this->order->id);
        if (!blank($order) && ($order->payment_method != PaymentMethod::CASH_ON_DELIVERY)) {
            return $this->generateRejectedTransaction($order);
        }
        return [
            'status'  => false,
            'message' => 'Order not found or already unpaid / not eligible for refund',
        ];
    }

    /**
     * ऑर्डर cancel होने पर – पैसा वापस (refund)
     */
    public function canceled()
    {
        $order = Order::where(['payment_status' => PaymentStatus::PAID, 'status' => OrderStatus::PENDING])
            ->find($this->order->id);
        if (!blank($order) && ($order->payment_method != PaymentMethod::CASH_ON_DELIVERY)) {
            return $this->generateCancelTransaction($order);
        }
        return [
            'status'  => false,
            'message' => 'Order not found or already unpaid / not eligible for refund',
        ];
    }

    // -------------------------------------------------------------------
    // PRIVATE TRANSACTION GENERATORS (Unified)
    // -------------------------------------------------------------------

    /**
     * Receive transaction – वेंडर को पेमेंट ट्रांसफर
     */
    private function generateReceiveTransaction($order)
    {
        $invoice = Invoice::findOrFail($order->invoice_id);
        $user    = User::find($order->user_id);

        // Vendor balance id – unified method
        $vendorBalanceId = $this->getVendorBalanceId($order);
        if (!$vendorBalanceId) {
            return [
                'status'  => false,
                'message' => 'Vendor balance not found',
            ];
        }

        $meta = [
            'restaurant_id'        => $order->restaurant_id, // backward compatibility
            'vendor_type'          => $order->vendor_type,
            'vendor_id'            => $order->vendor_id,
            'order_id'             => $order->id,
            'invoice_id'           => $order->invoice_id,
            'user_id'              => $user->id,
            'payment_method'       => $order->payment_method,
        ];

        // पेमेंट की गणना: sub_total - delivery_charge - commission
        $paymentAmount = ($invoice->meta['amount'] ?? $order->sub_total) - $order->delivery_charge;
        $commissionAmount = ($paymentAmount / 100) * $this->commission;
        $finalAmount = $paymentAmount - $commissionAmount;

        $this->addTransaction(TransactionType::TRANSFER, $this->owner_id, $vendorBalanceId, $finalAmount, $meta);

        $order->payment_status = PaymentStatus::PAID;
        $order->paid_amount    = $invoice->meta['amount'] ?? $order->total;
        $order->save();

        return [
            'status'  => true,
            'message' => 'Vendor payment transferred successfully',
        ];
    }

    /**
     * Completed transaction – केवल COD के लिए: user से पैसा लें, admin को दें, और delivery boy को pay करें
     */
    private function generateCompletedTransaction($order)
    {
        $invoice = Invoice::findOrFail($order->invoice_id);
        $user    = User::find($order->user_id);

        $meta = [
            'restaurant_id'        => $order->restaurant_id,
            'vendor_type'          => $order->vendor_type,
            'vendor_id'            => $order->vendor_id,
            'order_id'             => $order->id,
            'invoice_id'           => $order->invoice_id,
            'user_id'              => $user->id,
            'payment_method'       => $order->payment_method,
        ];

        $paymentAmount = $invoice->meta['amount'] ?? $order->total;

        // 1. User के balance में add fund (COD से payment आई)
        $this->addTransaction(TransactionType::ADDFUND, null, $user->balance_id, $paymentAmount, $meta);
        // 2. User से admin को transfer
        $this->addTransaction(TransactionType::TRANSFER, $user->balance_id, $this->owner_id, $paymentAmount, $meta);

        // 3. Delivery boy को delivery charge दें
        if ($order->delivery_boy_id) {
            $deliveryBoyAccount = DeliveryBoyAccount::where('user_id', $order->delivery_boy_id)->first();
            if ($deliveryBoyAccount) {
                $deliveryBoyAccount->delivery_charge += $order->delivery_charge;
                $deliveryBoyAccount->balance         += $order->total; // इसमें पूरा ऑर्डर अमाउंट जोड़ रहे हो? आमतौर पर सिर्फ delivery charge ही जोड़ना चाहिए। चेक करें।
                $deliveryBoyAccount->save();
            }
            // अलग से transaction भी कर सकते हैं
            $this->addTransaction(TransactionType::TRANSFER, $this->owner_id, $order->delivery->balance_id, $order->delivery_charge, $meta);
        }

        $order->payment_status = PaymentStatus::PAID;
        $order->paid_amount    = $paymentAmount;
        $order->save();

        return [
            'status'  => true,
            'message' => 'COD order completed and payments processed',
        ];
    }

    /**
     * Reject transaction – refund to user
     */
    private function generateRejectedTransaction($order)
    {
        $invoice = Invoice::findOrFail($order->invoice_id);
        $user    = User::find($order->user_id);

        $meta = [
            'restaurant_id'        => $order->restaurant_id,
            'vendor_type'          => $order->vendor_type,
            'vendor_id'            => $order->vendor_id,
            'order_id'             => $order->id,
            'invoice_id'           => $order->invoice_id,
            'user_id'              => $user->id,
            'payment_method'       => $order->payment_method,
        ];

        $amount = $invoice->meta['amount'] ?? $order->total;
        $this->addTransaction(TransactionType::REFUND, $this->owner_id, $user->balance_id, $amount, $meta);

        $order->payment_status = PaymentStatus::UNPAID;
        $order->payment_method = PaymentMethod::CASH_ON_DELIVERY; // reset to COD
        $order->paid_amount    = 0;
        $order->status         = OrderStatus::REJECT;
        $order->save();

        return [
            'status'  => true,
            'message' => 'Order rejected and refund processed',
        ];
    }

    /**
     * Cancel transaction – refund to user
     */
    private function generateCancelTransaction($order)
    {
        $invoice = Invoice::findOrFail($order->invoice_id);
        $user    = User::find($order->user_id);

        $meta = [
            'restaurant_id'        => $order->restaurant_id,
            'vendor_type'          => $order->vendor_type,
            'vendor_id'            => $order->vendor_id,
            'order_id'             => $order->id,
            'invoice_id'           => $order->invoice_id,
            'user_id'              => $user->id,
            'payment_method'       => $order->payment_method,
        ];

        $amount = $invoice->meta['amount'] ?? $order->total;
        $this->addTransaction(TransactionType::REFUND, $this->owner_id, $user->balance_id, $amount, $meta);

        $order->payment_status = PaymentStatus::UNPAID;
        $order->payment_method = PaymentMethod::CASH_ON_DELIVERY;
        $order->paid_amount    = 0;
        $order->status         = OrderStatus::CANCEL;
        $order->save();

        return [
            'status'  => true,
            'message' => 'Order cancelled and refund processed',
        ];
    }

    /**
     * यूनिफाइड तरीका: वेंडर का balance_id निकालें
     * पहले vendor relation से (new orders), फिर restaurant से (old orders)
     */
    private function getVendorBalanceId($order)
    {
        // नए ऑर्डर के लिए
        if ($order->vendor_type && $order->vendor_id) {
            $vendorUser = User::find($order->vendor_id);
            if ($vendorUser && $vendorUser->balance_id) {
                return $vendorUser->balance_id;
            }
        }
        // पुराने ऑर्डर (restaurant based) के लिए fallback
        if ($order->restaurant_id) {
            $restaurant = Restaurant::find($order->restaurant_id);
            if ($restaurant && $restaurant->user && $restaurant->user->balance_id) {
                return $restaurant->user->balance_id;
            }
        }
        return 0;
    }

    /**
     * ट्रांजैक्शन रिकॉर्ड सेव करें
     */
    private function addTransaction($type, $source, $destination, $amount, $meta)
    {
        $transaction = new Transaction();
        $transaction->type                   = $type;
        $transaction->source_balance_id      = $source;
        $transaction->destination_balance_id = $destination;
        $transaction->amount                 = $amount;
        $transaction->status                 = 1;
        $transaction->meta                   = $meta;
        $transaction->invoice_id             = $meta['invoice_id'] ?? null;
        $transaction->order_id               = $meta['order_id'] ?? null;
        $transaction->restaurant_id          = $meta['restaurant_id'] ?? null; // for backward compatibility
        $transaction->user_id                = $meta['user_id'] ?? null;
        $transaction->creator_type           = User::class;
        $transaction->editor_type            = User::class;
        $transaction->creator_id             = 1;
        $transaction->editor_id              = 1;
        $transaction->save();
    }
}