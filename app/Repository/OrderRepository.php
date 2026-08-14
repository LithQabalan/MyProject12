<?php

namespace App\Repository;

use App\Interfaces\OrderInterface;
use App\Models\Order;
use Illuminate\Support\Facades\Storage;

class OrderRepository implements OrderInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}
    public function create(array $data)
    {
        return Order::create($data);
    }
    public function updateStatusToPaid(int $orderId)
    {
        $order = Order::find($orderId);
        if ($order) {
            
            $order->status = 'paid';
            $order->save();
            Storage::disk('public')->delete(str_replace('storage/', '', $order->image_path));
            return $order;
        }
        return null;
    }
    public function updateStatusToFailed(int $orderId)
    {
        $order = Order::find($orderId);
        if ($order) {
            $order->status = 'failed';
            $order->save();
            return $order;
        }
        return null;
    }
    public function getOrderPending(int $orderId)
    {
        return Order::where('id', $orderId)->where('status', 'pending')->paginate(10);
    }
    public function getOrderPaid(int $orderId)
    {
        return Order::where('id', $orderId)->where('status', 'paid')->paginate(10);
    }
    public function getOrderFailed(int $orderId)
    {
        return Order::where('id', $orderId)->where('status', 'failed')->paginate(10);
    }
    public function getOrderById(int $orderId)
    {
        return Order::where('id', $orderId)->first();
    }
  
    

}
