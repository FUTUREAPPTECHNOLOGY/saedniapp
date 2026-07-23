<?php

namespace App\Actions\Auth;

use App\DTOs\Auth\RegisterDTO;
use App\Models\User;
use App\Services\FileService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

class RegisterUser
{
    public function __construct(
        private readonly FileService $fileService
    ) {}

    /**
     * Execute the register action.
     */
    public function execute(RegisterDTO $dto, ?UploadedFile $avatar = null): User
    {
        $data = [
            'name' => $dto->name,
            'email' => $dto->email,
            'password' => Hash::make($dto->password),
            'phone' => $this->normalizePhone($dto->phone),
            'locale' => $dto->locale ?? config('app.locale'),
            'email_verified_at' => now(),
        ];

        if ($avatar) {
            $data['avatar'] = $this->fileService->upload($avatar, 'avatars');
        }

        $user = User::create($data);

        event(new Registered($user));

        return $user;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/^\+?966/', '', $phone);
        $phone = ltrim($phone, '0');
        return '+966' . $phone;
    }
}
