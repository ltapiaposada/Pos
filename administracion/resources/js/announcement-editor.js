import { Jodit } from 'jodit/esm/index.js';
import 'jodit/esm/plugins/all.js';
import es from 'jodit/esm/langs/es.js';
import 'jodit/es2021/jodit.min.css';

Jodit.lang.es = es;

const VARIABLES = window.announcementVariables || {};

function makeEditor(textarea) {
    const editor = Jodit.make(textarea, {
        language: 'es',
        height: Number(textarea.dataset.height || 460),
        minHeight: 260,
        toolbarAdaptive: false,
        toolbarSticky: false,
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        defaultActionOnPaste: 'insert_clear_html',
        placeholder: textarea.getAttribute('placeholder') || '',
        // Las imágenes se insertan por URL pública: no hay subida de archivos.
        uploader: { insertImageAsBase64URI: false },
        filebrowser: { ajax: { url: '' } },
        buttons: [
            'paragraph', 'fontsize', 'brush', '|',
            'bold', 'italic', 'underline', 'strikethrough', '|',
            'ul', 'ol', 'align', 'indent', 'outdent', '|',
            'link', 'image', 'table', 'hr', '|',
            {
                name: 'variables',
                text: 'Variables',
                tooltip: 'Insertar un dato del propietario',
                list: VARIABLES,
                childExec(jodit, _current, { control }) {
                    const value = control?.args?.[0];
                    if (value) jodit.s.insertHTML(value);
                },
                childTemplate: (_jodit, key, value) => `<span>${key} · ${value}</span>`,
            },
            '|', 'undo', 'redo', 'eraser', 'source', 'fullsize', 'preview',
        ],
        disablePlugins: ['file', 'video', 'speech-recognize', 'ai-assistant', 'print', 'about', 'powered-by-jodit'],
    });

    textarea.joditEditor = editor;

    return editor;
}

document.querySelectorAll('textarea[data-jodit]').forEach(makeEditor);

// Plantillas en la pantalla de redactar.
const picker = document.getElementById('template-picker');
if (picker) {
    const templates = JSON.parse(document.getElementById('announcement-templates')?.textContent || '[]');
    const body = document.getElementById('body');
    const subject = document.getElementById('subject');

    document.getElementById('template-apply')?.addEventListener('click', () => {
        const template = templates.find((item) => String(item.id) === picker.value);
        if (!template) return;
        const editor = body.joditEditor;
        const current = editor ? editor.value : body.value;
        const hasText = current.replace(/<[^>]*>|&nbsp;|\s/g, '') !== '' || /<img/i.test(current);
        if (hasText && !window.confirm('Se reemplazará el contenido actual del mensaje. ¿Continuar?')) return;
        if (editor) editor.value = template.body; else body.value = template.body;
        if (template.subject && (subject.value.trim() === '' || window.confirm('¿Usar también el asunto de la plantilla?'))) {
            subject.value = template.subject;
        }
    });

    document.getElementById('save-as-template')?.addEventListener('click', (event) => {
        const name = window.prompt('Nombre de la nueva plantilla');
        if (!name || !name.trim()) {
            event.preventDefault();
            return;
        }
        document.getElementById('template-name').value = name.trim();
    });
}
