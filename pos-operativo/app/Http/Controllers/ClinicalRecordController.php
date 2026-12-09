<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClinicalRecordRequest;
use App\Models\ClinicalRecord;
use App\Models\CompanyAsset;
use App\Models\Customer;
use App\Models\OptometryDiagnosis;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClinicalRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = ClinicalRecord::query()->with('customer')->latest('examined_at');

        if ($search = trim((string) $request->get('q', ''))) {
            $query->whereHas('customer', function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('document', 'like', "%{$search}%");
            });
        }

        $records = $query->paginate(15)->withQueryString();

        return view('optometry.records.index', compact('records'));
    }

    public function create(Request $request)
    {
        $patients = Customer::query()
            ->optometryPatients()
            ->orderBy('name')
            ->get(['id', 'name', 'document']);
        $selectedPatientId = $request->integer('patient_id') ?: null;
        $diagnoses = OptometryDiagnosis::query()->active()->orderBy('code')->get(['code', 'name', 'category']);

        return view('optometry.records.create', compact('patients', 'selectedPatientId', 'diagnoses'));
    }

    public function store(ClinicalRecordRequest $request)
    {
        $record = ClinicalRecord::query()->create([
            ...$request->validated(),
            'created_by_user_id' => $request->user()->id,
        ]);

        return redirect()->route('optometry.records.show', $record)->with('status', 'Historia clinica creada.');
    }

    public function show(ClinicalRecord $record)
    {
        $record->load(['customer', 'createdBy', 'medicalOrders']);

        return view('optometry.records.show', compact('record'));
    }

    public function edit(ClinicalRecord $record)
    {
        $patients = Customer::query()
            ->optometryPatients()
            ->orderBy('name')
            ->get(['id', 'name', 'document']);
        $diagnoses = OptometryDiagnosis::query()->active()->orderBy('code')->get(['code', 'name', 'category']);

        return view('optometry.records.edit', compact('record', 'patients', 'diagnoses'));
    }

    public function update(ClinicalRecordRequest $request, ClinicalRecord $record)
    {
        $record->update($request->validated());

        return redirect()->route('optometry.records.show', $record)->with('status', 'Historia clinica actualizada.');
    }

    public function print(ClinicalRecord $record)
    {
        $data = $this->printableRecordData($record);

        return $this->clinicalRecordPdf($data)
            ->stream("historia-clinica-{$record->id}.pdf");
    }

    public function pdf(ClinicalRecord $record)
    {
        $data = $this->printableRecordData($record);

        return $this->clinicalRecordPdf($data)
            ->download("historia-clinica-{$record->id}.pdf");
    }

    private function clinicalRecordPdf(array $data)
    {
        return Pdf::loadView('optometry.records.print', [...$data, 'pdf' => true])
            ->setPaper('letter');
    }

    /** @return array{record: ClinicalRecord, business: array, logoDataUri: ?string} */
    private function printableRecordData(ClinicalRecord $record): array
    {
        $record->load(['customer.optometryProfile', 'createdBy']);

        return [
            'record' => $record,
            'business' => Setting::businessProfile($record->company_id),
            'logoDataUri' => $this->companyLogoDataUri($record->company_id),
        ];
    }

    private function companyLogoDataUri(?int $companyId): ?string
    {
        if (! $companyId) {
            return null;
        }

        $asset = CompanyAsset::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('type', CompanyAsset::TYPE_LOGO)
            ->first();

        if (! $asset || blank($asset->disk) || blank($asset->path)) {
            return null;
        }

        try {
            $disk = Storage::disk($asset->disk);
            $contents = $disk->get($asset->path);
            $mimeType = $disk->mimeType($asset->path) ?: 'image/png';

            if ($contents === '' || ! str_starts_with($mimeType, 'image/')) {
                return null;
            }

            return 'data:'.$mimeType.';base64,'.base64_encode($contents);
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
