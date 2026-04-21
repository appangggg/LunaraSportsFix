<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query();
        
        if ($request->has('venue_id')) {
            $query->where('venue_id', $request->venue_id);
        }

        $products = $query->get();
        
        return response()->json([
            'success' => true,
            'message' => 'Katalog Produk Lunara Store',
            'data'    => $products
        ], 200);
    }
}