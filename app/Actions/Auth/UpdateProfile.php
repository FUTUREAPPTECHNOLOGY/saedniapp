<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\FileService;
use Illuminate\Http\UploadedFile;

class UpdateProfile
{
    public function __construct(
        private readonly FileService $fileService
    ) {}

    /**
     * Update user profile.
     */
    public function execute(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        if ($avatar) {
            $data['avatar'] = $this->fileService->replace($user->avatar, $avatar, 'avatars');
        }

        if (!empty($data['phone'])) {
            $data['phone'] = $this->normalizePhone($data['phone']);
        }

        $user->update($data);

        return $user->fresh();
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/^\+?966/', '', $phone);
        $phone = ltrim($phone, '0');
        return '+966' . $phone;
    }
}
