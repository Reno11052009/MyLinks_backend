<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function createCheckout(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'buyer_name' => 'required|string|max:150',
            'buyer_email' => 'required|email',
        ]);

        $product = Product::find($validated['product_id']);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $orderId = (string) Str::uuid();

        $order = Order::create([
            'product_id' => $product->id,
            'order_id' => $orderId,
            'buyer_name' => $validated['buyer_name'],
            'buyer_email' => $validated['buyer_email'],
            'amount' => $product->price,
            'status' => 'pending'
        ]);

        // Initialize Midtrans Snap
        \Midtrans\Config::$serverKey = config('services.midtrans.server_key');
        \Midtrans\Config::$isProduction = config('services.midtrans.production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        // Prepare transaction
        $params = array(
            'transaction_details' => array(
                'order_id' => $order->order_id,
                'gross_amount' => (int) $order->amount,
            ),
            'customer_details' => array(
                'first_name' => $validated['buyer_name'],
                'email' => $validated['buyer_email'],
            ),
            'item_details' => array(
                array(
                    'id' => (string) $product->id,
                    'price' => (int) $order->amount,
                    'quantity' => 1,
                    'name' => $product->name,
                ),
            ),
        );

        try {
            $snapToken = \Midtrans\Snap::getSnapToken($params);

            $order->midtrans_token = $snapToken;
            $order->save();

            return response()->json([
                'token' => $snapToken,
                'order_id' => $order->order_id
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function midtransWebhook(Request $request)
    {
        $notif = new \Midtrans\Notification();

        $transaction = $notif->transaction_status;
        $order_id = $notif->order_id;
        $payment_type = $notif->payment_type;
        $fraud_status = $notif->fraud_status;

        $order = Order::where('order_id', $order_id)->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        if ($transaction == 'capture') {
            if ($fraud_status == 'challenge') {
            } else if ($fraud_status == 'accept') {
                $order->status = 'settlement';
                $order->save();

                // Increment seller balance
                $product = Product::find($order->product_id);
                if ($product) {
                    $seller = User::find($product->user_id);
                    $seller->increment('balance', $order->amount);
                }
            }
        } else if ($transaction == 'settlement') {
            $order->status = 'settlement';
            $order->save();

            // Increment seller balance
            $product = Product::find($order->product_id);
            if ($product) {
                $seller = User::find($product->user_id);
                $seller->increment('balance', $order->amount);
            }
        } else if ($transaction == 'pending') {
            $order->status = 'pending';
            $order->save();
        } else if ($transaction == 'deny') {
            $order->status = 'cancel';
            $order->save();
        } else if ($transaction == 'expire') {
            $order->status = 'expired';
            $order->save();
        } else if ($transaction == 'cancel') {
            $order->status = 'cancel';
            $order->save();
        }

        return response()->json(['status' => 'ok']);
    }

    public function getOrders(Request $request)
    {
        $orders = Order::whereHas('product', function ($query) {
            $query->where('user_id', auth()->id());
        })->latest()->get();

        return response()->json($orders);
    }
}
