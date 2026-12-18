<?php

namespace Tests\Feature;

use App\Mail\SystemAnnouncementEmail;
use App\Models\Entitlement;
use App\Models\PlatformService;
use App\Models\Subscription;
use App\Models\SystemAnnouncement;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class SystemAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private PlatformService $barber;

    private PlatformService $optic;

    private PlatformService $ecommerce;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->signInPlatformAdministrator();
        Mail::fake();

        $this->barber = PlatformService::create(['slug' => 'pos', 'name' => 'Barbería', 'is_active' => true]);
        $this->optic = PlatformService::create(['slug' => 'optic', 'name' => 'Óptica', 'is_active' => true]);
        $this->ecommerce = PlatformService::create(['slug' => 'ecommerce', 'name' => 'E-commerce', 'is_active' => true]);
    }

    private function company(string $name, string $ownerEmail, ?PlatformService $service = null, array $attributes = [], string $subscriptionStatus = 'active'): Tenant
    {
        $company = Tenant::create([
            'tenant_uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => Str::slug($name).'@empresa.test',
            'status' => 'active',
            'primary_admin_name' => 'Dueño '.$name,
            'primary_admin_email' => $ownerEmail,
            ...$attributes,
        ]);

        if ($service) {
            Subscription::create([
                'company_id' => $company->id,
                'platform_service_id' => $service->id,
                'status' => $subscriptionStatus,
                'payment_status' => 'paid',
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
            ]);
        }

        return $company;
    }

    private function payload(array $overrides = []): array
    {
        return [
            'subject' => 'Nueva agenda de citas',
            'body' => '<p>Hola {nombre},</p><p>Ya puedes usar la <strong>agenda</strong> en {empresa}.</p><ul><li>Recordatorios</li></ul>',
            'scope' => 'all',
            ...$overrides,
        ];
    }

    public function test_compose_screen_and_menu_entry_are_available(): void
    {
        $this->get(route('announcements.index'))->assertOk()->assertSee('Novedades del sistema')->assertSee(route('announcements.index'));
        $this->get(route('announcements.create'))->assertOk()->assertSee('Redactar novedad')->assertSee('Barbería')->assertSee('Óptica');
    }

    public function test_guests_cannot_access_announcements(): void
    {
        auth()->logout();

        $this->get(route('announcements.index'))->assertRedirect(route('login'));
        $this->post(route('announcements.store'), $this->payload())->assertRedirect(route('login'));
        Mail::assertNothingSent();
    }

    public function test_preview_shows_recipient_count_and_rendered_email_without_sending(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);
        $this->company('Óptica Dos', 'dueno2@optica.test', $this->optic);

        $this->post(route('announcements.preview'), $this->payload(['scope' => 'selected', 'services' => ['optic']]))
            ->assertOk()
            ->assertSee('dueno2@optica.test')
            ->assertDontSee('dueno1@barberia.test')
            ->assertSee('Enviar a 1 propietario(s)')
            ->assertSee('Hola Dueño Óptica Dos', false)
            ->assertSee('&lt;strong&gt;agenda&lt;/strong&gt;', false);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('system_announcements', 0);
    }

    public function test_filters_recipients_by_selected_services(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);
        $this->company('Óptica Dos', 'dueno2@optica.test', $this->optic);
        $shop = $this->company('Tienda Tres', 'dueno3@tienda.test');
        Entitlement::create(['company_id' => $shop->id, 'service' => 'ecommerce', 'status' => 'enabled']);

        $this->post(route('announcements.store'), $this->payload(['scope' => 'selected', 'services' => ['pos', 'ecommerce']]))
            ->assertRedirect();

        Mail::assertSent(SystemAnnouncementEmail::class, 2);
        Mail::assertSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('dueno1@barberia.test'));
        Mail::assertSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('dueno3@tienda.test'));
        Mail::assertNotSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('dueno2@optica.test'));
    }

    public function test_business_type_comes_from_the_subscription_not_from_the_shared_pos_access(): void
    {
        $generalPos = PlatformService::create(['slug' => 'pos-general', 'name' => 'POS', 'pos_profile' => 'pos', 'is_active' => true]);
        $barber = $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);
        $optic = $this->company('Óptica Dos', 'dueno2@optica.test', $this->optic);
        $shop = $this->company('Tienda POS', 'dueno3@pos.test', $generalPos);
        // Todas las compañías tienen el acceso «pos» habilitado: no debe volverlas barberías.
        foreach ([$barber, $optic, $shop] as $company) {
            Entitlement::create(['company_id' => $company->id, 'service' => 'pos', 'status' => 'enabled']);
        }

        $this->post(route('announcements.preview'), $this->payload(['scope' => 'selected', 'services' => ['pos']]))
            ->assertOk()->assertSee('dueno1@barberia.test')->assertDontSee('dueno2@optica.test')->assertDontSee('dueno3@pos.test');

        $this->post(route('announcements.preview'), $this->payload(['scope' => 'selected', 'services' => ['pos-general']]))
            ->assertOk()->assertSee('dueno3@pos.test')->assertDontSee('dueno1@barberia.test')->assertSee('Enviar a 1 propietario(s)');
    }

    public function test_all_services_reaches_every_owner_with_an_active_service(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);
        $this->company('Óptica Dos', 'dueno2@optica.test', $this->optic);
        $this->company('Sin servicio', 'sinservicio@empresa.test');

        $this->post(route('announcements.store'), $this->payload())->assertRedirect();

        Mail::assertSent(SystemAnnouncementEmail::class, 2);
        Mail::assertNotSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('sinservicio@empresa.test'));
    }

    public function test_only_owners_receive_the_announcement(): void
    {
        $this->company('Barbería Uno', 'Dueno1@Barberia.test', $this->barber, ['email' => 'contacto@barberia.test']);
        // Mismo propietario con dos empresas: un solo correo.
        $this->company('Barbería Uno Norte', 'dueno1@barberia.test', $this->optic);
        // Empresas inactivas, sin propietario o con suscripción cancelada no reciben.
        $this->company('Barbería Inactiva', 'inactiva@barberia.test', $this->barber, ['status' => 'inactive']);
        $this->company('Sin dueño', '', $this->barber);
        $this->company('Cancelada', 'cancelada@barberia.test', $this->barber, [], 'cancelled');

        $this->post(route('announcements.store'), $this->payload())->assertRedirect();

        Mail::assertSent(SystemAnnouncementEmail::class, 1);
        Mail::assertSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('dueno1@barberia.test')
            && ! $mail->hasTo('contacto@barberia.test')
            && $mail->announcementSubject === 'Nueva agenda de citas');
        foreach (['contacto@barberia.test', 'inactiva@barberia.test', 'cancelada@barberia.test'] as $email) {
            Mail::assertNotSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo($email));
        }
    }

    public function test_records_the_sending_history(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);
        $this->company('Óptica Dos', 'dueno2@optica.test', $this->optic);

        $response = $this->post(route('announcements.store'), $this->payload(['scope' => 'selected', 'services' => ['pos', 'optic']]));

        $announcement = SystemAnnouncement::sole();
        $response->assertRedirect(route('announcements.show', $announcement));
        $this->assertSame('Nueva agenda de citas', $announcement->subject);
        $this->assertSame(['pos', 'optic'], $announcement->service_slugs);
        $this->assertSame(2, $announcement->recipients_count);
        $this->assertSame(2, $announcement->sent_count);
        $this->assertSame(0, $announcement->failed_count);
        $this->assertSame('sent', $announcement->status);
        $this->assertNotNull($announcement->completed_at);
        $this->assertSame(['dueno1@barberia.test', 'dueno2@optica.test'], collect($announcement->recipients)->pluck('email')->sort()->values()->all());

        $this->get(route('announcements.index'))->assertOk()->assertSee('Nueva agenda de citas')->assertSee('Enviado');
        $this->get(route('announcements.show', $announcement))->assertOk()->assertSee('dueno2@optica.test');
    }

    public function test_sending_is_dispatched_to_the_queue(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);

        $this->post(route('announcements.store'), $this->payload())->assertRedirect();

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendSystemAnnouncement::class);
        $this->assertSame('queued', SystemAnnouncement::sole()->status);
        Mail::assertNothingSent();
    }

    public function test_does_not_send_or_record_when_no_owner_matches(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);

        $this->post(route('announcements.store'), $this->payload(['scope' => 'selected', 'services' => ['optic']]))
            ->assertRedirect(route('announcements.create'))
            ->assertSessionHas('error');

        Mail::assertNothingSent();
        $this->assertDatabaseCount('system_announcements', 0);
    }

    public function test_validates_subject_body_and_services(): void
    {
        $this->post(route('announcements.preview'), ['subject' => '', 'body' => '', 'scope' => 'selected'])
            ->assertSessionHasErrors(['subject', 'body', 'services']);
        $this->post(route('announcements.preview'), $this->payload(['scope' => 'selected', 'services' => ['inexistente']]))
            ->assertSessionHasErrors('services.0');
    }

    public function test_editor_html_is_sanitized_before_saving(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);

        $this->post(route('announcements.store'), $this->payload([
            'body' => '<p style="color:#1769aa" onclick="alert(1)">Hola <strong>ok</strong></p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src="https://example.test/a.png" onerror="alert(1)"><img src="data:image/png;base64,AAAA">',
        ]))->assertRedirect();

        $body = SystemAnnouncement::sole()->body;
        $this->assertStringContainsString('<strong>ok</strong>', $body);
        $this->assertStringContainsString('style="color:#1769aa"', $body);
        $this->assertStringContainsString('src="https://example.test/a.png"', $body);
        foreach (['<script', 'onclick', 'onerror', 'javascript:', 'data:image'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $body);
        }
    }

    public function test_empty_editor_content_is_rejected(): void
    {
        $this->post(route('announcements.preview'), $this->payload(['body' => '<p><br></p><p>&nbsp;</p>']))
            ->assertSessionHasErrors('body');
    }

    public function test_variables_are_replaced_per_owner_and_escaped(): void
    {
        $this->company('Barbería <Uno>', 'dueno1@barberia.test', $this->barber, ['primary_admin_name' => 'Ana & Co']);

        $this->post(route('announcements.store'), $this->payload(['subject' => 'Novedades para {nombre}']))->assertRedirect();

        Mail::assertSent(SystemAnnouncementEmail::class, function (SystemAnnouncementEmail $mail) {
            return $mail->announcementSubject === 'Novedades para Ana & Co'
                && str_contains($mail->bodyHtml, 'Hola Ana &amp; Co,')
                && str_contains($mail->bodyHtml, 'Barbería &lt;Uno&gt;')
                && ! str_contains($mail->bodyHtml, '{nombre}')
                && str_contains($mail->bodyText, 'Hola Ana & Co,');
        });
    }

    public function test_send_test_only_reaches_the_given_address_and_keeps_no_history(): void
    {
        $this->company('Barbería Uno', 'dueno1@barberia.test', $this->barber);

        $this->post(route('announcements.test'), $this->payload(['test_email' => 'yo@admin.test']))
            ->assertOk()
            ->assertSee('Prueba enviada a yo@admin.test');

        Mail::assertSent(SystemAnnouncementEmail::class, 1);
        Mail::assertSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('yo@admin.test')
            && $mail->announcementSubject === '[Prueba] Nueva agenda de citas');
        Mail::assertNotSent(SystemAnnouncementEmail::class, fn ($mail) => $mail->hasTo('dueno1@barberia.test'));
        $this->assertDatabaseCount('system_announcements', 0);
    }

    public function test_send_test_requires_a_valid_address(): void
    {
        $this->post(route('announcements.test'), $this->payload(['test_email' => 'no-es-correo']))
            ->assertSessionHasErrors('test_email');
        Mail::assertNothingSent();
    }
}
