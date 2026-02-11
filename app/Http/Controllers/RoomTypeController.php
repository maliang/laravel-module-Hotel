<?php

namespace Modules\Hotel\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Hotel\Models\Hotel;
use Modules\Hotel\Models\RoomType;

class RoomTypeController extends Controller
{
    public function index(string $slug)
    {
        $hotel = Hotel::where('slug', $slug)->active()->firstOrFail();

        $roomTypes = $hotel->roomTypes()
            ->active()
            ->ordered()
            ->get();

        return view('hotel::rooms.index', compact('hotel', 'roomTypes'));
    }

    public function show(string $slug, string $roomSlug)
    {
        $hotel = Hotel::where('slug', $slug)->active()->firstOrFail();

        $roomType = $hotel->roomTypes()
            ->where('slug', $roomSlug)
            ->active()
            ->firstOrFail();

        return view('hotel::rooms.show', compact('hotel', 'roomType'));
    }
}
