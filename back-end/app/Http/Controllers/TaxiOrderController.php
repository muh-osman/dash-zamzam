<?php

namespace App\Http\Controllers;

use App\Models\TaxiOrder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use App\Mail\TaxiOrderCreated;

class TaxiOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        try {
            $orders = TaxiOrder::latest()->get();

            return response()->json([
                'success' => true,
                'message' => 'Taxi orders retrieved successfully',
                'data' => $orders
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve taxi orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'type' => 'required|string|max:255',
                'car_model' => 'required|string|max:255',
                'seats_number' => 'required|integer|min:1|max:50',
                'price' => 'required|numeric|min:0',
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'pickup_location' => 'required|string|max:255',
                'neighborhood' => 'required|string|max:255',
                'pickup_date' => 'nullable|date',
                'status' => 'sometimes|in:pending,confirmed,shipped,delivered,cancelled'
            ]);

            $taxiOrder = TaxiOrder::create($validated);

            // Send email
            try {
                Mail::to('omar.cashif@gmail.com')
                    ->send(new TaxiOrderCreated($taxiOrder));
            } catch (\Exception $mailException) {
                \Log::error('Mail failed: ' . $mailException->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Taxi order created successfully',
                'data' => $taxiOrder
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating the taxi order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function toggleStatus($id): JsonResponse
    {
        try {
            // Find the order
            $order = TaxiOrder::find($id);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            // Toggle status
            $newStatus = $order->status === 'shipped' ? 'pending' : 'shipped';

            // Update the order status
            $order->status = $newStatus;
            $order->save();

            return response()->json([
                'success' => true,
                'message' => 'Order status updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status: ' . $e->getMessage(),
                'debug' => [
                    'error' => $e->getMessage(),
                    'timestamp' => now()->toDateTimeString()
                ]
            ], 500);
        }
    }
}
