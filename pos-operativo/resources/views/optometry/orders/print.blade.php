<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Orden médica #{{ $order->id }}</title>
    <style>
        @page { margin: 7mm 8mm; }
        * { box-sizing: border-box; }
        body { color: #18221f; font-family: DejaVu Sans, Arial, sans-serif; font-size: 6.6pt; line-height: 1.25; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        .header td { vertical-align: middle; }
        .company-logo { display: block; max-height: 31px; max-width: 48px; object-fit: contain; }
        .brand-divider { border-left: 1pt solid #bd8c1c; height: 31px; margin: 0 7px; }
        .brand-name { color: #064b39; font-size: 11.7pt; font-weight: bold; letter-spacing: 1pt; line-height: 1.05; }
        .brand-document { color: #29352f; font-size: 6.3pt; letter-spacing: 1.15pt; margin-top: 3px; text-transform: uppercase; }
        .order-code { border: .65pt solid #bd8c1c; border-radius: 9pt; color: #5a4925; font-size: 5.6pt; padding: 3px 5px; text-align: center; white-space: nowrap; }
        .gold-rule { border-top: 1pt solid #c38d17; margin: 5px 0 6px; }
        .patient-box { border: .6pt solid #b48b2d; border-radius: 6pt; margin-bottom: 5px; overflow: hidden; }
        .patient-title { background: #07543f; color: #fff; font-size: 7pt; font-weight: bold; letter-spacing: .8pt; padding: 3px 8px; text-transform: uppercase; }
        .patient-fields td { padding: 3px 7px; vertical-align: bottom; }
        .label { color: #1b2822; font-size: 5.35pt; font-weight: bold; letter-spacing: .35pt; text-transform: uppercase; }
        .field { border-bottom: .38pt solid #748078; color: #17201d; font-size: 6.5pt; font-weight: bold; min-height: 10px; padding-bottom: 1px; }
        .section { margin-bottom: 5px; page-break-inside: avoid; }
        .section-tag { background: #edf5ea; border-left: 3pt solid #d49b1b; border-radius: 4pt 4pt 0 0; color: #0d503d; display: inline-block; font-size: 7pt; font-weight: bold; letter-spacing: .72pt; padding: 2px 8px 2px 6px; text-transform: uppercase; }
        .section-line { border-top: .45pt solid #c5d2c5; height: 2px; }
        .metric-card { border: .55pt solid #bbcabd; border-radius: 0 5pt 5pt 5pt; overflow: hidden; }
        .metric-title { background: #07543f; color: #fff; font-size: 6.6pt; font-weight: bold; letter-spacing: .65pt; padding: 3px 7px; text-transform: uppercase; }
        .metric-table th, .metric-table td { border: .35pt solid #bbcabd; padding: 2.5px 2px; text-align: center; }
        .metric-table th { background: #edf4ed; color: #154e3e; font-size: 5.2pt; font-weight: bold; letter-spacing: .16pt; text-transform: uppercase; }
        .metric-table .eye-label { background: #f7faf6; color: #1c2b24; font-weight: bold; }
        .split { table-layout: fixed; }
        .split > tbody > tr > td { vertical-align: top; width: 50%; }
        .split > tbody > tr > td:first-child { padding-right: 3px; }
        .split > tbody > tr > td:last-child { padding-left: 3px; }
        .summary { border: .55pt solid #bbcabd; border-radius: 0 5pt 5pt 5pt; overflow: hidden; }
        .summary td { border-right: .35pt solid #bbcabd; padding: 3px 6px; vertical-align: top; }
        .summary td:last-child { border-right: 0; }
        .summary-label { color: #0d503d; font-size: 5.1pt; font-weight: bold; letter-spacing: .3pt; text-transform: uppercase; }
        .summary-value { font-size: 6.15pt; margin-top: 1px; }
        .diagnosis { border: .55pt solid #bbcabd; border-radius: 0 5pt 5pt 5pt; overflow: hidden; }
        .diagnosis th { background: #07543f; color: #fff; font-size: 5.25pt; letter-spacing: .25pt; padding: 3px 6px; text-align: left; text-transform: uppercase; }
        .diagnosis td { border-top: .35pt solid #bbcabd; padding: 3px 6px; vertical-align: top; }
        .note { border: .55pt solid #bbcabd; border-radius: 0 5pt 5pt 5pt; min-height: 21px; padding: 4px 7px; white-space: pre-line; }
        .signature { border-top: .5pt solid #56635b; margin-left: auto; margin-top: 10px; padding-top: 3px; text-align: center; width: 160px; }
        .signature-name { color: #07543f; font-size: 6.4pt; font-weight: bold; }
        .footer { border-top: .8pt solid #c38d17; color: #334139; font-size: 5.3pt; letter-spacing: .42pt; margin-top: 6px; padding-top: 3px; text-transform: uppercase; }
    </style>
</head>
<body>
@php
    $companyName = $business['name'] ?? 'Orden médica';
    $professional = $order->professional_name ?: ($order->createdBy?->name ?: 'Profesional de optometría');
    $value = static fn ($item) => filled($item) ? $item : '—';
    $diagnosisCode = $order->diagnosis && preg_match('/^([A-Z]\d+[A-Z0-9.]*)\s*[·-]?\s*/u', $order->diagnosis, $match) ? $match[1] : '—';
@endphp

<table class="header"><tr>
    @if ($logoDataUri)
        <td style="width:56px"><img class="company-logo" src="{{ $logoDataUri }}" alt="Logo de {{ $companyName }}"></td>
        <td style="width:2px"><div class="brand-divider"></div></td>
    @endif
    <td><div class="brand-name">{{ mb_strtoupper($companyName) }}</div><div class="brand-document">Orden médica de optometría</div></td>
    <td style="width:112px"><div class="order-code">ORD-OPT-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</div></td>
</tr></table>
<div class="gold-rule"></div>

<div class="patient-box">
    <div class="patient-title">Datos de la orden</div>
    <table class="patient-fields">
        <tr><td style="width:60%"><div class="label">Paciente</div><div class="field">{{ $value($order->customer?->name) }}</div></td><td style="width:40%"><div class="label">Fecha</div><div class="field">{{ $order->ordered_at->format('d/m/Y · h:i a') }}</div></td></tr>
        <tr><td><div class="label">Documento</div><div class="field">{{ $value($order->customer?->document) }}</div></td><td><div class="label">Historia clínica</div><div class="field">{{ $order->clinicalRecord ? '#'.$order->clinicalRecord->id : 'Sin historia relacionada' }}</div></td></tr>
    </table>
</div>

<div class="section"><div class="section-tag">Agudeza visual sin corrección</div><div class="section-line"></div><div class="metric-card"><table class="metric-table"><tr><th>Medición</th><th>OD</th><th>OI</th></tr><tr><td class="eye-label">AV SC VL</td><td>{{ $value($order->av_sc_vl_od) }}</td><td>{{ $value($order->av_sc_vl_oi) }}</td></tr><tr><td class="eye-label">AV SC VP</td><td>{{ $value($order->av_sc_vp_od) }}</td><td>{{ $value($order->av_sc_vp_oi) }}</td></tr></table></div></div>

<div class="section"><div class="section-tag">Fórmula óptica final</div><div class="section-line"></div><div class="metric-card"><table class="metric-table"><tr><th>Ojo</th><th>Esfera</th><th>Cilindro</th><th>Eje</th><th>AV CC VL</th><th>ADD</th><th>AV CC VP</th></tr><tr><td class="eye-label">OD</td><td>{{ $value($order->sphere_od) }}</td><td>{{ $value($order->cylinder_od) }}</td><td>{{ $value($order->axis_od) }}</td><td>{{ $value($order->av_cc_vl_od) }}</td><td>{{ $value($order->add_od) }}</td><td>{{ $value($order->av_cc_vp_od) }}</td></tr><tr><td class="eye-label">OI</td><td>{{ $value($order->sphere_oi) }}</td><td>{{ $value($order->cylinder_oi) }}</td><td>{{ $value($order->axis_oi) }}</td><td>{{ $value($order->av_cc_vl_oi) }}</td><td>{{ $value($order->add_oi) }}</td><td>{{ $value($order->av_cc_vp_oi) }}</td></tr></table></div></div>

<div class="section"><div class="section-tag">Especificaciones</div><div class="section-line"></div><table class="summary"><tr><td style="width:28%"><div class="summary-label">DP</div><div class="summary-value">{{ $value($order->pupillary_distance) }}</div></td><td><div class="summary-label">Tipo de lente</div><div class="summary-value">{{ $value($order->lens_type) }}</div></td></tr></table></div>

<div class="section"><div class="section-tag">Diagnóstico (CIE-10)</div><div class="section-line"></div><table class="diagnosis"><tr><th style="width:29%">Código</th><th>Diagnóstico</th></tr><tr><td>{{ $diagnosisCode }}</td><td>{{ $value($order->diagnosis) }}</td></tr></table></div>
<div class="section"><div class="section-tag">Indicaciones</div><div class="section-line"></div><div class="note">{{ $value($order->prescription_details) }}</div></div>
<div class="section"><div class="section-tag">Uso y observaciones</div><div class="section-line"></div><table class="split"><tr><td><div class="note"><strong>Uso:</strong><br>{{ $value($order->usage_instructions) }}</div></td><td><div class="note"><strong>Observaciones:</strong><br>{{ $value($order->observations) }}</div></td></tr></table></div>

<div class="signature"><div class="signature-name">{{ $professional }}</div><div>{{ $order->professional_license ?: 'Registro profesional no registrado' }}</div></div>
<table class="footer"><tr><td>Orden médica de optometría</td><td style="text-align:center">Pág. 1 de 1</td><td style="text-align:right">ORD-OPT-{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</td></tr></table>
</body>
</html>
