<?php

namespace App\Http\Controllers;

use App\Jobs\SendSystemAnnouncement;
use App\Mail\SystemAnnouncementEmail;
use App\Models\AnnouncementTemplate;
use App\Models\PlatformService;
use App\Models\SystemAnnouncement;
use App\Services\AnnouncementRecipients;
use App\Support\EmailHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public const SAMPLE_RECIPIENT = ['name' => 'Nombre del propietario', 'email' => 'propietario@empresa.com', 'companies' => ['Empresa de ejemplo']];

    public function __construct(private AnnouncementRecipients $recipients) {}

    public function index(): View
    {
        $announcements = SystemAnnouncement::query()->with('author')->latest()->latest('id')->paginate(20);
        $services = PlatformService::query()->pluck('name', 'slug');

        return view('announcements.index', compact('announcements', 'services'));
    }

    public function create(Request $request): View
    {
        return $this->composeView([
            'subject' => (string) $request->input('subject', ''),
            'body' => (string) $request->input('body', ''),
            'scope' => $request->input('scope') === 'selected' ? 'selected' : 'all',
            'services' => array_filter((array) $request->input('services', []), 'is_string'),
        ]);
    }

    /** @param  array{subject: string, body: string, scope: string, services: array<int, string>}  $draft */
    private function composeView(array $draft): View
    {
        $services = $this->services();
        $counts = $this->recipients->countsByService($services);
        $totalOwners = $this->recipients->resolve(null)->count();

        return view('announcements.create', [
            'services' => $services,
            'counts' => $counts,
            'totalOwners' => $totalOwners,
            'subject' => old('subject', $draft['subject']),
            'body' => old('body', $draft['body']),
            'scope' => old('scope', $draft['scope']),
            'selected' => old('services', $draft['services']),
            'templates' => AnnouncementTemplate::query()->orderBy('name')->get(['id', 'name', 'subject', 'body']),
            'variables' => EmailHtml::VARIABLES,
        ]);
    }

    public function preview(Request $request): View
    {
        return $this->previewView($this->validated($request));
    }

    /** Envía el borrador solo a la dirección indicada: no usa propietarios ni guarda historial. */
    public function sendTest(Request $request): View
    {
        $data = $this->validated($request);
        $testEmail = $request->validate(['test_email' => ['required', 'email', 'max:255']], [], ['test_email' => 'correo de prueba'])['test_email'];

        try {
            Mail::to($testEmail)->send(SystemAnnouncementEmail::forRecipient('[Prueba] '.$data['subject'], $data['body'], [
                'name' => $request->user()?->name ?? self::SAMPLE_RECIPIENT['name'],
                'email' => $testEmail,
                'companies' => self::SAMPLE_RECIPIENT['companies'],
            ]));
            $status = ['ok' => true, 'message' => "Prueba enviada a {$testEmail}. Revisa también la carpeta de spam."];
        } catch (Throwable $exception) {
            Log::warning('Falló el envío de prueba de novedades.', ['error' => $exception->getMessage()]);
            $status = ['ok' => false, 'message' => 'No se pudo enviar la prueba: '.Str::limit($exception->getMessage(), 300)];
        }

        return $this->previewView($data, $status, $testEmail);
    }

    private function previewView(array $data, ?array $testStatus = null, ?string $testEmail = null): View
    {
        $recipients = $this->recipients->resolve($data['services']);

        return view('announcements.preview', [
            'testStatus' => $testStatus,
            'testEmail' => $testEmail ?? request()->user()?->email,
            'data' => $data,
            'recipients' => $recipients,
            'serviceNames' => $this->serviceNames($data['services']),
            'emailHtml' => SystemAnnouncementEmail::forRecipient($data['subject'], $data['body'], $recipients->first() ?? self::SAMPLE_RECIPIENT)->render(),
            'sampleRecipient' => $recipients->first() ?? self::SAMPLE_RECIPIENT,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $recipients = $this->recipients->resolve($data['services']);

        if ($recipients->isEmpty()) {
            return redirect()->route('announcements.create')->withInput()
                ->with('error', 'No hay propietarios con los servicios elegidos. Ajusta los destinatarios.');
        }

        $announcement = SystemAnnouncement::create([
            'subject' => $data['subject'],
            'body' => $data['body'],
            'service_slugs' => $data['services'],
            'recipients' => $recipients->all(),
            'recipients_count' => $recipients->count(),
            'status' => 'queued',
            'created_by' => $request->user()?->id,
        ]);

        SendSystemAnnouncement::dispatch($announcement);

        return redirect()->route('announcements.show', $announcement)
            ->with('success', "Novedad en cola para {$recipients->count()} propietario(s).");
    }

    public function show(SystemAnnouncement $announcement): View
    {
        $announcement->load('author');

        return view('announcements.show', [
            'announcement' => $announcement,
            'serviceNames' => $this->serviceNames($announcement->service_slugs),
        ]);
    }

    public function duplicate(SystemAnnouncement $announcement): View
    {
        return $this->composeView([
            'subject' => $announcement->subject,
            'body' => $announcement->body,
            'scope' => $announcement->targetsAllServices() ? 'all' : 'selected',
            'services' => $announcement->service_slugs ?? [],
        ]);
    }

    /** @return array{subject: string, body: string, scope: string, services: ?array<int, string>} */
    private function validated(Request $request): array
    {
        $request->merge(['body' => EmailHtml::sanitize($request->input('body'))]);

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:'.EmailHtml::MAX_LENGTH, function (string $attribute, mixed $value, \Closure $fail) {
                if (! EmailHtml::hasContent($value)) {
                    $fail('Escribe el contenido del mensaje.');
                }
            }],
            'scope' => ['required', Rule::in(['all', 'selected'])],
            'services' => ['nullable', 'array', 'required_if:scope,selected'],
            'services.*' => ['string', Rule::exists('platform_services', 'slug')],
        ], [
            'services.required_if' => 'Elige al menos un servicio o envía a todos los servicios.',
        ], [
            'subject' => 'asunto',
            'body' => 'mensaje',
            'services' => 'servicios',
        ]);

        $data['services'] = $data['scope'] === 'all' ? null : array_values(array_unique($data['services']));

        return $data;
    }

    private function services()
    {
        return PlatformService::query()->orderByDesc('is_active')->orderBy('name')->get();
    }

    /** @return array<int, string> */
    private function serviceNames(?array $slugs): array
    {
        if (empty($slugs)) {
            return ['Todos los servicios'];
        }

        $names = PlatformService::query()->whereIn('slug', $slugs)->pluck('name', 'slug');

        return collect($slugs)->map(fn (string $slug) => $names[$slug] ?? $slug)->all();
    }
}
