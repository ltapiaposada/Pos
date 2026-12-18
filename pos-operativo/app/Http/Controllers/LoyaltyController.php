<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerReferral;
use App\Models\LoyaltyReward;
use App\Models\LoyaltyStar;
use App\Models\Product;
use App\Services\LoyaltyService;
use App\Support\CompanyRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyalty)
    {
    }

    public function index(Request $request): View
    {
        $companyId = $this->companyId();
        $settings = $this->loyalty->settings($companyId);
        $tab = in_array($request->query('tab'), ['clientes', 'premios', 'referidos'], true) ? $request->query('tab') : 'clientes';
        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->exceptFinalConsumer()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('document', 'like', "%{$search}%")))
            ->withCount([
                'loyaltyStars as available_stars' => fn ($query) => $query->available(),
                'loyaltyRewards as usable_rewards' => fn ($query) => $query->usable(),
            ])
            ->when($search === '', fn ($query) => $query->where(fn ($q) => $q->whereHas('loyaltyStars')->orWhereHas('loyaltyRewards')))
            ->orderByDesc('available_stars')
            ->orderBy('name')
            ->paginate(20, ['*'], 'clientes_page')
            ->withQueryString();

        $rewardStatus = (string) $request->query('estado', '');
        $rewards = LoyaltyReward::query()
            ->with(['customer:id,name,document', 'redeemedSale:id,sale_number'])
            ->when($rewardStatus === 'available', fn ($query) => $query->usable())
            ->when($rewardStatus === 'expired', fn ($query) => $query->where('status', LoyaltyReward::STATUS_AVAILABLE)->where('expires_at', '<=', now()))
            ->when(in_array($rewardStatus, [LoyaltyReward::STATUS_REDEEMED, LoyaltyReward::STATUS_CANCELLED], true), fn ($query) => $query->where('status', $rewardStatus))
            ->latest('id')
            ->paginate(20, ['*'], 'premios_page')
            ->withQueryString();

        $referrals = CustomerReferral::query()
            ->with(['referrer:id,name', 'referred:id,name', 'rewards'])
            ->latest('id')
            ->paginate(20, ['*'], 'referidos_page')
            ->withQueryString();

        return view('loyalty.index', $this->flags() + [
            'settings' => $settings,
            'tab' => $tab,
            'search' => $search,
            'rewardStatus' => $rewardStatus,
            'customers' => $customers,
            'rewards' => $rewards,
            'referrals' => $referrals,
            'customerOptions' => Customer::query()
                ->where('is_active', true)
                ->exceptFinalConsumer()
                ->whereIn('contact_type', [Customer::TYPE_PERSON, Customer::TYPE_COMPANY])
                ->orderBy('name')
                ->get(['id', 'name', 'document']),
            'stats' => [
                'stars' => LoyaltyStar::query()->available()->count(),
                'rewards' => LoyaltyReward::query()->usable()->count(),
                'redeemed' => LoyaltyReward::query()->where('status', LoyaltyReward::STATUS_REDEEMED)->count(),
                'pending_referrals' => CustomerReferral::query()->where('status', CustomerReferral::STATUS_PENDING)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count(),
            ],
        ]);
    }

    public function customer(Customer $customer): View
    {
        return view('loyalty.customer', $this->flags() + [
            'customer' => $customer,
            'summary' => $this->loyalty->summary($customer),
            'stars' => LoyaltyStar::query()->where('customer_id', $customer->id)->with(['sale:id,sale_number', 'product:id,name', 'reward:id,code'])->latest('id')->limit(100)->get(),
            'rewards' => LoyaltyReward::query()->where('customer_id', $customer->id)->with('redeemedSale:id,sale_number')->latest('id')->get(),
            'referredBy' => CustomerReferral::query()->with('referrer:id,name')->where('referred_customer_id', $customer->id)->first(),
            'referrals' => CustomerReferral::query()->with('referred:id,name')->where('referrer_customer_id', $customer->id)->latest('id')->get(),
        ]);
    }

    public function editSettings(): View
    {
        $settings = $this->loyalty->settings($this->companyId());

        return view('loyalty.settings', $this->flags() + [
            'settings' => $settings,
            'services' => Product::query()->where('product_type', Product::TYPE_SERVICE)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sale_price']),
            'rewardProducts' => Product::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sale_price', 'product_type']),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $product = ['nullable', 'integer', CompanyRules::companyScoped('products')];
        $days = ['nullable', 'integer', 'min:1', 'max:3650'];
        $data = $request->validate([
            'stars_enabled' => ['required', 'boolean'],
            'stars_required' => ['required', 'integer', 'min:1', 'max:100'],
            'star_reward_title' => ['required', 'string', 'max:120'],
            'star_reward_product_id' => $product,
            'stars_validity_days' => $days,
            'star_reward_validity_days' => $days,
            'qualifying_product_ids' => ['nullable', 'array'],
            'qualifying_product_ids.*' => ['integer', CompanyRules::companyScoped('products')],
            'referrals_enabled' => ['required', 'boolean'],
            'referrer_reward_title' => ['required', 'string', 'max:120'],
            'referrer_reward_product_id' => $product,
            'referrals_required' => ['required', 'integer', 'min:1', 'max:50'],
            'referred_discount_type' => ['nullable', 'in:percent,fixed'],
            'referred_discount_value' => ['nullable', 'numeric', 'min:0', Rule::when($request->input('referred_discount_type') === 'percent', ['max:100'])],
            'referral_validity_days' => $days,
            'referral_reward_validity_days' => $days,
        ], [], [
            'stars_required' => 'estrellas para el premio',
            'star_reward_title' => 'premio por estrellas',
            'referrer_reward_title' => 'premio para quien recomienda',
            'referrals_required' => 'amigos para ganar el premio',
            'referred_discount_value' => 'valor del descuento',
        ]);

        $data['qualifying_product_ids'] = array_values(array_map('intval', $data['qualifying_product_ids'] ?? []));
        // El regalo de bienvenida del amigo ahora es un descuento que se aplica solo en su factura.
        $data['referred_discount_value'] = round((float) ($data['referred_discount_value'] ?? 0), 2);
        if (blank($data['referred_discount_type'] ?? null) || $data['referred_discount_value'] <= 0) {
            $data['referred_discount_type'] = null;
            $data['referred_discount_value'] = 0;
        }
        $data['referred_reward_title'] = null;
        $data['referred_reward_product_id'] = null;

        $this->loyalty->settings($this->companyId())->update($data);

        return redirect()->route('loyalty.settings.edit')->with('status', 'Configuración de fidelización guardada.');
    }

    public function redeem(Request $request, LoyaltyReward $reward): RedirectResponse
    {
        $this->loyalty->redeemManually($reward, $request->user());

        return back()->with('status', "Premio {$reward->code} marcado como canjeado.");
    }

    public function cancelReward(LoyaltyReward $reward): RedirectResponse
    {
        abort_unless($reward->status === LoyaltyReward::STATUS_AVAILABLE, 422, 'Solo se pueden anular premios disponibles.');
        $reward->update(['status' => LoyaltyReward::STATUS_CANCELLED]);

        return back()->with('status', "Premio {$reward->code} anulado.");
    }

    public function storeReferral(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'referrer_customer_id' => ['required', 'integer', CompanyRules::companyScoped('customers')],
            'referred_customer_id' => ['nullable', 'integer', 'different:referrer_customer_id', CompanyRules::companyScoped('customers')],
            'referred_name' => ['required_without:referred_customer_id', 'nullable', 'string', 'max:255'],
            'referred_phone' => ['nullable', 'string', 'max:32'],
            'referred_document' => ['nullable', 'string', 'max:64'],
        ], [
            'referrer_customer_id.required' => 'Elige el cliente que hizo la recomendación.',
            'referred_customer_id.different' => 'Un cliente no puede recomendarse a sí mismo.',
            'referred_name.required_without' => 'Escribe el nombre del amigo recomendado.',
        ]);

        $referrer = Customer::query()->findOrFail($data['referrer_customer_id']);
        $referred = filled($data['referred_customer_id'] ?? null)
            ? Customer::query()->findOrFail($data['referred_customer_id'])
            : $this->findOrCreateFriend($data);

        $this->loyalty->registerReferral($referrer, $referred, $request->user());

        return redirect()->route('loyalty.index', ['tab' => 'referidos'])
            ->with('status', "Listo: {$referred->name} quedó registrado como recomendado por {$referrer->name}.");
    }

    /**
     * Usa el contacto existente con el mismo documento o celular; si no hay,
     * crea el contacto del amigo para no obligar a pasar por Contactos.
     */
    private function findOrCreateFriend(array $data): Customer
    {
        $document = trim((string) ($data['referred_document'] ?? ''));
        $phone = trim((string) ($data['referred_phone'] ?? ''));

        $existing = match (true) {
            $document !== '' => Customer::query()->where('document', $document)->first(),
            $phone !== '' => Customer::query()->where('phone', $phone)->first(),
            default => null,
        };
        if ($existing) {
            return $existing;
        }

        return Customer::query()->create(array_filter([
            'company_id' => $this->companyId(),
            'name' => trim($data['referred_name']),
            'document' => $document ?: null,
            'phone' => $phone ?: null,
            'contact_type' => Customer::supportsContactType() ? Customer::TYPE_PERSON : null,
            'is_active' => true,
        ], fn ($value) => $value !== null));
    }

    public function cancelReferral(CustomerReferral $referral): RedirectResponse
    {
        abort_unless($referral->status === CustomerReferral::STATUS_PENDING, 422, 'Solo se pueden anular referidos pendientes.');
        $referral->update(['status' => CustomerReferral::STATUS_CANCELLED]);
        $referral->rewards()->where('status', LoyaltyReward::STATUS_AVAILABLE)->update(['status' => LoyaltyReward::STATUS_CANCELLED]);

        return back()->with('status', 'Referido anulado.');
    }

    /** Resumen de fidelización del cliente para el punto de venta. */
    public function posSummary(Customer $customer): JsonResponse
    {
        return response()->json($this->loyalty->summary($customer));
    }

    private function flags(): array
    {
        $company = request()->user()?->company;

        return [
            'supportsStars' => $this->loyalty->supportsStars($company),
            'supportsReferrals' => $this->loyalty->supportsReferrals($company),
        ];
    }

    private function companyId(): int
    {
        $companyId = CompanyRules::currentCompanyId();
        abort_unless($companyId, 422, 'No se pudo identificar la compañía.');

        return (int) $companyId;
    }
}
