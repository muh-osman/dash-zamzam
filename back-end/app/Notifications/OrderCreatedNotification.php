<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class OrderCreatedNotification extends Notification // Remove ShouldQueue for now
{
    // Remove Queueable for now
    protected $orderData;

    public function __construct(array $orderData)
    {
        $this->orderData = $orderData;
        Log::debug('OrderCreatedNotification constructed:', [
            'order_number' => $orderData['order_number'] ?? 'unknown',
            'data_keys' => array_keys($orderData)
        ]);
    }

    public function via(object $notifiable): array
    {
        Log::debug('OrderCreatedNotification via method called');
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        Log::debug('OrderCreatedNotification toMail method called', [
            'order_number' => $this->orderData['order_number'] ?? 'unknown'
        ]);

        $order = $this->orderData;

        try {
            $mailMessage = (new MailMessage)
                ->subject('طلب جديد - ماء زمزم - Order #' . ($order['order_number'] ?? 'UNKNOWN'))
                ->greeting('طلب جديد - ماء زمزم')
                ->line('**معلومات العميل**')
                ->line('-------------------')
                ->line('**الاسم:** ' . ($order['client_name'] ?? 'N/A'))
                ->line('**الهاتف:** ' . ($order['client_phone'] ?? 'N/A'))
                ->line('**طريقة الدفع:** ' . ($order['payment_method'] ?? 'N/A'))
                ->line('**المدينة:** ' . ($order['city'] ?? 'N/A'))
                ->line('**العنوان:** ' . ($order['address'] ?? 'N/A'))
                ->line('');

            // Add products section
            $mailMessage->line('**المنتجات المطلوبة**')
                ->line('-------------------');

            $items = $order['items'] ?? [];
            Log::debug('Processing items for email:', ['items_count' => count($items)]);

            foreach ($items as $index => $item) {
                $mailMessage->line('**' . ($index + 1) . '. ' . ($item['product_name'] ?? 'Unknown Product') . '**')
                    ->line('   السعر: ' . ($item['unit_price'] ?? 0) . ' ريال')
                    ->line('   الكمية: ' . ($item['quantity'] ?? 0))
                    ->line('   المجموع: ' . ($item['total_price'] ?? 0) . ' ريال')
                    ->line('   -------------------');
            }

            $mailMessage->line('')
                ->line('**ملخص الطلب**')
                ->line('-------------------')
                ->line('المجموع الجزئي: ' . ($order['subtotal'] ?? 0) . ' ريال')
                ->line('رسوم التوصيل: ' . ($order['delivery_fee'] ?? 0) . ' ريال')
                ->line('**الإجمالي النهائي: ' . ($order['total_amount'] ?? 0) . ' ريال**')
                ->line('')
                ->line('**معلومات الطلب**')
                ->line('-------------------')
                ->line('رقم الطلب: ' . ($order['order_number'] ?? 'N/A'))
                // ->line('حالة الطلب: ' . $this->getStatusText($order['status'] ?? 'pending'))
                // ->line('تاريخ الطلب: ' . ($order['created_at'] ?? now()->format('Y-m-d H:i:s')))
                ->line('')
                // ->line('شكراً لاستخدامكم خدمتنا')
                ->salutation('مع التحية، فريق ماء زمزم');

            Log::debug('Mail message created successfully');

            return $mailMessage;
        } catch (\Exception $e) {
            Log::error('Error creating mail message:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Fallback simple email
            return (new MailMessage)
                ->subject('New Order - ' . ($order['order_number'] ?? 'UNKNOWN'))
                ->line('A new order has been created.')
                ->line('Order Number: ' . ($order['order_number'] ?? 'N/A'))
                ->line('Client: ' . ($order['client_name'] ?? 'N/A'))
                ->line('Total: ' . ($order['total_amount'] ?? 0) . ' SAR');
        }
    }

    private function getStatusText(string $status): string
    {
        $statuses = [
            'pending' => 'قيد الانتظار',
            'confirmed' => 'تم التأكيد',
            'shipped' => 'قيد الشحن',
            'delivered' => 'تم التوصيل',
            'cancelled' => 'ملغي',
        ];

        return $statuses[$status] ?? $status;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_number' => $this->orderData['order_number'] ?? 'unknown',
            'client_name' => $this->orderData['client_name'] ?? 'unknown',
            'total_amount' => $this->orderData['total_amount'] ?? 0,
        ];
    }
}
