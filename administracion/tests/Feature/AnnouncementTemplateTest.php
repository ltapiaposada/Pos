<?php

namespace Tests\Feature;

use App\Models\AnnouncementTemplate;
use App\Models\PlatformService;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnnouncementTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->signInPlatformAdministrator();
        Mail::fake();
    }

    public function test_creates_edits_and_deletes_a_template(): void
    {
        $this->get(route('announcements.templates.create'))->assertOk()->assertSee('Nueva plantilla')->assertSee('data-jodit', false);

        $this->post(route('announcements.templates.store'), [
            'name' => 'Nueva función',
            'subject' => 'Lanzamos {nombre}',
            'body' => '<h2 style="color:#1769aa">Novedad</h2><p>Hola {nombre}</p><script>alert(1)</script>',
        ])->assertRedirect(route('announcements.templates.index'));

        $template = AnnouncementTemplate::sole();
        $this->assertSame('Nueva función', $template->name);
        $this->assertStringContainsString('<h2 style="color:#1769aa">Novedad</h2>', $template->body);
        $this->assertStringNotContainsString('<script', $template->body);

        $this->get(route('announcements.templates.index'))->assertOk()->assertSee('Nueva función');
        $this->get(route('announcements.templates.edit', $template))->assertOk()->assertSee('Editar plantilla');

        $this->put(route('announcements.templates.update', $template), [
            'name' => 'Nueva función v2',
            'subject' => '',
            'body' => '<p>Contenido actualizado</p>',
        ])->assertRedirect(route('announcements.templates.index'));
        $this->assertSame('Nueva función v2', $template->fresh()->name);
        $this->assertNull($template->fresh()->subject);

        $this->delete(route('announcements.templates.destroy', $template))->assertRedirect(route('announcements.templates.index'));
        $this->assertDatabaseCount('announcement_templates', 0);
        Mail::assertNothingSent();
    }

    public function test_template_names_must_be_unique_and_content_not_empty(): void
    {
        AnnouncementTemplate::create(['name' => 'Mantenimiento', 'body' => '<p>x</p>']);

        $this->post(route('announcements.templates.store'), ['name' => 'Mantenimiento', 'body' => '<p><br></p>'])
            ->assertSessionHasErrors(['name', 'body']);
    }

    public function test_compose_screen_offers_saved_templates(): void
    {
        AnnouncementTemplate::create(['name' => 'Mantenimiento programado', 'subject' => 'Mantenimiento', 'body' => '<p>Habrá mantenimiento</p>']);

        $this->get(route('announcements.create'))
            ->assertOk()
            ->assertSee('Mantenimiento programado')
            ->assertSee('announcement-templates', false);
    }

    public function test_saving_a_draft_as_template_returns_to_compose_with_the_draft(): void
    {
        $this->post(route('announcements.templates.store'), [
            'from_compose' => '1',
            'name' => 'Desde borrador',
            'subject' => 'Asunto del borrador',
            'body' => '<p>Borrador</p>',
            'scope' => 'all',
        ])->assertRedirect(route('announcements.create'))->assertSessionHasInput('subject', 'Asunto del borrador');

        $this->assertSame('Asunto del borrador', AnnouncementTemplate::sole()->subject);
    }

    public function test_previews_a_saved_template_with_a_sample_owner(): void
    {
        $template = AnnouncementTemplate::create(['name' => 'Referidos', 'subject' => 'Novedad para {empresa}', 'body' => '<p>Hola {primer_nombre},</p><p>Bienvenido a {empresa}.</p>']);

        $this->get(route('announcements.templates.index'))->assertOk()->assertSee(route('announcements.templates.show', $template), false)->assertSee('Vista previa');

        $this->get(route('announcements.templates.show', $template))
            ->assertOk()
            ->assertSee('Referidos')
            ->assertSee('Novedad para Empresa de ejemplo')
            ->assertSee('Hola María,', false)
            ->assertSee('Usar para redactar una novedad')
            ->assertSee(route('announcements.templates.edit', $template), false);

        Mail::assertNothingSent();
    }

    public function test_previews_a_template_as_a_real_owner(): void
    {
        $service = PlatformService::create(['slug' => 'pos', 'name' => 'Barbería', 'is_active' => true]);
        $company = Tenant::create([
            'tenant_uuid' => (string) Str::uuid(),
            'name' => 'Vision a tiempo',
            'email' => 'vision@empresa.test',
            'status' => 'active',
            'primary_admin_name' => 'nadia romero',
            'primary_admin_email' => 'nadia@empresa.test',
        ]);
        Subscription::create([
            'company_id' => $company->id,
            'platform_service_id' => $service->id,
            'status' => 'active',
            'payment_status' => 'paid',
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
        ]);
        $template = AnnouncementTemplate::create(['name' => 'Saludo', 'subject' => null, 'body' => '<p>Hola {primer_nombre}, de {empresa}</p>']);

        $this->get(route('announcements.templates.show', ['template' => $template, 'como' => 'nadia@empresa.test']))
            ->assertOk()
            ->assertSee('Hola Nadia, de Vision a tiempo', false)
            ->assertSee('Asunto de la novedad')
            ->assertSee('<option value="nadia@empresa.test" selected', false);
    }

    public function test_previews_unsaved_editor_content_without_saving_it(): void
    {
        $template = AnnouncementTemplate::create(['name' => 'Original', 'subject' => 'Asunto', 'body' => '<p>Texto guardado</p>']);

        $this->put(route('announcements.templates.preview-draft'), [
            'template_id' => $template->id,
            'name' => 'Original',
            'subject' => 'Asunto nuevo',
            'body' => '<p>Texto sin guardar</p><script>alert(1)</script>',
        ])->assertOk()
            ->assertSee('Estos cambios aún no están guardados.')
            ->assertSee('Texto sin guardar')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->assertSame('<p>Texto guardado</p>', $template->fresh()->body);
        $this->get(route('announcements.templates.edit', $template))->assertSee('Ver cómo queda')->assertSee(route('announcements.templates.preview-draft'), false);
    }
}
