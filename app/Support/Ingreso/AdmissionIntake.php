<?php

namespace App\Support\Ingreso;

use App\Models\AdmissionRequirement;
use App\Models\Resident;
use App\Models\ResidentAppointment;
use App\Models\ResidentPhoto;
use App\Models\ResidentRequirement;
use App\Models\ToxicologyTest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/** Lo que se captura en el asistente de ingreso además de los datos personales. */
class AdmissionIntake
{
    /** Fotografías de ingreso. La de rostro también es la foto del expediente (photo_path). */
    public static function storePhotos(Resident $resident, Request $request, string $folder): void
    {
        $userId = $request->user()?->id;

        if ($request->hasFile('photo')) {
            $path = (string) $request->file('photo')->store($folder, 'local');
            $resident->update(['photo_path' => $path]);
            ResidentPhoto::create([
                'resident_id' => $resident->id, 'kind' => 'ingreso', 'slot' => 'rostro',
                'path' => $path, 'uploaded_by' => $userId,
            ]);
        }

        foreach (array_keys(ResidentPhoto::SLOTS) as $slot) {
            if ($slot === 'rostro') {
                continue;
            }
            $files = $request->file("photos.{$slot}");
            $files = is_array($files) ? $files : ($files ? [$files] : []);

            foreach ($files as $file) {
                if (! $file instanceof UploadedFile) {
                    continue;
                }
                ResidentPhoto::create([
                    'resident_id' => $resident->id, 'kind' => 'ingreso', 'slot' => $slot,
                    'path' => (string) $file->store($folder, 'local'),
                    'description' => $slot === 'senas' ? $request->input('photos_description') : null,
                    'uploaded_by' => $userId,
                ]);
            }
        }
    }

    /**
     * Crea un registro por requisito activo del catálogo. Queda "entregado" cuando trae todas sus
     * fotos; si no, "pendiente" (o "no aplica" si así se marcó). Lo pendiente no impide el ingreso.
     *
     * @param  Collection<int, AdmissionRequirement>  $catalog
     * @param  array<int|string, mixed>  $input
     */
    public static function storeRequirements(Resident $resident, Request $request, Collection $catalog, string $folder, array $input): void
    {
        $userId = $request->user()?->id;

        foreach ($catalog as $requirement) {
            $files = $request->file("requirements.{$requirement->id}.photos");
            $files = array_values(array_filter(is_array($files) ? $files : [], fn ($f) => $f instanceof UploadedFile));
            $complete = count($files) >= $requirement->photos_required;
            $marked = $input[$requirement->id]['status'] ?? null;

            $rr = ResidentRequirement::create([
                'resident_id' => $resident->id,
                'admission_requirement_id' => $requirement->id,
                'name' => $requirement->name,
                'status' => $complete ? 'entregado' : ($marked === 'no_aplica' ? 'no_aplica' : 'pendiente'),
                'delivered_at' => $complete ? now()->toDateString() : null,
                'received_by' => $complete ? $userId : null,
            ]);

            self::storeRequirementPhotos($rr, $files, $folder, $userId);
        }
    }

    /** @param list<UploadedFile> $files */
    public static function storeRequirementPhotos(ResidentRequirement $rr, array $files, string $folder, ?int $userId): void
    {
        $next = (int) $rr->photos()->count();

        foreach ($files as $file) {
            $next++;
            ResidentPhoto::create([
                'resident_id' => $rr->resident_id, 'kind' => 'requisito', 'slot' => (string) $next,
                'resident_requirement_id' => $rr->id,
                'path' => (string) $file->store($folder, 'local'),
                'uploaded_by' => $userId,
            ]);
        }
    }

    /**
     * Valoración médica inicial (agenda del médico responsable) y examen toxicológico.
     *
     * @param  array<string, mixed>  $data
     */
    public static function schedule(Resident $resident, array $data, User $user): void
    {
        ResidentAppointment::create([
            'resident_id' => $resident->id,
            'type' => 'valoracion_medica',
            'therapist_id' => $resident->physician_id,
            'scheduled_at' => CarbonImmutable::parse($data['medical_date'].' '.($data['medical_time'] ?? null ?: '09:00')),
            'status' => 'pendiente',
            'sequence' => 'inicial',
        ]);

        ToxicologyTest::create([
            'resident_id' => $resident->id,
            'scheduled_date' => $data['toxicology_date'],
            'status' => 'pendiente',
            'requested_by' => $user->id,
        ]);
    }

    /** Carpeta privada del expediente. */
    public static function folder(Resident $resident): string
    {
        return "residentes/{$resident->organization_id}/{$resident->id}";
    }
}
