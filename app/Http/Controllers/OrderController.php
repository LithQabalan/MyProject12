<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateOrderRequest;
use App\Repository\OrderRepository;
use App\Services\OrderService;


class OrderController extends Controller
{
    protected  OrderService $orderService;
    protected  OrderRepository $orderR;

    public function __construct(OrderService $orderService, OrderRepository $orderR)
    {
        $this->orderService = $orderService;
        $this->orderR = $orderR;
    }
    public function create(CreateOrderRequest $request)
    {
        try {
            $order = $this->orderService->createOrder($request->course_id);
            return response()->json(['message' => 'Order created successfully', 'order' => $order], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to create order', 'error' => $e->getMessage()], 500);
        }
    }
        public function PaidOrder(int $orderId){
            try {
                $order = $this->orderService->updateStatusToPaid($orderId);
                return response()->json(['message' => 'Order paid successfully', 'order' => $order], 200);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Failed to pay order', 'error' => $e->getMessage()], 500);
            }
        }
        public function FailedOrder(int $orderId){
            try {
                $this->orderService->updateStatusToFailed($orderId);
                return response()->json(['message' => 'Order failed successfully'], 200);
            } catch (\Exception $e) {
                return response()->json(['message' => 'Failed to fail order', 'error' => $e->getMessage()], 500);
            }
        }
    }

