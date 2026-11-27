<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservationController extends Controller
{
    public const MAX_ACTIVE_RESERVATIONS_PER_USER = 3;
    public const SAFETY_STOCK = 2;

    /**
     * Display a listing of item reservations and active user quota metadata.
     */
    public function index(Request $request): JsonResponse
    {
        $reservations = ItemReservation::with([
            'item:id,name,sku,stock',
            'user:id,name,email',
        ])
            ->latest()
            ->get();

        $activeUserReservations = ItemReservation::where('user_id', $request->user()->id)
            ->where('status', ItemReservation::STATUS_ACTIVE)
            ->count();

        return response()->json([
            'message' => 'Daftar reservasi barang berhasil diambil.',
            'data' => $reservations,
            'meta' => [
                'active_user_reservations' => $activeUserReservations,
                'max_user_reservations' => self::MAX_ACTIVE_RESERVATIONS_PER_USER,
            ],
        ], 200);
    }

    /**
     * Store a newly created stock reservation enforcing user quota and safety stock.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use ($validated, $user) {
            $item = Item::whereKey($validated['item_id'])
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return response()->json([
                    'message' => 'Data barang tidak ditemukan.',
                ], 404);
            }

            $activeUserCount = ItemReservation::where('user_id', $user->id)
                ->where('status', ItemReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->count();

            if ($activeUserCount >= self::MAX_ACTIVE_RESERVATIONS_PER_USER) {
                throw ValidationException::withMessages([
                    'user' => ['Batas maksimal 3 reservasi aktif per user telah tercapai.'],
                ]);
            }

            $activeReservedQuantity = (int) ItemReservation::where('item_id', $item->id)
                ->where('status', ItemReservation::STATUS_ACTIVE)
                ->lockForUpdate()
                ->sum('quantity');

            $maxReservable = max(0, $item->stock - self::SAFETY_STOCK);

            if (($activeReservedQuantity + $validated['quantity']) > $maxReservable) {
                $remainingAvailable = max(0, $maxReservable - $activeReservedQuantity);

                throw ValidationException::withMessages([
                    'quantity' => [
                        "Jumlah melebihi stok yang dapat direservasi (maksimal tersedia {$remainingAvailable} unit setelah menyisakan safety stock " . self::SAFETY_STOCK . ' unit).',
                    ],
                ]);
            }

            $reservation = ItemReservation::create([
                'reservation_code' => $this->generateUniqueCode(),
                'item_id' => $item->id,
                'user_id' => $user->id,
                'quantity' => $validated['quantity'],
                'status' => ItemReservation::STATUS_ACTIVE,
                'note' => $validated['note'] ?? null,
            ]);

            $reservation->refresh()->load([
                'item:id,name,sku,stock',
                'user:id,name,email',
            ]);

            Log::info('Reservasi stok barang baru berhasil dibuat', [
                'user_id' => $user->id,
                'action' => 'create_item_reservation',
                'reservation_id' => $reservation->id,
                'reservation_code' => $reservation->reservation_code,
                'item_id' => $item->id,
                'quantity' => $reservation->quantity,
            ]);

            return response()->json([
                'message' => 'Reservasi stok barang berhasil dibuat.',
                'data' => $reservation,
            ], 201);
        });

        return $result;
    }

    /**
     * Release an active reservation owned by the authenticated user.
     */
    public function release(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        return DB::transaction(function () use ($user, $id) {
            $reservation = ItemReservation::whereKey($id)
                ->lockForUpdate()
                ->first();

            if (! $reservation) {
                return response()->json([
                    'message' => 'Data reservasi tidak ditemukan.',
                ], 404);
            }

            if ((int) $reservation->user_id !== (int) $user->id) {
                return response()->json([
                    'message' => 'Anda tidak memiliki izin untuk melepas reservasi ini.',
                ], 403);
            }

            if ($reservation->status !== ItemReservation::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'status' => ['Reservasi ini sudah dilepas sebelumnya.'],
                ]);
            }

            $reservation->update([
                'status' => ItemReservation::STATUS_RELEASED,
                'released_at' => now(),
            ]);

            $reservation->load([
                'item:id,name,sku,stock',
                'user:id,name,email',
            ]);

            Log::info('Reservasi stok barang berhasil dilepas', [
                'user_id' => $user->id,
                'action' => 'release_item_reservation',
                'reservation_id' => $reservation->id,
                'reservation_code' => $reservation->reservation_code,
            ]);

            return response()->json([
                'message' => 'Reservasi stok barang berhasil dilepas.',
                'data' => $reservation,
            ], 200);
        });
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'RSV-' . strtoupper(Str::random(8));
        } while (ItemReservation::where('reservation_code', $code)->exists());

        return $code;
    }
}
