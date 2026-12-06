<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Installation;
use App\Models\Post;
use App\Models\User;
use App\Support\PostCustodyRole;

/**
 * Mi empresa también opera como cliente: tiene instalaciones, puestos, armerillo y trabajadores.
 */
class OwnCompanyClientService
{
    public const CENTRAL_ARMERILLO_NAME = 'Armerillo general';

    public function sync(CompanySetting $company): Client
    {
        $client = Client::ownCompany() ?? new Client();

        $client->fill([
            'party_type' => Client::PARTY_LEGAL,
            'name' => filled($company->legal_name) ? $company->legal_name : __('Mi empresa'),
            'legal_name' => $company->legal_name,
            'document_type' => 'NIT',
            'nit' => filled($company->nit) ? $company->nit : '-',
            'legal_representative' => $company->legal_rep_name,
            'email' => $company->email,
            'phone' => $company->phone,
            'address' => $company->address,
            'neighborhood' => $company->neighborhood,
            'city' => $company->city,
            'department' => $company->department,
            'latitude' => $company->latitude,
            'longitude' => $company->longitude,
        ]);
        $client->is_own_company = true;
        $client->save();

        $this->ensureCentralArmerillo($client);

        return $client;
    }

    public function ensureCentralArmerillo(?Client $client = null): ?Post
    {
        $client ??= Client::ownCompany();
        if (! $client) {
            return null;
        }

        $installation = Installation::mainFor($client);
        $existing = Post::query()
            ->where('client_id', $client->id)
            ->where('custody_role', PostCustodyRole::ARMERILLO)
            ->where('name', self::CENTRAL_ARMERILLO_NAME)
            ->whereNull('archived_at')
            ->first();

        if ($existing) {
            return $existing;
        }

        $ownerId = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->value('id');

        return Post::query()->create([
            'client_id' => $client->id,
            'installation_id' => $installation->id,
            'owner_responsible_user_id' => $ownerId,
            'custody_role' => PostCustodyRole::ARMERILLO,
            'name' => self::CENTRAL_ARMERILLO_NAME,
            'address' => $client->address ?: $installation->address,
            'city' => $client->city ?: $installation->city,
            'department' => $client->department ?: $installation->department,
            'latitude' => $client->latitude ?? $installation->latitude,
            'longitude' => $client->longitude ?? $installation->longitude,
            'notes' => __('Armerillo central de Miempresa. Alta de material.'),
        ]);
    }

    public function isCentralArmerillo(Post $post): bool
    {
        if ($post->custody_role !== PostCustodyRole::ARMERILLO || $post->isArchived()) {
            return false;
        }

        if ($post->name !== self::CENTRAL_ARMERILLO_NAME) {
            return false;
        }

        $own = Client::ownCompany();

        return $own !== null && (int) $post->client_id === (int) $own->id;
    }

    public function isOwnCompanyResponsible(User $user): bool
    {
        $own = Client::ownCompany();
        if (! $own) {
            return false;
        }

        return $user->isCustodyResponsibleForClient((int) $own->id);
    }

    public function centralAcceptor(?Post $central = null): ?User
    {
        $central ??= $this->ensureCentralArmerillo();
        if (! $central) {
            return null;
        }

        if ($central->owner_responsible_user_id) {
            $owner = User::query()->find($central->owner_responsible_user_id);
            if ($owner) {
                return $owner;
            }
        }

        return User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->first();
    }
}
