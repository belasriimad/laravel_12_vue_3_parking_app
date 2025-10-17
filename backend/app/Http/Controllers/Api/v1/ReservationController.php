<?php

namespace App\Http\Controllers\Api\v1;

use App\Events\PlaceStatusUpdated;
use Carbon\Carbon;
use Stripe\Stripe;
use App\Models\Place;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Stripe\Checkout\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Resources\PlaceResource;
use App\Models\StripeSession;
use Stripe\Exception\OAuth\InvalidRequestException;

class ReservationController extends Controller
{
    /**
     * Store a reservation
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request):JsonResponse
    {
        //check if the user already has an unpaid reservation
        $unpaidReservation = Reservation::where([
            'user_id' => $request->user()->id,
            'status' => 'finished',
            'paid' => 0
        ])->first();

        //if yes 
        if($unpaidReservation) {
            $stripeUrl = $this->createStripeCheckout($unpaidReservation);
            return response()->json([
                'payment_url' => $stripeUrl,
                'paymentError' => 'You have an unpaid reservation. Please complete the payment to reserve a new place.' 
            ]);
        }

        //check if the user already has a reservation
        $reservationExists = Reservation::where([
            'user_id' => $request->user()->id,
            'status' => 'reserved'
        ])->exists();

        //if yes 
        if($reservationExists) {
            return response()->json([
                'error' => 'You already have a reservation. Please cancel it to reserve a new place.' 
            ]);
        }

        //check if the user already has parked
        $reservationParked = Reservation::where([
            'user_id' => $request->user()->id,
            'status' => 'parked'
        ])->exists();

        if($reservationParked) {
            return response()->json([
                'error' => 'You already have parked. Please end it to reserve a new place.' 
            ]);
        }

        //find the place
        $place = Place::find($request->place_id);

        if(!$place || $place->status !== 'available') {
            return response()->json([
                'error' => 'Place not found or not available.' 
            ]);
        }

        DB::transaction(function() use ($place, $request){ 
            //use transaction to prevent partial create and update 
            $reservation = Reservation::create([
                'user_id' => $request->user()->id,
                'place_id' => $place->id
            ]);

            $reservation->place()->update([
                'status' => 'reserved'
            ]);
        });

        //refresh the place to get the updated status
        $place->refresh();

        broadcast(new PlaceStatusUpdated($place))->toOthers();

        return $this->placeResource($place, "Reservation successfully added.");
    }

    /**
     * Cancel a reservation
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return JsonResponse
     */
    public function cancel(Request $request, Reservation $reservation):JsonResponse
    {
        if($response = $this->ensureUserOwnsReservation($request, $reservation)) {
            return $response;
        }else {
            DB::transaction(function() use ($reservation){ 
                //use transaction to prevent partial create and update 
                $reservation->update([
                    'status' => 'cancelled'
                ]);

                $reservation->place()->update([
                    'status' => 'available'
                ]);
            });

            broadcast(new PlaceStatusUpdated($reservation->place))->toOthers();

            return $this->placeResource($reservation->place, "Reservation successfully cancelled.");
        }
    }

    /**
     * Start parking
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return JsonResponse
     */
    public function startParking(Request $request, Reservation $reservation):JsonResponse
    {
        if($response = $this->ensureUserOwnsReservation($request, $reservation)) {
            return $response;
        }else {
            DB::transaction(function() use ($reservation){ 
                //use transaction to prevent partial create and update 
                $reservation->update([
                    'status' => 'parked',
                    'start_time' => Carbon::now()
                ]);

                $reservation->place()->update([
                    'status' => 'occupied'
                ]);
            });

            broadcast(new PlaceStatusUpdated($reservation->place))->toOthers();

            return $this->placeResource($reservation->place, "Parking started.");
        }
    }

    /**
     * End the parking
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return JsonResponse
     */
    public function endParking(Request $request, Reservation $reservation):JsonResponse
    {
        if($response = $this->ensureUserOwnsReservation($request, $reservation)) {
            return $response;
        }else {
            DB::transaction(function() use ($reservation){ 
                //use transaction to prevent partial create and update 
                $reservation->update([
                    'status' => 'finished',
                    'end_time' => Carbon::now()
                ]);

                $reservation->place()->update([
                    'status' => 'available'
                ]);
            });
            $hours = ceil($reservation->start_time->diffInMinutes($reservation->end_time) / 60);
            $place = $reservation->place;
            $sector = $place->sector;
            $pricePerHour = $sector->price;
            $amount = $hours * $pricePerHour;

            $reservation->update([
                'amount' => $amount
            ]);

            broadcast(new PlaceStatusUpdated($reservation->place))->toOthers();

            return $this->placeResource($reservation->place, "Parking ended the amount to pay is $amount dollars for $hours hour(s).");
        }
    }

    /**
     * Check if user owns the reservation
     *
     * @param Request $request
     * @param Reservation $reservation
     * @return JsonResponse|null
     */
    private function ensureUserOwnsReservation(Request $request, Reservation $reservation):?JsonResponse
    {
        if($reservation->user_id !== $request->user()->id) {
            return response()->json([
                'error' => 'Reservation not found.' 
            ]);
        }
        return null;
    }

    /**
     * Return the place and the message
     *
     * @param Place $place
     * @param string $message
     * @return JsonResponse
     */
    private function placeResource(Place $place, string $message):JsonResponse
    {
        return response()->json([
            'place' => PlaceResource::make($place->load('sector', 'reservations')),
            'message' => $message
        ]);
    }

    /**
     * Pay the reservations
     *
     * @param Reservation $reservation
     * @return string
     */
    private function createStripeCheckout(Reservation $reservation):string 
    {
        Stripe::setApiKey(env('STRIPE_KEY'));

        $checkout_session = Session::create([
            'line_items' => [[
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => 'Reservation place #'.$reservation->place->place_number
                    ],
                    'unit_amount' => (int) $reservation->amount * 100
                ],
                'quantity' => 1
            ]],
            'mode' => 'payment',
            'success_url' => 'http://localhost:5173/pay/success/?session_id={CHECKOUT_SESSION_ID}&reservation='.$reservation->id
        ]);
        return $checkout_session->url;
    }

    /**
     * Check if the payment is done
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function paySuccess(Request $request):JsonResponse
    {
        Stripe::setApiKey(env('STRIPE_KEY'));
        $sessionId = $request->session_id;
        $unpaidReservation = Reservation::where([
            'id' => $request->reservation_id,
            'user_id' => $request->user()->id,
        ])->first();

        //if no unpaid reservation found
        if(!$unpaidReservation) {
            return response()->json([
                'error' => 'Reservation not found.' 
            ]);
        }

        //if no session id
        if(!$sessionId) {
            return response()->json([
                'error' => 'Payment not done successfully try again later.' 
            ]);
        }

        //check if session id is already used
        if(StripeSession::where('stripe_id', $sessionId)->exists()) {
            return response()->json([
                'error' => 'This session id has already been used.' 
            ]);
        }

        try {
            Session::retrieve($sessionId);
            //store the session id
            StripeSession::create([
                'stripe_id' => $sessionId
            ]);
            $unpaidReservation->paid = 1;
            $unpaidReservation->save();
            return response()->json([
                'message' => 'Payment is done successfully.' 
            ]);
        } catch (InvalidRequestException $e) {
            return response()->json([
                'error' => $e->getMessage()
            ]);
        }
    }
}
