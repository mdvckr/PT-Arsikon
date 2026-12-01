<?php

namespace App\Services;

use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

class NotificationHelper {
    /**
     * Kirim notifikasi langsung ke seluruh akun Admin Pusat (Pengambil Keputusan & Approval Utama).
     */
    public static function notifyAdminPusat(
        string $title,
        string $message,
        string $type = 'approval_needed',
        ?string $url = null,
        ?string $soundType = 'approval'
    ): void {
        try {
            $adminPusats = User::role('Admin Pusat')->get();
            foreach ($adminPusats as $admin) {
                self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, $soundType));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Admin Pusat: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi pemantauan / monitoring ke Owner (Read-Only / Info Tanpa Tombol Aksi).
     */
    public static function notifyOwnerMonitoring(
        string $title,
        string $message,
        ?string $url = null
    ): void {
        try {
            $owners = User::role('Owner')->get();
            foreach ($owners as $owner) {
                // Notifikasi untuk Owner selalu bertipe 'info' untuk keperluan monitoring/laporan
                self::sendNotificationSafely($owner, new SystemNotification(
                    "[Pantauan] " . $title,
                    $message,
                    'info',
                    $url,
                    'info'
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi pantauan Owner: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi umum ke seluruh jajaran manajemen/admin dan masukkan ke pantauan Owner.
     * Pengguna dengan dual-role (misal Admin Gudang yang juga Site Engineer) tetap menerima notifikasi.
     */
    public static function notifyAdmins(
        string $title,
        string $message,
        string $type = 'info',
        ?string $url = null,
        ?string $soundType = null
    ): void {
        try {
            $admins = User::whereHas('roles', function ($q) {
                $q->whereIn('name', [
                    'Admin Pusat',
                    'Admin Logistik Pusat',
                    'Admin Logistik Proyek',
                    'Admin Pengadaan',
                    'Owner',
                ]);
            })->get();

            foreach ($admins as $admin) {
                self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, $soundType));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi admin: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi ke Admin Logistik Pusat dan Admin Pusat.
     */
    public static function notifyCentralWarehouseAdmins(
        string $title,
        string $message,
        string $type = 'info',
        ?string $url = null,
        ?string $soundType = null
    ): void {
        try {
            $admins = User::whereHas('roles', function ($q) {
                $q->whereIn('name', ['Admin Pusat', 'Admin Logistik Pusat']);
            })->get();

            foreach ($admins as $admin) {
                self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, $soundType));
            }

            // Sertakan salinan informasi pemantauan untuk Owner
            self::notifyOwnerMonitoring($title, $message, $url);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Admin Logistik Pusat: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi pengadaan ke Admin Pengadaan dan Admin Pusat.
     */
    public static function notifyPurchasingAdmins(
        string $title,
        string $message,
        string $type = 'warning',
        ?string $url = null,
        ?string $soundType = null
    ): void {
        try {
            $admins = User::whereHas('roles', function ($q) {
                $q->whereIn('name', ['Admin Pengadaan', 'Admin Pusat']);
            })->get();

            foreach ($admins as $admin) {
                self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, $soundType));
            }

            // Sertakan salinan pemantauan untuk Owner
            self::notifyOwnerMonitoring($title, $message, $url);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi purchasing: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi spesifik ke Admin Logistik Proyek untuk gudang tertentu.
     * Aman dari konflik dual-role (Admin Gudang yang merangkap Site Engineer tetap menerima).
     */
    public static function notifyProjectWarehouseAdmins(
        int $warehouseId,
        string $title,
        string $message,
        string $type = 'approval_needed',
        ?string $url = null,
        ?string $soundType = 'approval'
    ): void {
        try {
            $projectAdmins = User::role('Admin Logistik Proyek')->whereHas('warehouses', function ($w) use ($warehouseId) {
                $w->where('warehouses.id', $warehouseId);
            })->get();

            if ($projectAdmins->isEmpty()) {
                // Fallback: Admin Pusat selalu menerima notifikasi
                $projectAdmins = User::role('Admin Pusat')->get();
            }

            foreach ($projectAdmins as $admin) {
                self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, $soundType));
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Admin Logistik Proyek: ' . $e->getMessage());
        }
    }

    /**
     * Alur Notifikasi Request & Approval:
     * 1. Mengirim notifikasi approval_needed ke Admin Pusat (Pengambil Keputusan Utama)
     * 2. Mengirim notifikasi approval_needed ke Admin Gudang terkait (jika berlaku di lapangan)
     * 3. Mengirim salinan informasi pemantauan read-only ke Owner (untuk monitoring laporan eksekutif)
     */
    public static function notifyApprovers(
        string $title,
        string $message,
        string $type = 'approval_needed',
        ?string $url = null,
        ?int $warehouseId = null
    ): void {
        // 1. Jika ada gudang proyek spesifik, kabari Admin Logistik Proyek tersebut.
        // Jika gudang pusat atau tanpa warehouseId, kabari Admin Pusat.
        if ($warehouseId) {
            try {
                $warehouse = Warehouse::find($warehouseId);
                if ($warehouse && !$warehouse->is_central) {
                    self::notifyProjectWarehouseAdmins($warehouseId, $title, $message, $type, $url, 'approval');
                } else {
                    self::notifyAdminPusat($title, $message, $type, $url, 'approval');
                    if ($warehouse && $warehouse->is_central) {
                        $gudangPusat = User::role('Admin Logistik Pusat')->get();
                        foreach ($gudangPusat as $admin) {
                            self::sendNotificationSafely($admin, new SystemNotification($title, $message, $type, $url, 'approval'));
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi gudang: ' . $e->getMessage());
            }
        } else {
            self::notifyAdminPusat($title, $message, $type, $url, 'approval');
        }

        // 3. Masuk ke daftar pantauan Owner dalam bentuk laporan read-only
        self::notifyOwnerMonitoring($title, $message, $url);

        // 4. Siarkan event real-time instan melalui WebSocket Laravel Reverb
        try {
            event(new \App\Events\RequestSubmitted(
                title: $title,
                message: $message,
                requestType: 'approval_request',
                url: $url,
                soundType: 'approval',
                warehouseId: $warehouseId
            ));
        } catch (\Throwable $e) {
            Log::warning('Gagal menyiarkan event WebSocket RequestSubmitted: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi personal ke pengguna tertentu.
     */
    public static function notifyUser(
        User $user,
        string $title,
        string $message,
        string $type = 'info',
        ?string $url = null,
        ?string $soundType = null
    ): void {
        self::sendNotificationSafely($user, new SystemNotification($title, $message, $type, $url, $soundType));
    }

    /**
     * Kirim notifikasi ke satu user dengan isolasi error per penerima
     * agar kegagalan channel broadcast/push (misal Reverb offline) tidak memblokir penerima berikutnya.
     */
    protected static function sendNotificationSafely(User $user, SystemNotification $notification): void
    {
        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning("Gagal mengirim notifikasi ke user #{$user->id} ({$user->email}): " . $e->getMessage());
        }
    }
}
