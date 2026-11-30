<?php

namespace App\Http\Controllers\Privacidad;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\PrivacyNotice;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Aviso de privacidad vigente, público y sin sesión. El centro se resuelve por subdominio. */
class PublicNoticeController extends Controller
{
    public function show(): View
    {
        [$org, $notice] = $this->resolve();

        return view('privacidad.aviso-publico', [
            'org' => $org,
            'notice' => $notice,
            'html' => $notice->renderedHtml($org),
        ]);
    }

    public function pdf(): Response
    {
        [, $notice] = $this->resolve();

        return PrivacyNoticeController::pdfResponse($notice);
    }

    /** @return array{0: Organization, 1: PrivacyNotice} */
    private function resolve(): array
    {
        $org = current_organization();
        abort_if($org === null, 404);

        $notice = PrivacyNotice::current();
        abort_if($notice === null, 404);

        return [$org, $notice];
    }
}
