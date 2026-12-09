<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Historia clínica #{{ $record->id }}</title>
    <style>
        @page { margin: 7mm 10mm; }
        * { box-sizing: border-box; }
        body { color: #18221f; font-family: DejaVu Sans, Arial, sans-serif; font-size: 7.2pt; line-height: 1.25; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .header td { vertical-align: middle; }
        .company-logo { display: block; max-height: 42px; max-width: 68px; object-fit: contain; }
        .brand-divider { border-left: 1.2pt solid #bd8c1c; height: 39px; margin: 0 10px; }
        .brand-name { color: #064b39; font-size: 16pt; font-weight: bold; letter-spacing: 1.35pt; line-height: 1.05; }
        .brand-document { color: #28332f; font-size: 8pt; letter-spacing: 1.55pt; margin-top: 3px; text-transform: uppercase; }
        .code { border: .7pt solid #bd8c1c; border-radius: 10pt; color: #5a4925; font-size: 6.4pt; padding: 4px 7px; text-align: center; white-space: nowrap; }
        .gold-rule { border-top: 1.25pt solid #c38d17; margin: 6px 0 7px; }
        .patient-box { border: .7pt solid #b48b2d; border-radius: 7pt; margin-bottom: 7px; overflow: hidden; }
        .ribbon { border-collapse: separate; border-spacing: 0; margin-bottom: 0; }
        .ribbon-main { background: #07543f; color: #fff; font-size: 8.7pt; font-weight: bold; letter-spacing: 1pt; padding: 4px 11px; text-transform: uppercase; width: 30%; }
        .ribbon-cut { background: #f9fbf8; border-bottom: .4pt solid #d4dfd3; border-left: 9pt solid #07543f; width: 2%; }
        .ribbon-fill { background: #f9fbf8; border-bottom: .4pt solid #d4dfd3; }
        .patient-fields td { padding: 4px 11px; vertical-align: bottom; }
        .label { color: #1b2822; font-size: 6.15pt; font-weight: bold; letter-spacing: .42pt; text-transform: uppercase; }
        .field { border-bottom: .42pt solid #718078; color: #17201d; font-size: 7.5pt; font-weight: bold; min-height: 12px; padding: 0 1px 1px; }
        .section { margin-bottom: 5px; page-break-inside: avoid; }
        .section-tag { background: #edf5ea; border-left: 4pt solid #d49b1b; border-radius: 5pt 5pt 0 0; color: #0d503d; display: inline-block; font-size: 8.4pt; font-weight: bold; letter-spacing: .9pt; padding: 3px 11px 3px 8px; text-transform: uppercase; }
        .section-line { border-top: .55pt solid #c5d2c5; height: 3px; }
        .note-box { border: .6pt solid #c2d1c2; border-radius: 0 6pt 6pt 6pt; min-height: 28px; padding: 5px 10px; white-space: pre-line; }
        .antecedents { border: .6pt solid #c2d1c2; border-radius: 0 6pt 6pt 6pt; padding: 5px 10px; }
        .antecedents td { padding: 2px 7px 2px 0; vertical-align: top; }
        .antecedent-label { color: #0d503d; display: block; font-size: 6.15pt; font-weight: bold; letter-spacing: .35pt; margin-bottom: 2px; text-transform: uppercase; }
        .gold-divider { border-top: .65pt solid #c99520; height: 7px; margin: 7px 18% 5px; position: relative; }
        .gold-divider span { background: #c99520; border: 1.5pt solid #fff; border-radius: 50%; height: 9px; left: 50%; margin-left: -4px; position: absolute; top: -5px; width: 9px; }
        .split { table-layout: fixed; }
        .split > tbody > tr > td { vertical-align: top; width: 50%; }
        .split > tbody > tr > td:first-child { padding-right: 4px; }
        .split > tbody > tr > td:last-child { padding-left: 4px; }
        .metric-card { border: .6pt solid #bbcabd; border-radius: 0 6pt 6pt 6pt; overflow: hidden; }
        .metric-title { background: #07543f; color: #fff; font-size: 8.1pt; font-weight: bold; letter-spacing: .85pt; padding: 4px 9px; text-transform: uppercase; }
        .metric-table th, .metric-table td { border: .4pt solid #bbcabd; padding: 3px 4px; text-align: center; }
        .metric-table th { background: #edf4ed; color: #154e3e; font-size: 6.1pt; font-weight: bold; letter-spacing: .25pt; text-transform: uppercase; }
        .metric-table .eye-label { background: #f7faf6; color: #1c2b24; font-weight: bold; width: 14%; }
        .metric-table .value { min-height: 13px; }
        .refraction-tag { margin-top: 2px; }
        .supplements { margin-top: 4px; }
        .supplements td { padding: 1px 6px; text-align: center; }
        .supplements strong { color: #0d503d; }
        .lens-box { border: .6pt solid #bbcabd; border-radius: 0 6pt 6pt 6pt; padding: 5px 10px; }
        .lens-box td { padding: 1px 5px 1px 0; }
        .diagnosis { border: .6pt solid #bbcabd; border-radius: 0 6pt 6pt 6pt; overflow: hidden; }
        .diagnosis th { background: #07543f; color: #fff; font-size: 6.25pt; letter-spacing: .35pt; padding: 4px 8px; text-align: left; text-transform: uppercase; }
        .diagnosis td { border-top: .4pt solid #bbcabd; padding: 4px 8px; vertical-align: top; }
        .line-box { border: .6pt solid #bbcabd; border-radius: 0 6pt 6pt 6pt; min-height: 23px; padding: 5px 10px; white-space: pre-line; }
        .compact-title { color: #0d503d; font-size: 6.15pt; font-weight: bold; letter-spacing: .35pt; margin-bottom: 3px; text-transform: uppercase; }
        .signature { border-top: .6pt solid #56635b; margin-left: auto; margin-top: 8px; padding-top: 3px; text-align: center; width: 205px; }
        .signature-name { color: #07543f; font-size: 7.3pt; font-weight: bold; }
        .footer { border-top: 1pt solid #c38d17; color: #334139; font-size: 6.2pt; letter-spacing: .5pt; margin-top: 4px; padding-top: 4px; text-transform: uppercase; }
        .no-print { margin-top: 13px; text-align: center; }
        .print-btn { background: #07543f; border: 0; border-radius: 4px; color: #fff; cursor: pointer; font-weight: bold; padding: 8px 13px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
@php
    $customer = $record->customer;
    $profile = $customer?->optometryProfile;
    $companyName = $business['name'] ?? 'Historia clínica';
    $professional = $record->professional_name ?: ($record->createdBy?->name ?: 'Profesional de optometría');
    $dateOfBirth = $profile?->birth_date;
    $age = $dateOfBirth ? $dateOfBirth->age.' años' : 'Sin registro';
    $value = static fn ($item) => filled($item) ? $item : '—';
    $diagnosisCode = $record->diagnosis && preg_match('/^([A-Z]\d+[A-Z0-9.]*)\s*[·-]?\s*/u', $record->diagnosis, $match) ? $match[1] : '—';
@endphp

<table class="header"><tr>
    @if ($logoDataUri)
        <td style="width:76px"><img class="company-logo" src="{{ $logoDataUri }}" alt="Logo de {{ $companyName }}"></td>
        <td style="width:2px"><div class="brand-divider"></div></td>
    @endif
    <td><div class="brand-name">{{ mb_strtoupper($companyName) }}</div><div class="brand-document">Historia clínica de optometría</div></td>
    <td style="width:145px"><div class="code">HC-OPT-{{ str_pad((string) $record->id, 4, '0', STR_PAD_LEFT) }} · VERSIÓN 1.0</div></td>
</tr></table>
<div class="gold-rule"></div>

<div class="patient-box">
    <table class="ribbon"><tr><td class="ribbon-main">Datos del paciente</td><td class="ribbon-cut"></td><td class="ribbon-fill"></td></tr></table>
    <table class="patient-fields">
        <tr><td style="width:60%"><div class="label">Nombre completo</div><div class="field">{{ $value($customer?->name) }}</div></td><td style="width:40%"><div class="label">Fecha de atención</div><div class="field">{{ $record->examined_at->format('d/m/Y · h:i a') }}</div></td></tr>
        <tr><td><div class="label">Documento</div><div class="field">{{ $value($customer?->document) }}</div></td><td><div class="label">Fecha de nacimiento · Edad</div><div class="field">{{ $dateOfBirth?->format('d/m/Y') ?? 'Sin registro' }} · {{ $age }}</div></td></tr>
        <tr><td><div class="label">Teléfono</div><div class="field">{{ $value($customer?->phone) }}</div></td><td><div class="label">Dirección</div><div class="field">{{ $value($customer?->address) }}</div></td></tr>
    </table>
</div>

<div class="section"><div class="section-tag">Motivo de consulta</div><div class="section-line"></div><div class="note-box">{{ $value($record->reason_for_consultation) }}</div></div>
<div class="section"><div class="section-tag">Antecedentes personales</div><div class="section-line"></div><div class="antecedents"><table><tr><td style="width:50%"><span class="antecedent-label">Antecedentes médicos</span>{{ $value($record->medical_history) }}</td><td><span class="antecedent-label">Antecedentes oculares</span>{{ $value($record->ocular_history) }}</td></tr></table></div></div>

<div class="gold-divider"><span></span></div>
<table class="split"><tr>
    <td><div class="metric-card"><div class="metric-title">Rx anterior</div><table class="metric-table"><tr><th>Ojo</th><th>Fórmula</th></tr><tr><td class="eye-label">OD</td><td class="value">{{ $value($record->previous_rx_od) }}</td></tr><tr><td class="eye-label">OI</td><td class="value">{{ $value($record->previous_rx_oi) }}</td></tr></table></div></td>
    <td><div class="metric-card"><div class="metric-title">Agudeza visual</div><table class="metric-table"><tr><th>Medición</th><th>OD</th><th>OI</th><th>AO</th><th>PH</th></tr><tr><td class="eye-label">SC · VL</td><td class="value">{{ $value($record->av_sc_vl_od) }}</td><td class="value">{{ $value($record->av_sc_vl_oi) }}</td><td class="value">{{ $value($record->av_sc_vl_ao) }}</td><td class="value">{{ $value($record->pinhole) }}</td></tr><tr><td class="eye-label">SC · VP</td><td class="value">{{ $value($record->av_sc_vp_od) }}</td><td class="value">{{ $value($record->av_sc_vp_oi) }}</td><td class="value">{{ $value($record->av_sc_vp_ao) }}</td><td class="value">{{ $value($record->dominant_eye) }}</td></tr></table></div></td>
</tr></table>

<div class="section refraction-tag"><div class="section-tag">Refracción</div><div class="section-line"></div></div>
<table class="split"><tr>
    <td><div class="metric-card"><div class="metric-title">Subjetivo</div><table class="metric-table"><tr><th>Ojo</th><th>Valor</th></tr><tr><td class="eye-label">OD</td><td class="value">{{ $value($record->subjective_od ?: $record->refraction_od) }}</td></tr><tr><td class="eye-label">OI</td><td class="value">{{ $value($record->subjective_oi ?: $record->refraction_oi) }}</td></tr></table></div></td>
    <td><div class="metric-card"><div class="metric-title">Rx final</div><table class="metric-table"><tr><th>Ojo</th><th>Valor</th></tr><tr><td class="eye-label">OD</td><td class="value">{{ $value($record->final_rx_od) }}</td></tr><tr><td class="eye-label">OI</td><td class="value">{{ $value($record->final_rx_oi) }}</td></tr></table></div></td>
</tr></table>
<table class="supplements"><tr><td><strong>AV:</strong> {{ $value($record->final_av) }}</td><td><strong>ADD:</strong> {{ $value($record->add_power) }}</td><td><strong>DP:</strong> {{ $value($record->pupillary_distance) }}</td></tr></table>

<div class="section"><div class="section-tag">Tipo de lente</div><div class="section-line"></div><div class="lens-box"><strong>Tipo de lente registrado:</strong> {{ $value($record->lens_type) }}</div></div>

<div class="section"><div class="section-tag">Diagnóstico (CIE-10)</div><div class="section-line"></div><table class="diagnosis"><tr><th style="width:27%">Código CIE-10</th><th>Descripción / diagnóstico clínico</th></tr><tr><td>{{ $diagnosisCode }}</td><td>{{ $value($record->diagnosis) }}</td></tr></table></div>
<div class="section"><div class="section-tag">Examen y plan de tratamiento</div><div class="section-line"></div><table class="split"><tr><td><div class="line-box"><div class="compact-title">Examen</div>{{ $value($record->examination) }}</div></td><td><div class="line-box"><div class="compact-title">Plan de tratamiento</div>{{ $value($record->treatment_plan) }}</div></td></tr></table></div>
<div class="section"><div class="section-tag">Seguimiento clínico</div><div class="section-line"></div><table class="split"><tr><td><div class="line-box"><div class="compact-title">Conducta</div>{{ $value($record->conduct) }}</div></td><td><div class="line-box"><div class="compact-title">Observaciones</div>{{ $value($record->observations) }}</div></td></tr></table></div>

<div class="signature"><div class="signature-name">{{ $professional }}</div><div>{{ $record->professional_license ?: 'Registro profesional no registrado' }}</div></div>
<table class="footer"><tr><td>Historia clínica de optometría</td><td style="text-align:center">Pág. 1 de 1</td><td style="text-align:right">Código: HC-OPT-{{ str_pad((string) $record->id, 4, '0', STR_PAD_LEFT) }}</td></tr></table>

@if (empty($pdf))
    <div class="no-print"><button class="print-btn" onclick="window.print()">Imprimir historia clínica</button></div>
@endif
</body>
</html>
