<?php

namespace Modules\Hotel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Hotel\Models\Hotel;

class HotelController extends Controller
{
    public function index()
    {
        $hotels = Hotel::active()
            ->ordered()
            ->with(['roomTypes' => fn($q) => $q->active()->ordered()])
            ->paginate(12);

        $recommendHotels = Hotel::active()
            ->recommend()
            ->ordered()
            ->limit(6)
            ->get();

        return view('hotel::index', compact('hotels', 'recommendHotels'));
    }

    public function list(Request $request)
    {
        $query = Hotel::active()->ordered();

        if ($request->filled('city')) {
            $query->byCity($request->input('city'));
        }

        if ($request->filled('star_rating')) {
            $query->where('star_rating', $request->input('star_rating'));
        }

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('address', 'like', "%{$request->input('keyword')}%");
            });
        }

        if ($request->filled('min_price')) {
            $query->where('min_price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('min_price', '<=', $request->input('max_price'));
        }

        $hotels = $query->paginate(12);

        return view('hotel::list', compact('hotels'));
    }

    public function show(string $slug)
    {
        $hotel = Hotel::where('slug', $slug)
            ->active()
            ->with(['roomTypes' => fn($q) => $q->active()->ordered()])
            ->firstOrFail();

        return view('hotel::show', compact('hotel'));
    }
}
