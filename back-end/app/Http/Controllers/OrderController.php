<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderCreatedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;


class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index(Request $request): JsonResponse
    {
        try {
            // Get sorting parameters
            $sortBy = $request->get('sort_by', 'created_at');
            $sortOrder = $request->get('sort_order', 'desc');

            // Get filter parameters
            $status = $request->get('status');
            $search = $request->get('search');

            // Build query
            $query = Order::query();

            // Apply status filter
            if ($status && $status !== 'all') {
                $query->where('status', $status);
            }

            // Apply search filter
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhere('client_name', 'like', "%{$search}%")
                        ->orWhere('client_phone', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            }

            // Apply sorting
            $allowedSortColumns = ['created_at', 'total_amount', 'client_name', 'order_number'];
            $sortBy = in_array($sortBy, $allowedSortColumns) ? $sortBy : 'created_at';
            $sortOrder = $sortOrder === 'asc' ? 'asc' : 'desc';

            $query->orderBy($sortBy, $sortOrder);

            // Get all results without pagination
            $orders = $query->get();

            return response()->json([
                'success' => true,
                'data' => $orders,
                'meta' => [
                    'total' => $orders->count(),
                    'filters' => [
                        'sort_by' => $sortBy,
                        'sort_order' => $sortOrder,
                        'status' => $status,
                        'search' => $search,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch orders: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        Log::debug('=== ORDER STORE METHOD STARTED ===');
        Log::debug('Incoming request data:', $request->all());
        Log::debug('Request headers:', $request->headers->all());

        // Validate the incoming request data
        try {
            Log::debug('Starting validation...');
            $validated = $request->validate([
                'order_number' => 'required|string|unique:orders,order_number',
                'client_name' => 'required|string|max:255',
                'client_phone' => 'required|string|max:20',
                'payment_method' => 'required|string|max:255',
                'city' => 'required|string|max:255',
                'address' => 'required|string',
                'subtotal' => 'required|numeric|min:0',
                'delivery_fee' => 'required|numeric|min:0',
                'total_amount' => 'required|numeric|min:0',
                'items' => 'required|array|min:1',
                'items.*.product_name' => 'required|string|max:255',
                'items.*.unit_price' => 'required|numeric|min:0',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.total_price' => 'required|numeric|min:0',
                'items.*.product_ref_id' => 'nullable', // Allow any type, we'll handle conversion
            ]);
            Log::debug('Validation passed successfully');
            Log::debug('Validated data:', $validated);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed:', [
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }

        // Convert product_ref_id to string if it's numeric
        Log::debug('Converting product_ref_id values to string...');
        foreach ($validated['items'] as &$item) {
            if (isset($item['product_ref_id']) && is_numeric($item['product_ref_id'])) {
                Log::debug('Converting product_ref_id from number to string:', [
                    'from' => $item['product_ref_id'],
                    'to' => (string) $item['product_ref_id']
                ]);
                $item['product_ref_id'] = (string) $item['product_ref_id'];
            } elseif (isset($item['product_ref_id']) && $item['product_ref_id'] === null) {
                // If it's null, set it to null explicitly
                $item['product_ref_id'] = null;
            }
        }
        unset($item); // Unset reference

        Log::debug('Data after product_ref_id conversion:', $validated);

        // Start database transaction for better debugging
        DB::beginTransaction();

        try {
            Log::debug('Starting order creation...');

            // Check if order number already exists
            $existingOrder = Order::where('order_number', $validated['order_number'])->first();
            if ($existingOrder) {
                Log::warning('Order number already exists:', [
                    'order_number' => $validated['order_number'],
                    'existing_order_id' => $existingOrder->id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Order number already exists'
                ], 409);
            }

            // Create the order
            Log::debug('Creating order in database...');
            $order = Order::create($validated);
            Log::debug('Order created successfully:', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'client_name' => $order->client_name,
                'total_amount' => $order->total_amount
            ]);

            // Verify the order was saved to database
            $savedOrder = Order::find($order->id);
            if (!$savedOrder) {
                Log::error('Order creation failed - order not found after creation');
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Order creation failed - database error'
                ], 500);
            }

            Log::debug('Order verified in database:', [
                'order_id' => $savedOrder->id,
                'created_at' => $savedOrder->created_at,
                'items_count' => count($savedOrder->items)
            ]);

            DB::commit();
            Log::debug('Database transaction committed');

            // Email notification section
            Log::debug('Starting email notification process...');
            $recipients = ['omar.cashif@gmail.com'];
            // $recipients = ['song415400@gmail.com']; // For testing

            Log::debug('Email recipients:', $recipients);

            // Prepare the data to pass to the notification
            $notificationData = array_merge($order->toArray(), [
                'order_details' => $this->formatOrderDetailsForEmail($order),
            ]);

            Log::debug('Notification data prepared:', [
                'order_number' => $notificationData['order_number'],
                'client_name' => $notificationData['client_name'],
                'items_count' => count($notificationData['items']),
                'total_amount' => $notificationData['total_amount']
            ]);

            try {
                Log::debug('Attempting to send email notification...');

                // Test email configuration
                Log::debug('Email configuration check:', [
                    'mail_driver' => config('mail.default'),
                    'mail_host' => config('mail.mailers.smtp.host'),
                    'mail_port' => config('mail.mailers.smtp.port'),
                    'mail_from' => config('mail.from.address'),
                ]);

                // Send notification
                Notification::route('mail', $recipients)
                    ->notify(new OrderCreatedNotification($notificationData));

                Log::info('Order email notification sent successfully', [
                    'order_number' => $order->order_number,
                    'recipients' => $recipients,
                    'sent_at' => now()->toDateTimeString()
                ]);
            } catch (\Exception $e) {
                Log::error('Order email notification failed:', [
                    'order_number' => $order->order_number,
                    'error_message' => $e->getMessage(),
                    'error_file' => $e->getFile(),
                    'error_line' => $e->getLine(),
                    'error_trace' => $e->getTraceAsString()
                ]);

                // Continue even if email fails - order is already created
                Log::debug('Continuing with order creation despite email failure');
            }

            Log::debug('=== ORDER STORE METHOD COMPLETED SUCCESSFULLY ===');

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'order_number' => $order->order_number,
                'order_id' => $order->id,
                'debug' => [
                    'order_created' => true,
                    'email_sent' => !isset($e), // true if no exception occurred
                    'timestamp' => now()->toDateTimeString()
                ]
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to create order:', [
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'error_trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
                'validated_data' => $validated ?? null
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create order: ' . $e->getMessage(),
                'debug' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'timestamp' => now()->toDateTimeString()
                ]
            ], 500);
        }
    }

    /**
     * Format order details for email notification
     */
    private function formatOrderDetailsForEmail(Order $order): array
    {
        Log::debug('Formatting order details for email:', [
            'order_id' => $order->id,
            'items_count' => count($order->items)
        ]);

        $formatted = [
            'order_number' => $order->order_number,
            'client_name' => $order->client_name,
            'client_phone' => $order->client_phone,
            'payment_method' => $order->payment_method,
            'city' => $order->city,
            'address' => $order->address,
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'total_amount' => $order->total_amount,
            'status' => $order->status,
            'order_date' => $order->created_at->format('Y-m-d H:i:s'),
            'items' => $order->items,
        ];

        Log::debug('Formatted order details:', [
            'order_number' => $formatted['order_number'],
            'items_count' => count($formatted['items']),
            'total_amount' => $formatted['total_amount']
        ]);

        return $formatted;
    }

    /**
     * Test method to check email configuration
     */
    public function testEmail(Request $request): JsonResponse
    {
        Log::debug('=== EMAIL CONFIGURATION TEST ===');

        try {
            // Test 1: Basic email
            Log::debug('TEST 1: Testing basic email...');
            \Mail::raw('Test email from Zam Zam application', function ($message) {
                $message->to('song415400@gmail.com')
                    ->subject('Test Email from Zam Zam - Basic');
            });
            Log::info('✓ Basic test email sent successfully');

            // Test 2: Notification with simple data
            Log::debug('TEST 2: Testing notification with simple data...');
            $simpleTestData = [
                'order_number' => 'TEST-' . time(),
                'client_name' => 'Test Client',
                'client_phone' => '0512345678',
                'payment_method' => 'الدفع عند الاستلام (كاش)',
                'city' => 'الرياض',
                'address' => 'عنوان تجريبي',
                'subtotal' => 100,
                'delivery_fee' => 25,
                'total_amount' => 125,
                'status' => 'pending',
                'created_at' => now()->format('Y-m-d H:i:s'),
                'items' => [
                    [
                        'product_name' => 'منتج تجريبي',
                        'unit_price' => 50,
                        'quantity' => 2,
                        'total_price' => 100,
                    ]
                ]
            ];

            Notification::route('mail', 'song415400@gmail.com')
                ->notify(new OrderCreatedNotification($simpleTestData));

            Log::info('✓ Notification test email sent successfully');

            // Test 3: Try direct mail with HTML
            Log::debug('TEST 3: Testing direct HTML email...');
            \Mail::send([], [], function ($message) {
                $message->to('song415400@gmail.com')
                    ->subject('Test HTML Email from Zam Zam')
                    ->html('<h1>Test HTML Email</h1><p>This is a test HTML email from Zam Zam application.</p>');
            });
            Log::info('✓ HTML test email sent successfully');

            return response()->json([
                'success' => true,
                'message' => 'All test emails sent successfully - check your inbox and spam folder'
            ]);
        } catch (\Exception $e) {
            Log::error('Email test failed:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Email test failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle order status between 'pending' and 'shipped'
     *
     * @param int $id The order ID
     * @return JsonResponse
     */
    public function toggleStatus($id): JsonResponse
    {
        try {
            // Find the order
            $order = Order::find($id);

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
