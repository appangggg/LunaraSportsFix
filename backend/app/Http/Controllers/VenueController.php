<?php

namespace App\Http\Controllers;

use App\Models\Venue;
use Illuminate\Http\Request;

class VenueController extends Controller
{
    public function index()
    {
        // Mengambil data venue beserta relasi courts-nya
        // Diurutkan berdasarkan jumlah booking terbanyak, kemudian rating tertinggi
        $query = Venue::with('courts')
            ->where('status', 'active')
            ->withCount('bookings')
            ->orderByDesc('bookings_count')
            ->orderByDesc('rating');
            
        if (request()->has('limit')) {
            $query->limit(request()->query('limit'));
        }
        
        $venues = $query->get();
        
        // Mengembalikan data dalam format JSON
        return response()->json([
            'success' => true,
            'message' => 'Daftar Lapangan Lunara Sports',
            'data'    => $venues
        ], 200);
    }

    public function getReviews($id)
    {
        $venue = Venue::findOrFail($id);
        $reviews = \App\Models\Review::where('venue_id', $id)
            ->with(['user' => function($q) {
                $q->select('id', 'name', 'avatar');
            }])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar review venue',
            'data'    => $reviews
        ], 200);
    }
}