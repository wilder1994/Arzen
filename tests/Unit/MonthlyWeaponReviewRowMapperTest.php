<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Installation;
use App\Models\Post;
use App\Models\Weapon;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPostAssignment;
use App\Models\WeaponWorkerAssignment;
use App\Models\Worker;
use App\Services\Formats\MonthlyWeaponReviewRowMapper;
use App\Support\PostCustodyRole;
use Carbon\Carbon;
use Tests\TestCase;

class MonthlyWeaponReviewRowMapperTest extends TestCase
{
    public function test_post_only_assignment_leaves_holder_name_and_document_empty(): void
    {
        $post = new Post(['name' => 'Puesto Norte']);
        $postAssignment = new WeaponPostAssignment(['is_active' => true]);
        $postAssignment->setRelation('post', $post);

        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-POST']);
        $weapon->setRelation('activePostAssignment', $postAssignment);
        $weapon->setRelation('activeWorkerAssignment', null);

        $row = (new MonthlyWeaponReviewRowMapper)->map($weapon, 1);

        $this->assertSame('Puesto Norte', $row[1]);
        $this->assertSame('', $row[3]);
        $this->assertSame('', $row[4]);
    }

    public function test_worker_assignment_without_post_uses_client_and_fills_holder_fields(): void
    {
        $worker = new Worker(['name' => 'Juan Escolta', 'document' => '1234567890']);
        $workerAssignment = new WeaponWorkerAssignment(['is_active' => true]);
        $workerAssignment->setRelation('worker', $worker);

        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-WORKER']);
        $weapon->setRelation('activePostAssignment', null);
        $weapon->setRelation('activeWorkerAssignment', $workerAssignment);
        $weapon->setRelation('activeClientAssignment', $this->clientAssignment('Seguridad Norte SAS'));
        $weapon->setRelation('activePendingTransfer', null);

        $row = (new MonthlyWeaponReviewRowMapper)->map($weapon, 2);

        $this->assertSame('Seguridad Norte SAS', $row[1]);
        $this->assertSame('Juan Escolta', $row[3]);
        $this->assertSame('1234567890', $row[4]);
    }

    public function test_worker_on_post_fills_post_and_holder_fields(): void
    {
        $post = new Post(['name' => 'Recepción']);
        $postAssignment = new WeaponPostAssignment(['is_active' => true]);
        $postAssignment->setRelation('post', $post);

        $worker = new Worker(['name' => 'María Guardia', 'document' => '9876543210']);
        $workerAssignment = new WeaponWorkerAssignment(['is_active' => true]);
        $workerAssignment->setRelation('worker', $worker);

        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-MIX']);
        $weapon->setRelation('activePostAssignment', $postAssignment);
        $weapon->setRelation('activeWorkerAssignment', $workerAssignment);

        $row = (new MonthlyWeaponReviewRowMapper)->map($weapon, 3);

        $this->assertSame('Recepción', $row[1]);
        $this->assertSame('María Guardia', $row[3]);
        $this->assertSame('9876543210', $row[4]);
    }

    public function test_weapon_without_post_uses_installation_name(): void
    {
        $installation = new Installation(['name' => 'Sede Norte']);
        $client = new Client(['name' => 'Seguridad Norte SAS']);
        $client->setRelation('mainInstallation', $installation);

        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-SITE']);
        $weapon->setRelation('activePostAssignment', null);
        $weapon->setRelation('activeWorkerAssignment', null);
        $weapon->setRelation('activeClientAssignment', $this->clientAssignment($client));
        $weapon->setRelation('activePendingTransfer', null);

        $row = (new MonthlyWeaponReviewRowMapper)->map($weapon, 4);

        $this->assertSame('Sede Norte', $row[1]);
        $this->assertNotSame('', $row[1]);
    }

    public function test_armero_uses_client_name_plus_armero(): void
    {
        $post = new Post(['name' => 'Armero Norte', 'custody_role' => PostCustodyRole::ARMERO]);
        $postAssignment = new WeaponPostAssignment(['is_active' => true]);
        $postAssignment->setRelation('post', $post);

        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-ARMERO']);
        $weapon->setRelation('activePostAssignment', $postAssignment);
        $weapon->setRelation('activeWorkerAssignment', null);
        $weapon->setRelation('activeClientAssignment', $this->clientAssignment('Seguridad Norte SAS'));
        $weapon->setRelation('activePendingTransfer', null);

        $row = (new MonthlyWeaponReviewRowMapper)->map($weapon, 5);

        $this->assertSame('Seguridad Norte SAS armero', $row[1]);
        $this->assertSame('', $row[3]);
        $this->assertSame('', $row[4]);
    }

    public function test_map_can_omit_review_date(): void
    {
        $weapon = new Weapon(['weapon_type' => 'Pistola', 'serial_number' => 'MAP-DATE']);
        $weapon->setRelation('activePostAssignment', null);
        $weapon->setRelation('activeWorkerAssignment', null);
        $weapon->setRelation('activeClientAssignment', $this->clientAssignment('Cliente Demo'));
        $weapon->setRelation('activePendingTransfer', null);

        $withDate = (new MonthlyWeaponReviewRowMapper)->map($weapon, 6, Carbon::parse('2026-12-20'), true);
        $withoutDate = (new MonthlyWeaponReviewRowMapper)->map($weapon, 6, Carbon::parse('2026-12-20'), false);

        $this->assertSame('26-12-20', $withDate[2]);
        $this->assertSame('', $withoutDate[2]);
        $this->assertSame('Cliente Demo', $withoutDate[1]);
    }

    private function clientAssignment(Client|string $client): WeaponClientAssignment
    {
        $model = $client instanceof Client ? $client : new Client(['name' => $client]);
        $assignment = new WeaponClientAssignment(['is_active' => true]);
        $assignment->setRelation('client', $model);

        return $assignment;
    }
}
