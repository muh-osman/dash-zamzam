<h2>New Taxi Order</h2>

<p><strong>Name:</strong> {{ $order->name }}</p>
<p><strong>Phone:</strong> {{ $order->phone }}</p>
<p><strong>Car Model:</strong> {{ $order->car_model }}</p>
<p><strong>Seats:</strong> {{ $order->seats_number }}</p>
<p><strong>Pickup Location:</strong> {{ $order->pickup_location }}</p>
<p><strong>Neighborhood:</strong> {{ $order->neighborhood ?? 'N/A' }}</p>
<p><strong>Pickup Date:</strong> {{ $order->pickup_date?->format('Y-m-d') ?? 'N/A' }}</p>
<p><strong>Price:</strong> ريال {{ $order->price }}</p>
