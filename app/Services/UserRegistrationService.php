<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserRegistrationService
{
    public const DOCUMENT_TYPE = 'DNI';

    /**
     * Crea el usuario con rol `member` y su persona. Si ya existe una persona con ese DNI sin cuenta
     * (por ejemplo, la declararon como hermano o familiar en otra inscripción), se la vincula en lugar
     * de duplicarla.
     *
     * @param  array{dni: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $person = Person::withTrashed()
                ->where('document_type', self::DOCUMENT_TYPE)
                ->where('document_number', $data['dni'])
                ->whereNull('user_id')
                ->first()
                ?? new Person([
                    'document_type' => self::DOCUMENT_TYPE,
                    'document_number' => $data['dni'],
                ]);

            $person->user()->associate($user);
            if ($person->trashed()) {
                $person->restore();
            }

            $person->save();

            $user->assignRole(UserRole::Member);

            return $user;
        });
    }
}
