<?php

namespace App\Http\Controllers\Finanzas;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\FinancialMovement;
use App\Models\MonthlyClosure;
use App\Models\User;
use App\Support\Audit;
use App\Support\Finanzas\MonthCloser;
use App\Support\Finanzas\MonthSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Cierre mensual: Finanzas cierra el mes (PDF + hash SHA-256) y el Comité de Vigilancia
 * lo firma confirmando su contraseña (y su código de verificación si tiene 2FA).
 */
class ClosureController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        $closures = MonthlyClosure::with(['closer', 'signer'])
            ->orderByDesc('year')->orderByDesc('month')
            ->get()
            ->map->toListArray();

        return Inertia::render('finanzas/cierres', [
            'closures' => $closures,
            'requiresSignature' => current_organization()->hasModule('comite'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::FinanceManage->value);

        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [], ['month' => 'mes']);

        [$year, $month] = MonthSummary::parseMonth($data['month']);
        $label = MonthlyClosure::monthLabel($year, $month);

        if (MonthSummary::key($year, $month) > now()->format('Y-m')) {
            throw ValidationException::withMessages(['month' => 'No se puede cerrar un mes que aún no empieza.']);
        }

        $closure = MonthCloser::close($year, $month, $request->user());
        Audit::log('closed', $closure, "cerró el mes de {$label}", ['hash' => $closure->pdf_hash]);

        Inertia::flash('toast', ['type' => 'success', 'message' => $closure->awaitingSignature()
            ? "Se cerró {$label}. Queda pendiente la firma del Comité de Vigilancia."
            : "Se cerró {$label}."]);

        return redirect('/finanzas/cierres/'.$closure->id);
    }

    public function show(Request $request, int $closure): Response
    {
        Gate::authorize(Permission::FinanceView->value);

        $c = MonthlyClosure::with(['closer', 'signer'])->findOrFail($closure);
        $user = $request->user();

        return Inertia::render('finanzas/cierre', [
            'closure' => [
                ...$c->toListArray(),
                'totals_by_category' => collect($c->totals_by_category ?? [])
                    ->map(fn ($amount, $category) => [
                        'category' => $category,
                        'label' => FinancialMovement::categoryLabel((string) $category),
                        'type' => array_key_exists($category, FinancialMovement::INCOME_CATEGORIES) ? 'ingreso' : 'egreso',
                        'amount' => (float) $amount,
                    ])->values(),
            ],
            'requiresSignature' => current_organization()->hasModule('comite'),
            'canSign' => $c->awaitingSignature() && $user->can(Permission::FinanceReview->value),
            'needsTwoFactorCode' => $this->hasTwoFactor($user),
        ]);
    }

    public function pdf(int $closure): HttpResponse
    {
        Gate::authorize(Permission::FinanceView->value);

        $c = MonthlyClosure::findOrFail($closure);
        abort_unless($c->pdf_path && Storage::disk('local')->exists($c->pdf_path), 404);

        $content = (string) Storage::disk('local')->get($c->pdf_path);
        abort_unless(hash_equals($c->pdf_hash, hash('sha256', $content)), 409, 'El PDF del cierre no coincide con su huella registrada.');

        Audit::log('exported', $c, 'descargó el PDF del cierre de '.$c->label());

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="cierre-'.MonthSummary::key($c->year, $c->month).'.pdf"',
        ]);
    }

    public function sign(Request $request, int $closure): RedirectResponse
    {
        Gate::authorize(Permission::FinanceReview->value);

        $c = MonthlyClosure::findOrFail($closure);
        /** @var User $user */
        $user = $request->user();

        abort_unless(current_organization()->hasModule('comite'), 404);

        if ($c->isSigned()) {
            throw ValidationException::withMessages(['password' => 'Este cierre ya fue firmado.']);
        }

        $data = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['nullable', 'string', 'max:10'],
        ], [], ['password' => 'contraseña', 'code' => 'código de verificación']);

        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'La contraseña no es correcta.']);
        }

        if ($this->hasTwoFactor($user)) {
            $code = preg_replace('/\s+/', '', (string) ($data['code'] ?? ''));
            $valid = $code !== '' && app(TwoFactorAuthenticationProvider::class)
                ->verify(decrypt($user->two_factor_secret), $code);

            if (! $valid) {
                throw ValidationException::withMessages(['code' => 'El código de verificación no es válido.']);
            }
        }

        $content = $c->pdf_path && Storage::disk('local')->exists($c->pdf_path)
            ? (string) Storage::disk('local')->get($c->pdf_path)
            : null;

        if ($content === null || ! hash_equals($c->pdf_hash, hash('sha256', $content))) {
            throw ValidationException::withMessages(['password' => 'El PDF del cierre no coincide con su huella registrada. Avisa a Administración antes de firmar.']);
        }

        $c->forceFill([
            'signed_by' => $user->id,
            'signed_at' => now(),
            'signed_ip' => $request->ip(),
            'signed_hash' => $c->pdf_hash,
        ])->save();

        Audit::log('signed', $c, 'firmó como Comité de Vigilancia el cierre de '.$c->label(), ['hash' => $c->pdf_hash]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cierre de '.$c->label().' firmado.']);

        return back();
    }

    private function hasTwoFactor(User $user): bool
    {
        return ! empty($user->two_factor_secret) && $user->two_factor_confirmed_at !== null;
    }
}
