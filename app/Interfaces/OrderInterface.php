<?php

namespace App\Interfaces;

interface OrderInterface
{
  public function create(array $data);
  public function updateStatusToPaid(int $orderId);
  public function updateStatusToFailed(int $orderId);
   
  public function getOrderPending(int $orderId);
  public function getOrderPaid(int $orderId);
  public function getOrderFailed(int $orderId);
  public function getOrderById(int $orderId);
  }
