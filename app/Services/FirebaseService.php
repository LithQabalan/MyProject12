<?php

namespace App\Services;

use Kreait\Firebase\Factory;


class FirebaseService
{
    protected $firestore;

    public function __construct()
    {
        $factory = (new Factory)
            ->withServiceAccount(storage_path('firebase/firebase.json'));

        $this->firestore = $factory->createFirestore();
    }

    public function db()
    {
        return $this->firestore->database();
    }
}