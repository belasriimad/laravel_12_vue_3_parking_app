<?php

use App\Http\Controllers\Api\v1\PlaceController;
use App\Http\Controllers\Api\v1\ReservationController;
use App\Http\Controllers\Api\v1\UserController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function() {
    Route::get('user', function (Request $request) {
        return [
            'user' => UserResource::make($request->user()),
            'access_token' => $request->bearerToken()
        ];
    });
    Route::post('user/logout', [UserController::class, 'logout']);
    Route::get('places', [PlaceController::class, 'index']);
    Route::post('book/reservation', [ReservationController::class, 'store']);
    Route::put('cancel/{reservation}/reservation', [ReservationController::class, 'cancel']);
    Route::put('start/{reservation}/parking', [ReservationController::class, 'startParking']);
    Route::put('end/{reservation}/parking', [ReservationController::class, 'endParking']);
    Route::post('pay/check', [ReservationController::class, 'paySuccess']);
    Route::post('broadcast/auth', function(Request $request) {
        return Broadcast::auth($request);
    });
});


//user guest routes
Route::post('user/register', [UserController::class, 'store']);
Route::post('user/login', [UserController::class, 'auth']);