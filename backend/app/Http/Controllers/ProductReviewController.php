<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Support\Facades\DB;

class ProductReviewController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|string',
            'reviews' => 'required|array',
            'reviews.*.product_id' => 'required|integer|exists:products,id',
            'reviews.*.rating' => 'required|integer|min:1|max:5',
            'reviews.*.comment' => 'nullable|string',
        ]);

        $user = $request->user();
        
        // order_id dari frontend bentuknya ORD-{id} atau {id} langsung
        $orderIdRaw = $request->order_id;
        $orderId = str_replace('ORD-', '', $orderIdRaw);
        
        $order = Order::findOrFail($orderId);

        // Ensure the order belongs to the user
        if ($order->customer_email !== $user->email) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if ($order->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Hanya pesanan yang sudah selesai yang bisa diulas'], 400);
        }

        if ($order->is_reviewed) {
            return response()->json(['success' => false, 'message' => 'Pesanan ini sudah pernah diulas'], 400);
        }

        DB::beginTransaction();
        try {
            foreach ($request->reviews as $rev) {
                ProductReview::create([
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                    'product_id' => $rev['product_id'],
                    'rating' => $rev['rating'],
                    'comment' => $rev['comment'],
                ]);

                // Recalculate average rating for this product
                $avgRating = ProductReview::where('product_id', $rev['product_id'])->avg('rating');
                Product::where('id', $rev['product_id'])->update(['rating' => round($avgRating, 1)]);
            }

            $order->update(['is_reviewed' => true]);
            
            DB::commit();

            // Notifikasi ke Admin Venue
            if ($order->venue_id) {
                $venueOwner = \App\Models\Venue::find($order->venue_id)->owner ?? null;
                if ($venueOwner) {
                    $venueOwner->notify(new \App\Notifications\GeneralNotification([
                        'type' => 'info',
                        'title' => 'Ulasan Store Baru',
                        'message' => $user->name . ' memberikan ulasan pada produk yang dibeli.',
                        'link' => '/admin/store/orders'
                    ]));
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Terima kasih atas ulasan Anda!'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem saat menyimpan ulasan.'
            ], 500);
        }
    }
}
