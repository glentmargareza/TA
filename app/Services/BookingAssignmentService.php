<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Driver;
use App\Models\Jeep;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingAssignmentService
{
    /**
     * Otomatis alokasikan Driver dan Armada Jeep untuk booking yang telah terbayar (DP atau Lunas).
     * Menerapkan prinsip rotasi adil paguyuban:
     * - Driver aktif yang memiliki jumlah penugasan terendah.
     * - Armada Jeep yang berstatus READY dan memiliki riwayat tugas terendah/seimbang.
     *
     * @param  bool  $force  Jika true, timpa penugasan sebelumnya
     */
    public static function autoAssign(Booking $booking, bool $force = false): ?BookingAssignment
    {
        $requiredJeeps = max(1, (int) $booking->jeep_quantity);

        return DB::transaction(function () use ($booking, $requiredJeeps, $force) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->first();
            if (! $lockedBooking || in_array($lockedBooking->booking_status, ['CANCELLED', 'EXPIRED'], true)) {
                return null;
            }

            // Jika sudah ditugaskan lengkap dan tidak dipaksa, pertahankan penugasan
            if ($force) {
                $lockedBooking->assignments()->delete();
            }

            $existing = $lockedBooking->assignments()->lockForUpdate()->get();
            if (! $force && $existing->count() >= $requiredJeeps) {
                return $existing->first();
            }

            $assignedJeepIds = $existing->pluck('jeep_id')->filter()->all();
            $assignedDriverIds = $existing->pluck('driver_id')->filter()->all();

            $needed = $requiredJeeps - count($assignedJeepIds);
            if ($needed <= 0) {
                return $existing->first();
            }

            // Hindari double-assign armada/driver yang sudah terpakai pada tanggal & slot yang sama
            $tripDate = $lockedBooking->trip_date ? $lockedBooking->trip_date->toDateString() : null;
            $slotId = $lockedBooking->slot_id;
            $busyJeepIds = [];
            $busyDriverIds = [];
            if ($tripDate && $slotId) {
                $busyAssignments = BookingAssignment::where('booking_id', '!=', $lockedBooking->id)
                    ->whereHas('booking', function ($q) use ($tripDate, $slotId) {
                        $q->where('trip_date', $tripDate)
                            ->where('slot_id', $slotId)
                            ->whereNotIn('booking_status', ['CANCELLED', 'EXPIRED']);
                    })
                    ->lockForUpdate()
                    ->get(['jeep_id', 'driver_id']);
                $busyJeepIds = $busyAssignments->pluck('jeep_id')->filter()->unique()->all();
                $busyDriverIds = $busyAssignments->pluck('driver_id')->filter()->unique()->all();
            }

            $excludeJeeps = array_values(array_unique(array_merge($assignedJeepIds, $busyJeepIds)));
            $excludeDrivers = array_values(array_unique(array_merge($assignedDriverIds, $busyDriverIds)));

            // 1. Pilih armada Jeep: prioritaskan yang READY, belum sibuk di slot yang sama
            $availableJeeps = Jeep::where('status', 'READY')
                ->whereNotIn('id', $excludeJeeps)
                ->withCount('assignments')
                ->orderBy('assignments_count', 'asc')
                ->limit($needed)
                ->lockForUpdate()
                ->get();

            if ($availableJeeps->count() < $needed) {
                $moreNeeded = $needed - $availableJeeps->count();
                $exclude = array_merge($excludeJeeps, $availableJeeps->pluck('id')->all());
                $fallbackJeeps = Jeep::where('status', '!=', 'MAINTENANCE')
                    ->whereNotIn('id', $exclude)
                    ->limit($moreNeeded)
                    ->lockForUpdate()
                    ->get();
                $availableJeeps = $availableJeeps->merge($fallbackJeeps);
            }

            // 2. Pilih Driver: prioritaskan driver aktif yang belum sibuk di slot yang sama
            $availableDrivers = Driver::where('is_active', true)
                ->whereNotIn('id', $excludeDrivers)
                ->withCount('assignments')
                ->orderBy('assignments_count', 'asc')
                ->limit($needed)
                ->lockForUpdate()
                ->get();

            if ($availableDrivers->count() < $needed) {
                $moreNeeded = $needed - $availableDrivers->count();
                $exclude = array_merge($excludeDrivers, $availableDrivers->pluck('id')->all());
                $fallbackDrivers = Driver::whereNotIn('id', $exclude)
                    ->limit($moreNeeded)
                    ->lockForUpdate()
                    ->get();
                $availableDrivers = $availableDrivers->merge($fallbackDrivers);
            }

            $count = min($availableJeeps->count(), $availableDrivers->count());
            if ($count === 0 && $existing->isEmpty()) {
                Log::warning("AutoAssign: Data Jeep atau Driver tidak tersedia di database untuk booking #{$lockedBooking->booking_code}.");

                return null;
            }

            $firstAssignment = $existing->first();
            $newJeepNames = [];
            $newDriverNames = [];

            for ($i = 0; $i < $count; $i++) {
                $j = $availableJeeps[$i];
                $d = $availableDrivers[$i];

                $assignment = BookingAssignment::create([
                    'booking_id' => $lockedBooking->id,
                    'jeep_id' => $j->id,
                    'driver_id' => $d->id,
                    'assigned_at' => now('Asia/Jakarta'),
                ]);

                if ($lockedBooking->trip_date && $lockedBooking->trip_date->isToday()) {
                    $j->update(['status' => 'ON_TRIP']);
                }

                $newJeepNames[] = "{$j->model_name} [{$j->plate_number}]";
                $newDriverNames[] = $d->full_name;

                if (! $firstAssignment) {
                    $firstAssignment = $assignment;
                }
            }

            // Catat ke riwayat aktivitas operasional
            if (! empty($newJeepNames)) {
                try {
                    $jeepsText = implode(', ', $newJeepNames);
                    $driversText = implode(', ', $newDriverNames);
                    ActivityLog::create([
                        'user_id' => null,
                        'type' => 'AUTO_ASSIGN',
                        'title' => 'Alokasi Otomatis Driver & Armada 🚙',
                        'message' => "Sistem otomatis menugaskan armada {$jeepsText} dan Driver {$driversText} untuk booking #{$lockedBooking->booking_code} ({$lockedBooking->customer_name}).",
                        'icon_type' => 'admin',
                        'link' => route('admin.bookings', ['search' => $lockedBooking->booking_code]),
                        'is_read' => false,
                        'metadata' => [
                            'booking_id' => $lockedBooking->id,
                            'booking_code' => $lockedBooking->booking_code,
                            'customer_name' => $lockedBooking->customer_name,
                            'customer_notes' => $lockedBooking->customer_notes,
                        ],
                    ]);
                } catch (\Throwable $e) {
                    Log::info('AutoAssign ActivityLog note: '.$e->getMessage());
                }
            }

            return $firstAssignment;
        });
    }

    /**
     * Alokasikan otomatis seluruh booking yang sudah berstatus terbayar (DP_PAID, FULL_PAID, COMPLETED)
     * namun belum memiliki alokasi armada/driver.
     *
     * @return int Jumlah booking yang berhasil dialokasikan
     */
    public static function autoAssignUnassignedPaidBookings(): int
    {
        $unassignedBookings = Booking::whereIn('booking_status', ['DP_PAID', 'FULL_PAID', 'COMPLETED'])
            ->whereDoesntHave('assignments')
            ->get();

        $count = 0;
        foreach ($unassignedBookings as $booking) {
            if (self::autoAssign($booking)) {
                $count++;
            }
        }

        return $count;
    }
}
