<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\EventListing;
use App\Models\EventTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class EventsController extends Controller
{
    public function index(Request $request)
    {
        $query = EventListing::query()
            ->where('status', 'active');

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                                $q->where('title', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Category
        if ($category = $request->input('category')) {
            $query->where('category_id', $category);
        }

        // Date range
        if ($from = $request->input('from_date')) {
            $query->where('starts_at', '>=', $from);
        }
        if ($to = $request->input('to_date')) {
            $query->where('ends_at', '<=', $to);
        }

        // Location filter
        if (($lat = $request->input('lat')) && ($lng = $request->input('lng'))) {
            $radius = $request->input('radius', 10);
            $query->whereRaw(
                "ST_DWithin(venue_coordinates::geography, ST_MakePoint(?, ?)::geography, ?)",
                [$lng, $lat, $radius * 1000]
            );
        }

        // Price filter
        if ($request->input('free_only')) {
            $query->where('price_starts_from', 0);
        }

        // Sort
        $sort = $request->input('sort', 'date');
        match($sort) {
            'date' => $query->orderBy('starts_at', 'asc'),
            'popular' => $query->orderBy('reviews_count', 'desc'),
            default => $query->latest(),
        };

        $events = $query->paginate(20);

        return response()->json($events);
    }

    public function show(string $id)
    {
        $event = EventListing::with([
            'organizer.profile',
            'category',
            'venue',
            'ticketTypes',
            'reviews.customer',
        ])->findOrFail($id);

        return response()->json($event);
    }

    public function buyTicket(Request $request, string $id)
    {
        $event = EventListing::findOrFail($id);

        $validated = $request->validate([
            'ticket_type_id' => 'required|exists:event_ticket_types,id',
            'quantity' => 'required|integer|min:1|max:10',
            'attendee_details' => 'nullable|array',
        ]);

        $ticketType = $event->ticketTypes()->findOrFail($validated['ticket_type_id']);

        return DB::transaction(function () use ($event, $ticketType, $validated, $request) {
            // Lock the ticket type row to prevent race conditions
            $ticketType = $ticketType->lockForUpdate()->fresh();

            // Check availability
            if ($ticketType->tickets_sold + $validated['quantity'] > $ticketType->quantity_available) {
                return response()->json(['message' => 'Not enough tickets available'], 400);
            }

            $totalPrice = $ticketType->price * $validated['quantity'];
        
            // Platform commission (8%)
            $commissionRate = config('business.events_commission_rate', 8);
            $platformFee = $totalPrice * ($commissionRate / 100);
            $organizerEarnings = $totalPrice - $platformFee;

            // Create tickets
            $tickets = [];
            for ($i = 0; $i < $validated['quantity']; $i++) {
                $tickets[] = EventTicket::create([
                    'ticket_number' => 'TKT-' . strtoupper(Str::random(12)),
                    'event_listing_id' => $event->id,
                    'ticket_type_id' => $ticketType->id,
                    'customer_id' => $request->user()->id,
                    'organizer_id' => $event->organizer_id,
                    'price' => $ticketType->price,
                    'qr_code' => Str::uuid(),
                    'status' => 'active',
                    'attendee_name' => $validated['attendee_details'][$i]['name'] ?? $request->user()->name,
                    'attendee_email' => $validated['attendee_details'][$i]['email'] ?? $request->user()->email,
                ]);
            }

            // Update sold count atomically
            $ticketType->increment('tickets_sold', $validated['quantity']);
            $event->increment('tickets_sold', $validated['quantity']);

            return response()->json([
                'tickets' => $tickets,
                'total_price' => $totalPrice,
            ], 201);
        });
    }

    public function myTickets(Request $request)
    {
        $tickets = EventTicket::where('customer_id', $request->user()->id)
            ->with(['eventListing', 'ticketType'])
            ->latest()
            ->paginate(20);

        return response()->json($tickets);
    }
}
