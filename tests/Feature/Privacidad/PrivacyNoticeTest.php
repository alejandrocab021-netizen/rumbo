<?php

namespace Tests\Feature\Privacidad;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\PrivacyNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrivacyNoticeTest extends TestCase
{
    use PrivacidadTestHelpers, RefreshDatabase;

    public function test_manager_creates_a_draft_from_the_template(): void
    {
        $this->actingAsMember(Role::Admin);

        $this->post('/privacidad/aviso', ['version' => '2026-1', 'source' => 'template'])
            ->assertRedirect();

        $notice = PrivacyNotice::sole();
        $this->assertSame('draft', $notice->status);
        $this->assertStringContainsString('REQUIERE REVISIÓN LEGAL', $notice->content);
        $this->assertStringContainsString('{{correo_privacidad}}', $notice->content);
        $this->assertTrue(AuditLog::where('action', 'created')->exists());

        $this->get("/privacidad/aviso/{$notice->id}/editar")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('privacidad/aviso/edit'));
    }

    public function test_template_renders_center_data(): void
    {
        $this->actingAsMember(Role::Admin, Organization::factory()->create([
            'name' => 'Centro Nueva Vida',
            'legal_name' => 'Nueva Vida Rehabilitación, A.C.',
            'privacy_email' => 'privacidad@nuevavida.test',
        ]));

        $notice = PrivacyNotice::create(['version' => '2026-1', 'content' => PrivacyNotice::template(), 'status' => 'draft']);
        $html = $notice->renderedHtml(current_organization());

        $this->assertStringContainsString('Nueva Vida Rehabilitación, A.C.', $html);
        $this->assertStringContainsString('privacidad@nuevavida.test', $html);
        $this->assertStringContainsString('datos sensibles de salud', $html);
        $this->assertStringNotContainsString('{{', $html);
    }

    public function test_new_version_can_start_from_the_previous_one(): void
    {
        $this->actingAsMember(Role::Admin);
        $old = $this->makeNotice('2026-1');

        $this->post('/privacidad/aviso', ['version' => '2026-2', 'source' => 'previous'])->assertRedirect();

        $this->assertSame($old->content, PrivacyNotice::where('version', '2026-2')->value('content'));
    }

    public function test_version_must_be_unique_per_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $this->makeNotice('2026-2');

        $this->actingAsMember(Role::Admin);
        $this->makeNotice('2026-1');

        $this->post('/privacidad/aviso', ['version' => '2026-1', 'source' => 'template'])
            ->assertSessionHasErrors('version');
        // La misma versión en otro centro no estorba.
        $this->post('/privacidad/aviso', ['version' => '2026-2', 'source' => 'template'])
            ->assertSessionHasNoErrors();
    }

    public function test_publishing_retires_the_previous_version_and_locks_it(): void
    {
        $this->actingAsMember(Role::Admin);
        $old = $this->makeNotice('2026-1');
        $draft = $this->makeNotice('2026-2', 'draft');

        $this->put("/privacidad/aviso/{$draft->id}", ['version' => '2026-2', 'content' => '# Nuevo aviso'])
            ->assertSessionHasNoErrors();

        $this->post("/privacidad/aviso/{$draft->id}/publicar")->assertRedirect();

        $this->assertSame('retired', $old->fresh()->status);
        $this->assertNotNull($old->fresh()->retired_at);
        $this->assertSame('published', $draft->fresh()->status);
        $this->assertSame($draft->id, PrivacyNotice::current()->id);
        $this->assertTrue(AuditLog::where('action', 'published')->exists());

        // Lo publicado ya no se edita ni se vuelve a publicar.
        $this->put("/privacidad/aviso/{$draft->id}", ['version' => '2026-2', 'content' => 'cambio'])->assertForbidden();
        $this->post("/privacidad/aviso/{$old->id}/publicar")->assertForbidden();
        $this->get("/privacidad/aviso/{$draft->id}/editar")->assertRedirect("/privacidad/aviso/{$draft->id}");
    }

    public function test_viewers_cannot_manage_notices(): void
    {
        $this->actingAsMember(Role::Comite);
        $draft = $this->makeNotice('2026-1', 'draft');

        $this->get('/privacidad/aviso')->assertOk();
        $this->get("/privacidad/aviso/{$draft->id}")->assertOk();
        $this->post('/privacidad/aviso', ['version' => '2026-2', 'source' => 'template'])->assertForbidden();
        $this->put("/privacidad/aviso/{$draft->id}", ['version' => '2026-1', 'content' => 'x'])->assertForbidden();
        $this->post("/privacidad/aviso/{$draft->id}/publicar")->assertForbidden();

        $this->actingAsMember(Role::Administrativo);
        $this->get('/privacidad/aviso')->assertForbidden();
    }

    public function test_cannot_open_notices_of_another_center(): void
    {
        $this->useOrganization(Organization::factory()->create());
        $foreign = $this->makeNotice('2026-1', 'draft');

        $this->actingAsMember(Role::Admin);

        $this->get("/privacidad/aviso/{$foreign->id}")->assertNotFound();
        $this->get("/privacidad/aviso/{$foreign->id}/editar")->assertNotFound();
        $this->get("/privacidad/aviso/{$foreign->id}/pdf")->assertNotFound();
        $this->post("/privacidad/aviso/{$foreign->id}/publicar")->assertNotFound();
    }

    public function test_pdf_download_is_audited(): void
    {
        $this->actingAsMember(Role::Admin);
        $notice = $this->makeNotice();

        $this->get("/privacidad/aviso/{$notice->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertTrue(AuditLog::where('action', 'exported')->exists());
    }

    public function test_public_page_shows_the_current_notice_by_subdomain(): void
    {
        $org = Organization::factory()->create(['slug' => 'nuevavida', 'legal_name' => 'Nueva Vida, A.C.']);
        $this->useOrganization($org);
        $this->makeNotice('2026-1');
        $draft = PrivacyNotice::create(['version' => '2026-2', 'content' => 'BORRADOR SECRETO', 'status' => 'draft']);

        $other = Organization::factory()->create(['slug' => 'otro']);

        $this->get('http://nuevavida.rumbo.test/aviso-de-privacidad')
            ->assertOk()
            ->assertSee('Nueva Vida, A.C.')
            ->assertSee('Versión 2026-1')
            ->assertDontSee('BORRADOR SECRETO');

        $this->get('http://nuevavida.rumbo.test/aviso-de-privacidad/pdf')->assertOk();

        // Centro sin aviso publicado, centro inexistente y sin centro: 404.
        $this->get('http://otro.rumbo.test/aviso-de-privacidad')->assertNotFound();
        $this->get('http://noexiste.rumbo.test/aviso-de-privacidad')->assertNotFound();
        $this->get('http://rumbo.test/aviso-de-privacidad')->assertNotFound();
        $this->assertNotNull($draft);
        $this->assertNotNull($other);
    }
}
