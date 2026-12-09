@extends('layouts.app')

@section('title', 'Checkout')

@section('content')

<div class="checkout-page">

    <h1>Checkout</h1>

    <div class="checkout-layout">

        {{-- Order Summary --}}
        <div class="checkout-summary">
            <h2>Your Order</h2>

            @foreach($cart->items as $item)
                @if($item->food)
                    @php
                        $food = $item->food;
                        $price = $food->discount_price ?? $food->price;
                    @endphp

                    <div class="checkout-item">
                        <div>
                            <h3>{{ $food->name }}</h3>
                            <p>Quantity: {{ $item->quantity }}</p>
                        </div>

                        <span>
                            {{ number_format($price * $item->quantity, 2) }} AMD
                        </span>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Delivery Details --}}
        <div class="checkout-delivery">

            <h2>Delivery Address</h2>

            <form action="{{ route('customer.orders.store') }}"
                  method="POST"
                  id="checkout-form">

                @csrf

                <label for="phone">Phone number</label>
                <input
                    type="tel"
                    name="phone"
                    id="phone"
                    value="{{ old('phone') }}"
                    required
                >

                <h3>Select delivery location</h3>

                <div id="checkout-map"
                     style="height: 350px; width: 100%; margin-bottom: 15px;">
                </div>

                <label for="full_address">Delivery address</label>
                <input
                    type="text"
                    name="full_address"
                    id="full_address"
                    value="{{ old('full_address') }}"
                    required
                    readonly
                    placeholder="Select a location on the map"
                >

                <label for="apartment">Apartment</label>
                <input
                    type="text"
                    name="apartment"
                    id="apartment"
                    value="{{ old('apartment') }}"
                >

                <label for="entrance">Entrance</label>
                <input
                    type="text"
                    name="entrance"
                    id="entrance"
                    value="{{ old('entrance') }}"
                >

                <label for="floor">Floor</label>
                <input
                    type="text"
                    name="floor"
                    id="floor"
                    value="{{ old('floor') }}"
                >

                <label for="delivery_notes">Delivery notes</label>
                <textarea
                    name="delivery_notes"
                    id="delivery_notes"
                >{{ old('delivery_notes') }}</textarea>

                <input type="hidden"
                       name="latitude"
                       id="latitude">

                <input type="hidden"
                       name="longitude"
                       id="longitude">

                <button type="submit">
                    Continue to payment
                </button>

            </form>

        </div>

    </div>

</div>

{{-- Leaflet --}}
<link
    rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
/>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const map = L.map('checkout-map').setView(
        [40.1792, 44.4991],
        13
    );

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let marker = null;

    const addressInput = document.getElementById('full_address');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');

    map.on('click', async function (event) {

        const lat = event.latlng.lat;
        const lng = event.latlng.lng;

        if (marker) {
            map.removeLayer(marker);
        }

        marker = L.marker([lat, lng]).addTo(map);

        latitudeInput.value = lat;
        longitudeInput.value = lng;

        addressInput.value = 'Loading address...';

        try {
            const response = await fetch(
                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`
            );

            if (!response.ok) {
                throw new Error('Address lookup failed.');
            }

            const data = await response.json();

            addressInput.value = data.display_name || '';

            if (!data.display_name) {
                addressInput.value = '';
                alert('Address was not found. Please select another location.');
            }

        } catch (error) {
            addressInput.value = '';
            alert('Could not retrieve the address. Please try again.');
        }
    });

});
</script>

@endsection
