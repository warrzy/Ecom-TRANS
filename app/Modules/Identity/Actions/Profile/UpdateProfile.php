<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Profile;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class UpdateProfile
{
    public function __construct(private readonly SecurityLog $log, private readonly SendPhoneVerificationCode $phoneCode) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): User
    {
        $user->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'country_code' => $data['country_code'] ?? null,
            'city' => $data['city'] ?? null,
            'locale' => $data['locale'],
            'timezone' => $data['timezone'],
            'preferences' => [
                'notifications' => array_map('boolval', (array) ($data['notifications'] ?? [])),
                'display' => (array) ($data['display'] ?? []),
            ],
        ]);

        $emailChanged = $user->isDirty('email');
        $phoneChanged = $user->isDirty('phone');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        if ($phoneChanged) {
            $user->phone_verified_at = null;
        }

        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed !== []) {
            $this->log->record(SecurityEventType::ProfileUpdated, $user, ['fields' => $changed]);
        }

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        if ($phoneChanged) {
            $this->phoneCode->handleQuietly($user);
        }

        return $user;
    }

    public function updateAvatar(User $user, ?UploadedFile $file): void
    {
        if ($user->avatar_path !== null) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $file?->store('avatars/'.$user->uuid, 'public');
        $user->forceFill(['avatar_path' => $path !== false ? $path : null])->save();
    }
}
