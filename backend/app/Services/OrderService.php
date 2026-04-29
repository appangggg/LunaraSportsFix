<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Midtrans\Config;
use Midtrans\Snap;
use App\Jobs\SendWhatsAppTicket;
use Exception;

class OrderService
{
    public function __construct()
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isSanitized = true;
        Config::$is3ds = true;
        Config::$curlOptions = [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_HTTPHEADER => []
        ];
    }

    public function createOrder(array $data)
    {
        try {
            DB::beginTransaction();

            $firstProduct = Product::find($data['items'][0]['id']);

            $order = Order::create([
                'venue_id'       => $firstProduct ? $firstProduct->venue_id : null,
                'customer_name'  => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'total_price'    => $data['total_price'],
                'payment_method' => 'qris',
                'status'         => 'unpaid',
            ]);

            $realTotal = 0;
            $itemDetails = [];
            foreach ($data['items'] as $item) {
                $product = Product::find($item['id']);
                if (!$product) {
                    throw new Exception("Produk ID {$item['id']} tidak ditemukan.");
                }

                $realPrice = (int) $product->price;
                $quantity  = (int) $item['quantity'];
                $subtotal  = $realPrice * $quantity;
                $realTotal += $subtotal;

                OrderItem::create([
                    'order_id'      => $order->id,
                    'product_id'    => $product->id,
                    'quantity'      => $quantity,
                    'price'         => $realPrice,
                ]);

                $itemDetails[] = [
                    'id'       => 'PROD-' . $product->id,
                    'price'    => $realPrice,
                    'quantity' => $quantity,
                    'name'     => $product->name,
                ];
            }

            $order->total_price = $realTotal;
            $order->save();

            DB::commit();

            $snapOrderId = 'STORE-' . $order->id . '-' . time();
            $params = [
                'transaction_details' => [
                    'order_id'     => $snapOrderId,
                    'gross_amount' => $realTotal,
                ],
                'customer_details' => [
                    'first_name' => $order->customer_name,
                    'email'      => $order->customer_email,
                ],
                'item_details' => $itemDetails,
            ];

            $snapToken = Snap::getSnapToken($params);

            $order->update(['snap_order_id' => $snapOrderId]);

            // Notifikasi ke Admin Venue
            if ($order->venue_id) {
                $venueOwner = \App\Models\Venue::find($order->venue_id)->owner ?? null;
                if ($venueOwner) {
                    $venueOwner->notify(new \App\Notifications\GeneralNotification([
                        'type' => 'info',
                        'title' => 'Pesanan Store Baru Masuk',
                        'message' => 'Pesanan baru dari ' . $order->customer_name . ' (Menunggu Pembayaran)',
                        'link' => '/admin/store/orders'
                    ]));
                }
            }

            return ['success' => true, 'code' => 201, 'message' => 'Pesanan berhasil dibuat!', 'snap_token' => $snapToken, 'data' => $order->load('items')];

        } catch (Exception $e) {
            DB::rollBack();
            return ['success' => false, 'code' => 500, 'message' => 'Gagal membuat pesanan.', 'error' => $e->getMessage()];
        }
    }

    public function handleMidtransCallback(array $data)
    {
        try {
            $transactionStatus = $data['transaction_status'] ?? null;
            $orderIdFull       = $data['order_id'] ?? null;
            $statusCode        = $data['status_code'] ?? null;
            $grossAmount       = $data['gross_amount'] ?? null;
            $signatureKey      = $data['signature_key'] ?? null;

            if (!$orderIdFull || !$transactionStatus) {
                return ['success' => false, 'code' => 400, 'message' => 'Data tidak lengkap'];
            }

            if ($signatureKey) {
                $hashed = hash("sha512", $orderIdFull.$statusCode.$grossAmount.config('services.midtrans.server_key'));
                if ($hashed !== $signatureKey) {
                    return ['success' => false, 'code' => 403, 'message' => 'Invalid Signature!'];
                }
            }

            $orderIdParts = explode('-', $orderIdFull);
            $realOrderId  = $orderIdParts[1] ?? null;
            $order        = Order::with('items')->find($realOrderId);

            if (!$order) {
                return ['success' => false, 'code' => 404, 'message' => 'Order tidak ditemukan'];
            }

            if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
                $order->status = 'ready_to_pickup';
                $order->save();

                $itemsListText = "";
                foreach ($order->items as $item) {
                    $product = Product::find($item->product_id);
                    if ($product) {
                        $qty = (int) $item->quantity;
                        if ($product->stock >= $qty) {
                            $product->decrement('stock', $qty);
                        } elseif ($product->stock > 0) {
                            Log::warning('[STOCK_ALERT] Stok tidak cukup pada order_id=' . $order->id . ', product_id=' . $product->id . '. Stok tersisa: ' . $product->stock . ', qty dipesan: ' . $qty . '. Stok diarahkan ke 0.');
                            $product->stock = 0;
                            $product->save();
                        } else {
                            Log::warning('[STOCK_ALERT] Produk product_id=' . $product->id . ' stok sudah 0 saat callback order_id=' . $order->id . '. Tidak ada pengurangan dilakukan.');
                        }
                        $itemsListText .= "- {$product->name} (x{$qty})\n";
                    }
                }

                if ($order->customer_phone) {
                    $waMessage = "✅ *PEMBAYARAN KANTIN LUNAS*\n\n"
                               . "Halo *{$order->customer_name}*,\n"
                               . "Pesanan Kantin/Marketplace kamu sudah lunas!\n\n"
                               . "🎫 *Order ID:* LNR-{$order->id}\n"
                               . "🛍️ *Detail Pesanan:*\n{$itemsListText}\n"
                               . "Tunjukkan pesan ini di meja kasir GOR untuk mengambil pesananmu.\n\n"
                               . "Terima kasih! 🏸⚽";
                    SendWhatsAppTicket::dispatch($order->customer_phone, $waMessage);
                }

                // Notifikasi ke Admin Venue
                if ($order->venue_id) {
                    $venueOwner = \App\Models\Venue::find($order->venue_id)->owner ?? null;
                    if ($venueOwner) {
                        $venueOwner->notify(new \App\Notifications\GeneralNotification([
                            'type' => 'success',
                            'title' => 'Pembayaran Pesanan Store Lunas',
                            'message' => 'Pembayaran dari ' . $order->customer_name . ' telah lunas (LNR-' . $order->id . ')',
                            'link' => '/admin/store/orders'
                        ]));
                    }
                }

            } elseif ($transactionStatus === 'cancel' || $transactionStatus === 'deny' || $transactionStatus === 'expire') {
                $order->status = 'unpaid';
                $order->save();
            } elseif ($transactionStatus === 'pending') {
                $order->status = 'unpaid';
                $order->save();
            }

            return ['success' => true, 'code' => 200, 'message' => 'Status pesanan diupdate: ' . $order->status];

        } catch (Exception $e) {
            return ['success' => false, 'code' => 500, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function completeOrder($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return ['success' => false, 'code' => 404, 'message' => 'Order tidak ditemukan'];
        }

        if ($order->status !== 'ready_to_pickup') {
            return ['success' => false, 'code' => 400, 'message' => 'Pesanan belum dibayar atau sudah selesai. Hanya pesanan dengan status "Siap Diambil" yang bisa diselesaikan.'];
        }

        $order->status = 'completed';
        $order->save();

        return ['success' => true, 'code' => 200, 'message' => 'Pesanan ditandai selesai.'];
    }

    public function syncPaymentStatus($orderId, $userEmail)
    {
        $order = Order::find($orderId);

        if (!$order) {
            return ['success' => false, 'code' => 404, 'message' => 'Order tidak ditemukan.'];
        }

        if ($order->customer_email !== $userEmail) {
            return ['success' => false, 'code' => 403, 'message' => 'Akses ditolak.'];
        }

        if ($order->status !== 'unpaid') {
            return ['success' => true, 'code' => 200, 'already_paid' => true, 'message' => 'Pembayaran sudah dikonfirmasi sebelumnya.', 'data' => $order];
        }

        try {
            if (!$order->snap_order_id) {
                return ['success' => true, 'code' => 200, 'message' => 'Status pembayaran akan diperbarui oleh sistem otomatis.'];
            }

            $orderIdToCheck = $order->snap_order_id;
            
            $authHeader = 'Basic ' . base64_encode(config('services.midtrans.server_key') . ':');
            $httpResponse = Http::withHeaders([
                'Authorization' => $authHeader,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])->get("https://api.sandbox.midtrans.com/v2/{$orderIdToCheck}/status");

            if ($httpResponse->failed()) {
                return ['success' => false, 'code' => 502, 'message' => 'Gagal terhubung ke server Midtrans.'];
            }

            $midtransData      = $httpResponse->json();
            $transactionStatus = $midtransData['transaction_status'] ?? 'unknown';

            if (in_array($transactionStatus, ['capture', 'settlement'])) {
                if ($order->status === 'unpaid') {
                    $order->status = 'ready_to_pickup';
                    $order->save();

                    // Notifikasi ke Admin Venue
                    if ($order->venue_id) {
                        $venueOwner = \App\Models\Venue::find($order->venue_id)->owner ?? null;
                        if ($venueOwner) {
                            $venueOwner->notify(new \App\Notifications\GeneralNotification([
                                'type' => 'success',
                                'title' => 'Pembayaran Pesanan Store Lunas',
                                'message' => 'Pembayaran dari ' . $order->customer_name . ' telah lunas (LNR-' . $order->id . ')',
                                'link' => '/admin/store/orders'
                            ]));
                        }
                    }
                }

                return ['success' => true, 'code' => 200, 'updated' => true, 'message' => '✅ Pembayaran dikonfirmasi!', 'data' => $order->fresh()];
            }

            return ['success' => true, 'code' => 200, 'updated' => false, 'message' => 'Status pembayaran: ' . $transactionStatus];

        } catch (Exception $e) {
            Log::error('[SYNC_PAYMENT] Exception untuk order #' . $order->id . ': ' . $e->getMessage());
            return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan sistem saat menghubungi payment gateway.'];
        }
    }

    public function getUserHistory($email)
    {
        $orders = Order::with(['items.product', 'venue:id,name,lokasi,image'])
            ->where('customer_email', $email)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return $orders;
    }
}
