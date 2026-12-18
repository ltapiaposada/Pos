<?php

namespace App\Http\Controllers;

use App\Mail\SystemAnnouncementEmail;
use App\Models\AnnouncementTemplate;
use App\Services\AnnouncementRecipients;
use App\Support\EmailHtml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnnouncementTemplateController extends Controller
{
    /** Destinatario de ejemplo para ver la plantilla sin elegir un propietario real. */
    public const SAMPLE_RECIPIENT = ['name' => 'María Pérez', 'email' => 'maria@ejemplo.com', 'companies' => ['Empresa de ejemplo']];

    public function __construct(private AnnouncementRecipients $recipients) {}

    public function index(): View
    {
        $templates = AnnouncementTemplate::query()->with(['author', 'editor'])->orderBy('name')->get();

        return view('announcements.templates.index', compact('templates'));
    }

    public function create(): View
    {
        return view('announcements.templates.form', ['template' => new AnnouncementTemplate()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $template = AnnouncementTemplate::create([
            ...$this->validated($request),
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);

        // Guardada desde la pantalla de redactar: se vuelve allí con el borrador intacto.
        if ($request->boolean('from_compose')) {
            return redirect()->route('announcements.create')
                ->withInput($request->only('subject', 'body', 'scope', 'services'))
                ->with('success', "Plantilla «{$template->name}» guardada.");
        }

        return redirect()->route('announcements.templates.index')->with('success', "Plantilla «{$template->name}» creada.");
    }

    public function edit(AnnouncementTemplate $template): View
    {
        return view('announcements.templates.form', compact('template'));
    }

    public function update(Request $request, AnnouncementTemplate $template): RedirectResponse
    {
        $template->update([...$this->validated($request, $template), 'updated_by' => $request->user()?->id]);

        return redirect()->route('announcements.templates.index')->with('success', "Plantilla «{$template->name}» actualizada.");
    }

    /** Cómo se ve el correo de una plantilla guardada. */
    public function show(Request $request, AnnouncementTemplate $template): View
    {
        return $this->previewView($request, $template->name, (string) $template->subject, $template->body, $template);
    }

    /** Cómo se ve lo que hay en el editor, sin guardarlo. */
    public function previewDraft(Request $request): View
    {
        $template = $request->filled('template_id') ? AnnouncementTemplate::find($request->integer('template_id')) : null;

        return $this->previewView(
            $request,
            trim((string) $request->input('name')) ?: 'Plantilla sin guardar',
            (string) $request->input('subject', ''),
            EmailHtml::sanitize($request->input('body')),
            $template,
            true,
        );
    }

    private function previewView(Request $request, string $name, string $subject, string $body, ?AnnouncementTemplate $template, bool $draft = false): View
    {
        $owners = $this->recipients->resolve(null)->values();
        $viewAs = (string) $request->input('como', '');
        $recipient = $owners->firstWhere('email', $viewAs) ?? self::SAMPLE_RECIPIENT;
        $subject = trim($subject) !== '' ? $subject : 'Asunto de la novedad';

        return view('announcements.templates.preview', [
            'name' => $name,
            'subject' => $subject,
            'body' => $body,
            'template' => $template,
            'draft' => $draft,
            'owners' => $owners,
            'recipient' => $recipient,
            'viewAs' => $recipient === self::SAMPLE_RECIPIENT ? '' : $recipient['email'],
            'renderedSubject' => trim(EmailHtml::personalize($subject, $recipient, false)),
            'emailHtml' => SystemAnnouncementEmail::forRecipient($subject, $body, $recipient)->render(),
        ]);
    }

    public function destroy(AnnouncementTemplate $template): RedirectResponse
    {
        $template->delete();

        return redirect()->route('announcements.templates.index')->with('success', "Plantilla «{$template->name}» eliminada.");
    }

    /** @return array{name: string, subject: ?string, body: string} */
    private function validated(Request $request, ?AnnouncementTemplate $template = null): array
    {
        $request->merge(['body' => EmailHtml::sanitize($request->input('body'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('announcement_templates', 'name')->ignore($template?->id)],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:'.EmailHtml::MAX_LENGTH, function (string $attribute, mixed $value, \Closure $fail) {
                if (! EmailHtml::hasContent($value)) {
                    $fail('El contenido de la plantilla está vacío.');
                }
            }],
        ], [
            'name.unique' => 'Ya existe una plantilla con ese nombre.',
        ], [
            'name' => 'nombre',
            'subject' => 'asunto',
            'body' => 'contenido',
        ]);

        return ['name' => trim($data['name']), 'subject' => $data['subject'] ?? null, 'body' => $data['body']];
    }
}
