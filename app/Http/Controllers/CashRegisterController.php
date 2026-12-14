<?php

namespace App\Http\Controllers;

use App\Domain\Cash\CashRegisterService;
use App\Domain\Exceptions\DomainException;
use App\Domain\Support\Money;
use App\Http\Requests\CashMovementRequest;
use App\Http\Requests\CloseCashRegisterRequest;
use App\Http\Requests\OpenCashRegisterRequest;
use App\Models\CashRegister;
use App\Models\SalePayment;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    public function __construct(private readonly CashRegisterService $cash) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $store = $user->store;
        $active = $this->cash->activeForStore($store);
        $summary = $active ? $this->cash->summarize($active) : null;
        $movements = $active ? $active->movements()->with('user')->latest('created_at')->get() : collect();

        $history = $store->cashRegisters()
            ->where('status', CashRegister::STATUS_CLOSED)
            ->with(['openedBy', 'closedBy'])
            ->latest('closed_at')
            ->paginate(12);

        return view('cash.index', [
            'store' => $store,
            'active' => $active,
            'summary' => $summary,
            'movements' => $movements,
            'history' => $history,
            'paymentMethods' => SalePayment::METHODS,
        ]);
    }

    public function open(OpenCashRegisterRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        try {
            $cents = Money::parseToCents($data['opening_float']);
            $register = $this->cash->open($user->store, $user, $cents, $data['notes'] ?? null, $request->ip());

            return redirect()->route('cash.index')->with('toast', "Caixa #{$register->code} aberto com fundo de ".Money::format($cents).'.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['opening_float' => $e->getMessage()])->withInput();
        }
    }

    public function movement(CashMovementRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $active = $this->cash->activeForStore($user->store);
        if ($active === null) {
            return back()->withErrors(['movement' => 'Não há caixa aberto no momento.']);
        }

        $data = $request->validated();

        try {
            $cents = Money::parseToCents($data['amount']);
            $this->cash->recordMovement(
                $active,
                $user,
                $data['type'],
                $cents,
                $data['reason'],
                $data['destination_or_origin'] ?? null,
                $request->ip(),
            );

            $label = $data['type'] === 'withdrawal' ? 'Sangria' : 'Suprimento';

            return back()->with('toast', "{$label} de ".Money::format($cents).' registrada no caixa.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['movement' => $e->getMessage()])->withInput();
        }
    }

    public function close(CloseCashRegisterRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $active = $this->cash->activeForStore($user->store);
        if ($active === null) {
            return back()->withErrors(['close' => 'Não há caixa aberto para fechar.']);
        }

        $data = $request->validated();

        try {
            $countedCents = [];
            foreach (array_keys(SalePayment::METHODS) as $method) {
                $raw = $data['counted'][$method] ?? '0';
                $countedCents[$method] = Money::parseToCents($raw);
            }

            $closed = $this->cash->close(
                $active,
                $user,
                $countedCents,
                $data['difference_reason'] ?? null,
                $data['notes'] ?? null,
                $request->ip(),
            );

            return redirect()->route('cash.show', $closed)
                ->with('toast', "Caixa #{$closed->code} fechado com sucesso. Diferença: ".Money::format((int) $closed->difference_cents).'. Imprima o fechamento quando quiser.');
        } catch (DomainException|\InvalidArgumentException $e) {
            return back()->withErrors(['close' => $e->getMessage()])->withInput();
        }
    }

    /**
     * Detalhe do turno: conferência por forma de pagamento, movimentações
     * e vendas. Turno aberto mostra o parcial (X); fechado, o fechamento (Z).
     */
    public function show(Request $request, CashRegister $register): View
    {
        $this->authorizeRegister($request, $register);
        $register->load(['store', 'openedBy', 'closedBy']);

        return view('cash.show', [
            'register' => $register,
            'summary' => $this->cash->summarize($register),
            'movements' => $register->movements()->with('user')->latest('created_at')->get(),
            'sales' => $register->sales()->with('operator')->orderBy('receipt_number')->get(),
            'paymentMethods' => SalePayment::METHODS,
            'activeRegister' => $this->cash->activeForStore($register->store),
        ]);
    }

    public function thermal(Request $request, CashRegister $register): View
    {
        $this->authorizeRegister($request, $register);
        $register->load(['store', 'openedBy', 'closedBy']);
        $width = (int) $request->query('w', 80) <= 58 ? 58 : 80;

        return view('cash.thermal', [
            'register' => $register,
            'summary' => $this->cash->summarize($register),
            'movements' => $register->movements()->with('user')->orderBy('created_at')->get(),
            'paymentMethods' => SalePayment::METHODS,
            'widthMm' => $width,
        ]);
    }

    public function pdf(Request $request, CashRegister $register): Response
    {
        $this->authorizeRegister($request, $register);
        $register->load(['store', 'openedBy', 'closedBy']);

        $html = view('pdf.cash-close', [
            'register' => $register,
            'summary' => $this->cash->summarize($register),
            'movements' => $register->movements()->with('user')->orderBy('created_at')->get(),
            'paymentMethods' => SalePayment::METHODS,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="fechamento-caixa-'.$register->code.'.pdf"',
        ]);
    }

    private function authorizeRegister(Request $request, CashRegister $register): void
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($register->store_id === $user->store_id, 404);
    }
}
