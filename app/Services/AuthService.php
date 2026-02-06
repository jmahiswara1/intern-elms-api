<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Repositories\Interfaces\QuotaRepositoryInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    protected $userRepository;
    protected $quotaRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        QuotaRepositoryInterface $quotaRepository
    ) {
        $this->userRepository = $userRepository;
        $this->quotaRepository = $quotaRepository;
    }

    public function register(array $data)
    {
        $employeeRole = Role::where('name', 'employee')->firstOrFail();

        $user = $this->userRepository->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $employeeRole->id,
        ]);

        // Auto-assign quota for current year
        $this->quotaRepository->create([
            'user_id' => $user->id,
            'year' => now()->year,
            'remaining_quota' => 12
        ]);

        return $user;
    }

    public function login(array $credentials)
    {
        $user = $this->userRepository->findByEmail($credentials['email']);

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        return $user;
    }

    public function findOrCreateSocialUser($socialUser, $provider)
    {
        $user = $this->userRepository->findByEmail($socialUser->getEmail());

        if (!$user) {
            $employeeRole = Role::where('name', 'employee')->firstOrFail();

            // Generate random password for social users
            $user = $this->userRepository->create([
                'name' => $socialUser->getName(),
                'email' => $socialUser->getEmail(),
                'password' => Hash::make(str()->random(16)),
                'role_id' => $employeeRole->id,
                'avatar' => $socialUser->getAvatar(),
            ]);

            // Assign quota
            $this->quotaRepository->create([
                'user_id' => $user->id,
                'year' => now()->year,
                'remaining_quota' => 12
            ]);
        }

        return $user;
    }
}
