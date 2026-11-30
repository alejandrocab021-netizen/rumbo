<?php

namespace App\Dashboard;

use App\Enums\Permission;
use App\Models\ArcoRequest;
use App\Models\PrivacyNotice;
use App\Models\User;
use App\Privacy\ConsentCompliance;

/** Alertas de privacidad en el panel: ARCO por vencer y consentimientos incompletos. */
class PrivacidadSection implements DashboardSection
{
    public function key(): string
    {
        return 'privacidad';
    }

    public function order(): int
    {
        return 80;
    }

    public function visibleTo(User $user): bool
    {
        return $user->can(Permission::PrivacyView->value);
    }

    public function data(User $user): array
    {
        $alerts = [];

        ArcoRequest::query()->dueSoon(3)->orderBy('due_on')->get()->each(function (ArcoRequest $r) use (&$alerts) {
            $alerts[] = [
                'tone' => $r->daysLeft() < 0 ? 'danger' : 'warning',
                'title' => "Solicitud ARCO {$r->folio} {$r->dueLabel()}",
                'detail' => ArcoRequest::RIGHTS[$r->right].' · '.$r->holderLabel(),
                'href' => "/privacidad/arco/{$r->id}",
            ];
        });

        $summary = ConsentCompliance::summary();
        $missing = $summary['active'] - $summary['compliant'];
        if ($missing > 0) {
            $folios = ConsentCompliance::missing(5)->pluck('folio')->implode(', ');
            $alerts[] = [
                'tone' => 'warning',
                'title' => $missing === 1
                    ? '1 residente sin consentimientos completos'
                    : "{$missing} residentes sin consentimientos completos",
                'detail' => $folios.($missing > 5 ? '…' : ''),
                'href' => '/privacidad',
            ];
        }

        if (PrivacyNotice::current() === null) {
            $alerts[] = [
                'tone' => 'warning',
                'title' => 'No hay aviso de privacidad publicado',
                'detail' => 'Publica una versión del aviso para tus residentes y familiares.',
                'href' => '/privacidad/aviso',
            ];
        }

        return [
            'alerts' => $alerts,
            'consents' => $summary,
            'open_requests' => ArcoRequest::query()->open()->count(),
        ];
    }
}
