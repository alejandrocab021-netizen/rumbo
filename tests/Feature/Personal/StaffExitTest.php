<?php

namespace Tests\Feature\Personal;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffExitTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Organization, 1: StaffMember, 2: User} */
    private function setUpCenter(bool $comite = true): array
    {
        $org = Organization::factory()->create(['modules' => ['personal' => true, 'comite' => $comite]]);
        $this->useOrganization($org);
        $staffUser = User::factory()->create();
        $org->addMember($staffUser, Role::Terapeuta);
        $member = StaffMember::create([
            'type' => 'colaborador', 'name' => 'Ricardo Soto', 'position' => 'Terapeuta',
            'area' => 'clinica', 'user_id' => $staffUser->id, 'system_role' => 'terapeuta',
        ]);

        return [$org, $member, $staffUser];
    }

    private function membershipActive(Organization $org, User $user): bool
    {
        return Membership::where('organization_id', $org->id)->where('user_id', $user->id)->sole()->active;
    }

    public function test_exit_waits_for_committee_approval_and_then_revokes_access(): void
    {
        [$org, $member, $staffUser] = $this->setUpCenter();
        $this->actingAsMember(Role::Consejo, $org);

        $this->post("/personal/{$member->id}/baja", ['exit_reason' => 'Renuncia voluntaria', 'exit_date' => '2026-12-15'])
            ->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame('baja_pendiente', $member->status);
        $this->assertTrue($this->membershipActive($org, $staffUser));
        $this->assertTrue(AuditLog::where('action', 'exit_requested')->exists());

        // Consejo no puede aprobar.
        $this->post("/personal/{$member->id}/baja/aprobar")->assertForbidden();

        $this->actingAsMember(Role::Comite, $org);
        $this->post("/personal/{$member->id}/baja/aprobar")->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame('baja', $member->status);
        $this->assertNotNull($member->exit_decided_by);
        $this->assertFalse($this->membershipActive($org, $staffUser));
        $this->assertTrue(AuditLog::where('action', 'exit_approved')->exists());
    }

    public function test_committee_can_reject_an_exit(): void
    {
        [$org, $member, $staffUser] = $this->setUpCenter();
        $this->actingAsMember(Role::Admin, $org);
        $this->post("/personal/{$member->id}/baja", ['exit_reason' => 'Reestructura', 'exit_date' => '2026-12-15']);

        // Quien la solicitó no puede resolverla.
        $this->post("/personal/{$member->id}/baja/aprobar")->assertSessionHasErrors('exit');

        $this->actingAsMember(Role::Comite, $org);
        $this->post("/personal/{$member->id}/baja/rechazar", ['note' => 'No hay causa justificada'])->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame('activo', $member->status);
        $this->assertNull($member->exit_reason);
        $this->assertTrue($this->membershipActive($org, $staffUser));
        $this->assertTrue(AuditLog::where('action', 'exit_rejected')->exists());
    }

    public function test_exit_is_immediate_without_committee_module(): void
    {
        [$org, $member, $staffUser] = $this->setUpCenter(comite: false);
        $this->actingAsMember(Role::Consejo, $org);

        $this->post("/personal/{$member->id}/baja", ['exit_reason' => 'Fin de contrato', 'exit_date' => '2026-12-01'])
            ->assertSessionHasNoErrors();

        $this->assertSame('baja', $member->fresh()->status);
        $this->assertFalse($this->membershipActive($org, $staffUser));
    }

    public function test_exit_validation_and_permissions(): void
    {
        [$org, $member] = $this->setUpCenter();
        $this->actingAsMember(Role::Comite, $org);
        $this->post("/personal/{$member->id}/baja", ['exit_reason' => 'x', 'exit_date' => '2026-12-01'])->assertForbidden();

        $this->actingAsMember(Role::Admin, $org);
        $this->post("/personal/{$member->id}/baja", [])->assertSessionHasErrors(['exit_reason', 'exit_date']);

        // No se puede aprobar algo que no está pendiente.
        $this->actingAsMember(Role::Comite, $org);
        $this->post("/personal/{$member->id}/baja/aprobar")->assertSessionHasErrors('exit');
    }

    public function test_committee_cannot_approve_exits_of_another_center(): void
    {
        [$orgB, $member] = $this->setUpCenter();
        $this->actingAsMember(Role::Consejo, $orgB);
        $this->post("/personal/{$member->id}/baja", ['exit_reason' => 'x', 'exit_date' => '2026-12-01']);

        $this->actingAsMember(Role::Comite);
        $this->post("/personal/{$member->id}/baja/aprobar")->assertNotFound();
        $this->assertSame('baja_pendiente', StaffMember::withoutGlobalScopes()->find($member->id)->status);
    }
}
