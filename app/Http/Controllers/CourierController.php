<?php

namespace App\Http\Controllers;

use App\Models\CourierProfile;
use App\Models\Delivery;
use Illuminate\Http\Request;
use App\Models\CourierLocation;

class CourierController extends Controller
{
    public function index()
    {
        $profile = CourierProfile::where('user_id', auth()->id())
            ->firstOrFail();
    
        $deliveries = Delivery::where('courier_id', auth()->id());
    
        $completedDeliveries = (clone $deliveries)
            ->whereNotNull('delivered_at')
            ->count();
    
        $todayDeliveries = (clone $deliveries)
            ->whereDate('delivered_at', today())
            ->count();
    
        $activeDelivery = (clone $deliveries)
            ->whereNull('delivered_at')
            ->whereNotNull('assigned_at')
            ->with('order')
            ->first();
    
        return view('courier.dashboard', compact(
            'profile',
            'completedDeliveries',
            'todayDeliveries',
            'activeDelivery'
        ));
    }


    public function toggleAvailability()
    {
        $profile = CourierProfile::where('user_id', auth()->id())
            ->firstOrFail();
    
        // Prevent going Offline during an active delivery
        if ($profile->is_available) {
            $hasActiveDelivery = Delivery::where('courier_id', auth()->id())
                ->whereNotNull('assigned_at')
                ->whereNull('delivered_at')
                ->exists();
    
            if ($hasActiveDelivery) {
                return back()->with(
                    'error',
                    'You cannot go Offline while you have an active delivery.'
                );
            }
        }
    
        $profile->is_available = ! $profile->is_available;
        $profile->save();
    
        return back()->with(
            'success',
            $profile->is_available
                ? 'You are now Online.'
                : 'You are now Offline.'
        );
    }

    public function profile()
    {
        $user = auth()->user();

        $profile = $user->courierProfile;

        return view('courier.profile', compact(
            'user',
            'profile'
        ));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'vehicle_type' => ['required', 'string', 'max:50'],
        ]);

        $profile = CourierProfile::where('user_id', auth()->id())
            ->firstOrFail();

        $profile->update($validated);

        return back()->with(
            'success',
            'Your profile has been updated successfully.'
        );
    }

    public function activeDelivery()
    {
        $activeDelivery = Delivery::where('courier_id', auth()->id())
            ->whereNotNull('assigned_at')
            ->whereNull('delivered_at')
            ->with('order')
            ->first();

        return view('courier.active-delivery', compact('activeDelivery'));
    }

    public function deliveryHistory()
    {
        $deliveries = Delivery::where('courier_id', auth()->id())
            ->whereNotNull('delivered_at')
            ->with('order')
            ->latest('delivered_at')
            ->paginate(10);

        return view('courier.delivery-history', compact('deliveries'));
    }

    public function updateLocation(Request $request)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $profile = CourierProfile::where('user_id', auth()->id())
            ->where('approval_status', 'approved')
            ->firstOrFail();

        CourierLocation::create([
            'courier_id' => auth()->id(),
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'recorded_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully.',
        ]);
    }
        
}