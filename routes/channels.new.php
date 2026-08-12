<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('video.{videoId}', function ($user, $videoId) {
    return true; // Allow all authenticated users to listen to video comments
});
