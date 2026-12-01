<?php

namespace App\Services;

use App\Models\District;
use App\Models\User;

class DistrictService
{
    public function index(bool $activeOnly = true): array
    {
        return District::query()
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->orderBy('name_ru')
            ->get()
            ->map(fn (District $district) => $this->present($district))
            ->all();
    }

    public function setUserDistrict(User $user, ?int $districtId): array
    {
        if ($user->district_id !== $districtId) {
            $user->district_id = $districtId;
            $user->residency_verified_at = null;
            $user->save();
        }

        return $this->presentUser($user->refresh()->load('district'));
    }

    public function create(array $data): array
    {
        return $this->present(District::query()->create($data));
    }

    public function update(District $district, array $data): array
    {
        $district->update($data);

        return $this->present($district->refresh());
    }

    public function presentUser(User $user): array
    {
        $district = $user->district;

        return [
            'id' => $district?->id,
            'slug' => $district?->slug,
            'name' => $district ? ['ru' => $district->name_ru, 'sah' => $district->name_sah] : null,
        ];
    }

    private function present(District $district): array
    {
        return [
            'id' => $district->id,
            'slug' => $district->slug,
            'name' => ['ru' => $district->name_ru, 'sah' => $district->name_sah],
            'is_active' => $district->is_active,
        ];
    }
}
