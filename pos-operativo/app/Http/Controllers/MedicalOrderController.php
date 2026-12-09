<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalOrderRequest;
use App\Models\ClinicalRecord;
use App\Models\CompanyAsset;
use App\Models\Customer;
use App\Models\MedicalOrder;
use App\Models\OptometryDiagnosis;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MedicalOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicalOrder::query()->with(['customer', 'clinicalRecord'])->latest('ordered_at');

        if ($search = trim((string) $request->get('q', ''))) {
            $query->whereHas('customer', function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('document', 'like', "%{$search}%");
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $statusOptions = MedicalOrder::statusOptions();

        return view('optometry.orders.index', compact('orders', 'statusOptions'));
    }

    public function create(Request $request)
    {
        $patients = Customer::query()
            ->optometryPatients()
            ->orderBy('name')
            ->get(['id', 'name', 'document']);
        $clinicalRecords = ClinicalRecord::query()
            ->with('customer:id,name,document')
            ->latest('examined_at')
            ->get(['id', 'customer_id', 'examined_at', 'reason_for_consultation']);
        $selectedPatientId = $request->integer('patient_id') ?: null;
        $record = null;
        $diagnoses = OptometryDiagnosis::query()->active()->orderBy('code')->get(['code', 'name', 'category']);

        if ($recordId = $request->integer('clinical_record_id')) {
            $record = ClinicalRecord::query()->with('customer')->findOrFail($recordId);
            $selectedPatientId = $record->customer_id;
        }

        $selectedClinicalRecordId = $record?->id;

        $statusOptions = MedicalOrder::statusOptions();

        return view('optometry.orders.create', compact('patients', 'clinicalRecords', 'selectedPatientId', 'selectedClinicalRecordId', 'record', 'statusOptions', 'diagnoses'));
    }

    public function store(MedicalOrderRequest $request)
    {
        $data = $this->normalizedOrderData($request->validated());
        $order = MedicalOrder::query()->create([
            ...$data,
            'created_by_user_id' => $request->user()->id,
        ]);

        return redirect()->route('optometry.orders.show', $order)->with('status', 'Orden medica creada.');
    }

    public function show(MedicalOrder $order)
    {
        $order->load(['customer', 'clinicalRecord', 'createdBy', 'sale']);
        $statusOptions = MedicalOrder::statusOptions();

        return view('optometry.orders.show', compact('order', 'statusOptions'));
    }

    public function edit(MedicalOrder $order)
    {
        $patients = Customer::query()
            ->optometryPatients()
            ->orderBy('name')
            ->get(['id', 'name', 'document']);
        $clinicalRecords = ClinicalRecord::query()
            ->with('customer:id,name,document')
            ->latest('examined_at')
            ->get(['id', 'customer_id', 'examined_at', 'reason_for_consultation']);
        $statusOptions = MedicalOrder::statusOptions();
        $record = $order->clinicalRecord;
        $diagnoses = OptometryDiagnosis::query()->active()->orderBy('code')->get(['code', 'name', 'category']);

        return view('optometry.orders.edit', compact('order', 'patients', 'clinicalRecords', 'statusOptions', 'record', 'diagnoses'));
    }

    public function update(MedicalOrderRequest $request, MedicalOrder $order)
    {
        $order->update($this->normalizedOrderData($request->validated()));

        return redirect()->route('optometry.orders.show', $order)->with('status', 'Orden medica actualizada.');
    }

    public function print(MedicalOrder $order)
    {
        $data = $this->printableOrderData($order);

        return $this->medicalOrderPdf($data)
            ->stream("orden-medica-{$order->id}.pdf");
    }

    public function pdf(MedicalOrder $order)
    {
        $data = $this->printableOrderData($order);

        return $this->medicalOrderPdf($data)
            ->download("orden-medica-{$order->id}.pdf");
    }

    private function medicalOrderPdf(array $data)
    {
        return Pdf::loadView('optometry.orders.print', [...$data, 'pdf' => true])
            ->setPaper([0, 0, 396, 612]);
    }

    /** @return array{order: MedicalOrder, business: array, logoDataUri: ?string} */
    private function printableOrderData(MedicalOrder $order): array
    {
        $order->load(['customer', 'clinicalRecord', 'createdBy']);

        return [
            'order' => $order,
            'business' => Setting::businessProfile($order->company_id),
            'logoDataUri' => $this->companyLogoDataUri($order->company_id),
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

    private function normalizedOrderData(array $data): array
    {
        if (filled($data['prescription_details'] ?? null)) {
            return $data;
        }

        $data['prescription_details'] = collect([
            'OD: esfera '.($data['sphere_od'] ?? '-').', cilindro '.($data['cylinder_od'] ?? '-').', eje '.($data['axis_od'] ?? '-'),
            'OI: esfera '.($data['sphere_oi'] ?? '-').', cilindro '.($data['cylinder_oi'] ?? '-').', eje '.($data['axis_oi'] ?? '-'),
        ])->implode(' | ');

        return $data;
    }
}
