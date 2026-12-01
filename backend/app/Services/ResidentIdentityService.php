<?php

namespace App\Services;

use App\Contracts\ResidentIdentityProvider;
use App\DTO\Auth\VerifyResidenceDto;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class ResidentIdentityService
{
    public function __construct(private readonly ResidentIdentityProvider $provider) {}

    public function verify(User $user, VerifyResidenceDto $data): array
    {
        $user->loadMissing('district');
        $district = $user->district;

        if (! $district || ! $district->is_active) {
            throw new AuthorizationException('Сначала выберите действующий округ профиля.');
        }

        $result = $this->provider->verify($user, $district, $data->reference);

        if ($result === null) {
            throw new ServiceUnavailableHttpException(
                null,
                'Интеграция проверки проживания ещё не настроена.',
            );
        }

        if (! $result) {
            throw new AuthorizationException('Провайдер не подтвердил проживание в выбранном округе.');
        }

        $user->residency_verified_at = now();
        $user->save();

        return [
            'verified' => true,
            'district' => [
                'id' => $district->id,
                'slug' => $district->slug,
                'name' => ['ru' => $district->name_ru, 'sah' => $district->name_sah],
            ],
        ];
    }
}
