<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\DetailOrder;
use App\Models\Order;
use App\Models\Tiket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('event')
            ->latest()
            ->get();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless((int) $order->user_id === (int) Auth::id(), 404);

        $order->load(['detailOrders.tiket', 'event']);

        return view('orders.show', compact('order'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tiket_id' => ['required', 'integer', 'exists:tikets,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $order = DB::transaction(function () use ($data): Order {
                $quantities = [];
                foreach ($data['items'] as $item) {
                    $ticketId = (int) $item['tiket_id'];
                    $quantities[$ticketId] = ($quantities[$ticketId] ?? 0) + (int) $item['jumlah'];
                }

                $tickets = Tiket::query()
                    ->whereIn('id', array_keys($quantities))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $total = 0;
                foreach ($quantities as $ticketId => $quantity) {
                    $ticket = $tickets->get($ticketId);

                    if (! $ticket || (int) $ticket->event_id !== (int) $data['event_id']) {
                        throw new RuntimeException('Tiket yang dipilih tidak sesuai dengan event.');
                    }

                    if ($ticket->stok < $quantity) {
                        throw new RuntimeException("Stok tidak cukup untuk tiket {$ticket->tipe}.");
                    }

                    $total += (float) $ticket->harga * $quantity;
                }

                $order = Order::create([
                    'user_id' => Auth::id(),
                    'event_id' => $data['event_id'],
                    'order_date' => now(),
                    'total_harga' => $total,
                ]);

                foreach ($quantities as $ticketId => $quantity) {
                    $ticket = $tickets->get($ticketId);

                    DetailOrder::create([
                        'order_id' => $order->id,
                        'tiket_id' => $ticket->id,
                        'jumlah' => $quantity,
                        'subtotal_harga' => (float) $ticket->harga * $quantity,
                    ]);

                    $ticket->decrement('stok', $quantity);
                }

                return $order;
            });
        } catch (RuntimeException $exception) {
            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        session()->flash('success', 'Pesanan berhasil dibuat.');

        return response()->json([
            'ok' => true,
            'order_id' => $order->id,
            'redirect' => route('orders.index'),
        ]);
    }
}
