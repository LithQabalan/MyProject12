<?php

namespace App\Repository;

use App\Interfaces\OrderItemInterface;
use App\Models\OrderItem;

class OrderItemRepository implements OrderItemInterface
{
   
    public function __construct()
    {
    
    }
    public function create(array $data)
    {
        return OrderItem::create($data);
    }
}
