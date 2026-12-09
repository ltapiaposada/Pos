@csrf
@php
    $selectedPatientId = (int) old('customer_id', $order->customer_id ?? $selectedPatientId ?? 0);
    $selectedPatient = $patients->firstWhere('id', $selectedPatientId);
    $patientSearchLabel = $selectedPatient
        ? trim($selectedPatient->name.($selectedPatient->document ? ' - '.$selectedPatient->document : ''))
        : '';
    $initialClinicalRecordId = (int) old('clinical_record_id', $order->clinical_record_id ?? $selectedClinicalRecordId ?? 0);
    $initialClinicalRecord = $clinicalRecords->firstWhere('id', $initialClinicalRecordId);
    $initialClinicalRecordLabel = $initialClinicalRecord
        ? '#'.$initialClinicalRecord->id.' - '.optional($initialClinicalRecord->examined_at)->format('d/m/Y H:i').' - '.\Illuminate\Support\Str::limit((string) $initialClinicalRecord->reason_for_consultation, 60)
        : null;
@endphp

<div
    x-data="{
        patients: @js($patients->map(fn ($patient) => [
            'id' => $patient->id,
            'name' => $patient->name,
            'document' => $patient->document,
            'label' => trim($patient->name.($patient->document ? ' - '.$patient->document : '')),
        ])->values()->all()),
        clinicalRecords: @js($clinicalRecords->map(fn ($clinicalRecord) => [
            'id' => $clinicalRecord->id,
            'customer_id' => $clinicalRecord->customer_id,
            'label' => '#'.$clinicalRecord->id.' - '.optional($clinicalRecord->examined_at)->format('d/m/Y H:i').' - '.\Illuminate\Support\Str::limit((string) $clinicalRecord->reason_for_consultation, 60),
        ])->values()->all()),
        patientId: @js($selectedPatientId ? (string) $selectedPatientId : ''),
        patientSearch: @js($patientSearchLabel),
        filteredPatients: [],
        patientDropdownOpen: false,
        initialClinicalRecordId: @js($initialClinicalRecordId ? (string) $initialClinicalRecordId : ''),
        initialClinicalRecordCustomerId: @js($initialClinicalRecord?->customer_id ? (string) $initialClinicalRecord->customer_id : ''),
        clinicalRecordId: @js($initialClinicalRecordId ? (string) $initialClinicalRecordId : ''),
        init() {
            this.filterPatients();
            this.ensureClinicalRecordMatchesPatient();
            this.$nextTick(() => {
                if (this.initialClinicalRecordId !== '') {
                    this.clinicalRecordId = this.initialClinicalRecordId;
                }
            });
        },
        get filteredClinicalRecords() {
            if (!this.patientId) {
                return [];
            }
            return this.clinicalRecords.filter((clinicalRecord) => String(clinicalRecord.customer_id) === String(this.patientId));
        },
        filterPatients() {
            const term = String(this.patientSearch || '').trim().toLowerCase();
            if (term === '') {
                this.filteredPatients = this.patients.slice(0, 8);
                return;
            }
            this.filteredPatients = this.patients
                .filter((patient) => patient.label.toLowerCase().includes(term))
                .slice(0, 8);
        },
        selectPatient(patient) {
            const previousPatientId = this.patientId;
            this.patientId = String(patient.id);
            this.patientSearch = patient.label;
            this.patientDropdownOpen = false;
            this.filterPatients();
            if (String(previousPatientId) !== String(this.patientId)) {
                this.ensureClinicalRecordMatchesPatient();
            }
        },
        clearIfMismatch() {
            const exact = this.patients.find((patient) => patient.label === this.patientSearch);
            if (exact) {
                const previousPatientId = this.patientId;
                this.patientId = String(exact.id);
                if (String(previousPatientId) !== String(this.patientId)) {
                    this.ensureClinicalRecordMatchesPatient();
                }
                return;
            }
            this.patientId = '';
            this.clinicalRecordId = '';
        },
        ensureClinicalRecordMatchesPatient() {
            if (!this.filteredClinicalRecords.some((clinicalRecord) => String(clinicalRecord.id) === String(this.clinicalRecordId))) {
                this.clinicalRecordId = '';
            }
        },
    }"
    class="form-grid"
>
    <div class="relative" @click.outside="patientDropdownOpen = false">
        <label class="field-label">Paciente</label>
        <input type="hidden" name="customer_id" x-model="patientId">
        <input
            x-model="patientSearch"
            @focus="patientDropdownOpen = true; filterPatients()"
            @input="patientDropdownOpen = true; filterPatients(); clearIfMismatch()"
            @blur="clearIfMismatch()"
            class="input input-bordered w-full"
            placeholder="Busca por nombre o documento"
            autocomplete="off"
            required
        >
        <div
            x-show="patientDropdownOpen"
            x-cloak
            class="absolute z-40 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-base-300 bg-base-100 shadow-lg"
            style="display: none;"
        >
            <template x-for="patient in filteredPatients" :key="patient.id">
                <button
                    type="button"
                    @click="selectPatient(patient)"
                    class="w-full px-3 py-2 text-left text-sm hover:bg-base-200"
                    x-text="patient.label"
                ></button>
            </template>
            <div x-show="filteredPatients.length === 0" class="px-3 py-2 text-xs text-base-content/60">Sin coincidencias.</div>
        </div>
        @error('customer_id')
            <p class="mt-1 text-xs text-error">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label class="field-label">Fecha y hora</label>
        <input type="datetime-local" name="ordered_at" value="{{ old('ordered_at', optional($order->ordered_at ?? null)->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" class="input input-bordered w-full" required>
    </div>
    <div>
        <label class="field-label">Estado</label>
        <select name="status" class="select select-bordered w-full" required>
            @foreach ($statusOptions as $statusValue => $statusLabel)
                <option value="{{ $statusValue }}" @selected(old('status', $order->status ?? \App\Models\MedicalOrder::STATUS_ACTIVE) === $statusValue)>{{ $statusLabel }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="field-label">Historia clinica relacionada</label>
        <select name="clinical_record_id" x-ref="clinicalRecord" x-model="clinicalRecordId" class="select select-bordered w-full">
            <option value="">Sin historia relacionada</option>
            @if ($initialClinicalRecord)
                <option
                    value="{{ $initialClinicalRecord->id }}"
                    selected
                    :disabled="String(patientId) !== String(initialClinicalRecordCustomerId)"
                    :hidden="String(patientId) !== String(initialClinicalRecordCustomerId)"
                >{{ $initialClinicalRecordLabel }}</option>
            @endif
            <template x-for="clinicalRecord in filteredClinicalRecords.filter((clinicalRecord) => String(clinicalRecord.id) !== String(initialClinicalRecordId))" :key="clinicalRecord.id">
                <option
                    :value="String(clinicalRecord.id)"
                    :selected="String(clinicalRecord.id) === String(clinicalRecordId)"
                    x-text="clinicalRecord.label"
                ></option>
            </template>
        </select>
        <p class="mt-1 text-xs text-base-content/60">Se muestran solo las historias del paciente seleccionado.</p>
    </div>
    <div class="sm:col-span-2 rounded-xl border border-base-300 p-4">
        <h3 class="mb-3 font-semibold">Fórmula optométrica</h3>
        <div class="grid gap-3 sm:grid-cols-4"><div><label class="field-label">AV SC VL OD</label><input name="av_sc_vl_od" value="{{ old('av_sc_vl_od', $order->av_sc_vl_od ?? '') }}" class="input input-bordered w-full"></div><div><label class="field-label">AV SC VL OI</label><input name="av_sc_vl_oi" value="{{ old('av_sc_vl_oi', $order->av_sc_vl_oi ?? '') }}" class="input input-bordered w-full"></div><div><label class="field-label">AV SC VP OD</label><input name="av_sc_vp_od" value="{{ old('av_sc_vp_od', $order->av_sc_vp_od ?? '') }}" class="input input-bordered w-full"></div><div><label class="field-label">AV SC VP OI</label><input name="av_sc_vp_oi" value="{{ old('av_sc_vp_oi', $order->av_sc_vp_oi ?? '') }}" class="input input-bordered w-full"></div></div>
        <div class="mt-4 overflow-x-auto"><table class="table table-sm"><thead><tr><th>Ojo</th><th>Esfera</th><th>Cilindro</th><th>Eje</th><th>AV CC VL</th><th>ADD</th><th>AV CC VP</th></tr></thead><tbody>@foreach(['od' => 'Derecho', 'oi' => 'Izquierdo'] as $eye => $label)<tr><td>{{ $label }}</td><td><input name="sphere_{{ $eye }}" value="{{ old('sphere_'.$eye, $order->{'sphere_'.$eye} ?? '') }}" class="input input-bordered input-sm w-24"></td><td><input name="cylinder_{{ $eye }}" value="{{ old('cylinder_'.$eye, $order->{'cylinder_'.$eye} ?? '') }}" class="input input-bordered input-sm w-24"></td><td><input name="axis_{{ $eye }}" value="{{ old('axis_'.$eye, $order->{'axis_'.$eye} ?? '') }}" class="input input-bordered input-sm w-20"></td><td><input name="av_cc_vl_{{ $eye }}" value="{{ old('av_cc_vl_'.$eye, $order->{'av_cc_vl_'.$eye} ?? '') }}" class="input input-bordered input-sm w-24"></td><td><input name="add_{{ $eye }}" value="{{ old('add_'.$eye, $order->{'add_'.$eye} ?? '') }}" class="input input-bordered input-sm w-20"></td><td><input name="av_cc_vp_{{ $eye }}" value="{{ old('av_cc_vp_'.$eye, $order->{'av_cc_vp_'.$eye} ?? '') }}" class="input input-bordered input-sm w-24"></td></tr>@endforeach</tbody></table></div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2"><div><label class="field-label">DP</label><input name="pupillary_distance" value="{{ old('pupillary_distance', $order->pupillary_distance ?? '') }}" class="input input-bordered w-full"></div><div><label class="field-label">Tipo de lente</label><input name="lens_type" value="{{ old('lens_type', $order->lens_type ?? '') }}" class="input input-bordered w-full"></div></div>
    </div>
    <div class="sm:col-span-2">
        <label class="field-label">Detalle adicional de la fórmula</label>
        <textarea name="prescription_details" rows="3" class="textarea textarea-bordered w-full">{{ old('prescription_details', $order->prescription_details ?? '') }}</textarea>
    </div>
    <div class="sm:col-span-2"><label class="field-label" for="order-diagnosis">Diagnóstico (CIE-10)</label><input id="order-diagnosis" name="diagnosis" list="optometry-diagnoses" value="{{ old('diagnosis', $order->diagnosis ?? '') }}" class="input input-bordered w-full" placeholder="Busca por código o diagnóstico"><p class="mt-1 text-xs text-base-content/60">Selecciona un diagnóstico del catálogo o escribe uno adicional.</p><datalist id="optometry-diagnoses">@foreach($diagnoses as $diagnosis)<option value="{{ $diagnosis->label }}">{{ $diagnosis->category }}</option>@endforeach</datalist></div>
    <div class="sm:col-span-2">
        <label class="field-label">Instrucciones de uso</label>
        <textarea name="usage_instructions" rows="4" class="textarea textarea-bordered w-full">{{ old('usage_instructions', $order->usage_instructions ?? '') }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="field-label">Observaciones</label>
        <textarea name="observations" rows="4" class="textarea textarea-bordered w-full">{{ old('observations', $order->observations ?? '') }}</textarea>
    </div>
    <div>
        <label class="field-label">Profesional</label>
        <input name="professional_name" value="{{ old('professional_name', $order->professional_name ?? auth()->user()->name) }}" class="input input-bordered w-full">
    </div>
    <div>
        <label class="field-label">Registro profesional</label>
        <input name="professional_license" value="{{ old('professional_license', $order->professional_license ?? '') }}" class="input input-bordered w-full">
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <a href="{{ route('optometry.orders.index') }}" class="btn btn-outline">Cancelar</a>
</div>
