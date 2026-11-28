<?php

namespace App\Http\Services\Auth;

use App\Models\User\TrustedDevice;
use App\Models\User\User;
use Illuminate\Support\Carbon;

class TrustedDeviceService
{
    public const TRUST_DURATION_DAYS = 14;

    public const REASON_PASSWORD = 'password';
    public const REASON_PASSWORD_RESET = 'password_reset';
    public const REASON_TWO_FACTOR_RESET = 'two_factor_reset';
    public const REASON_USER_REVOKED = 'user_revoked';

    /**
     * Create a trusted device and return its plain token only once.
     */
    public function create(
        User $user,
        ?string $deviceName,
        ?string $userAgent,
        ?string $ipAddress
    ): array {
        $plainToken = bin2hex(random_bytes(64));

        $device = $user->trustedDevices()->create([
            'device_name' => $deviceName,
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(self::TRUST_DURATION_DAYS),
            'last_used_at' => now(),
        ]);

        return [
            'device' => $device,
            'token' => $plainToken,
        ];
    }

    /**
     * Validate a trusted-device token and update its last usage.
     */
    public function validate(User $user, string $plainToken): ?TrustedDevice
    {
        if ($plainToken === '') {
            return null;
        }

        $device = $user->trustedDevices()
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (!$device) {
            return null;
        }

        $device->update([
            'last_used_at' => now(),
        ]);

        return $device->refresh();
    }

    /**
     * Get the user's active trusted devices with pagination.
     */
    public function getActiveDevices(
        User $user,
        int $perPage = 10
    ) {
        return $user->trustedDevices()
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Find an active trusted device belonging to the user.
     */
    public function findActiveDevice(
        User $user,
        int $deviceId
    ): ?TrustedDevice {
        return $user->trustedDevices()
            ->whereKey($deviceId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Update the custom name of an active trusted device.
     */
    public function updateDeviceName(
        User $user,
        int $deviceId,
        ?string $deviceName
    ): ?TrustedDevice {
        $device = $this->findActiveDevice($user, $deviceId);

        if (!$device) {
            return null;
        }

        $device->update([
            'device_name' => $deviceName,
        ]);

        return $device->refresh();
    }

    /**
     * Revoke a specific active trusted device belonging to the user.
     */
    public function revoke(
        User $user,
        int $deviceId,
        string $reason = self::REASON_USER_REVOKED
    ): bool {
        return $user->trustedDevices()
            ->whereKey($deviceId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->update([
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]) > 0;
    }

    /**
     * Revoke all active trusted devices belonging to the user.
     */
    public function revokeAllForUser(
        User $user,
        string $reason = self::REASON_USER_REVOKED
    ): int {
        return $user->trustedDevices()
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->update([
                'revoked_at' => now(),
                'revoked_reason' => $reason,
            ]);
    }
}