import StatusBadge from '@/components/status-badge';
import type { StatusTone } from '@/components/status-badge';

export type StaffStatus = 'activo' | 'baja_pendiente' | 'baja';

/** Pastilla de estatus de un colaborador o voluntario. */
export default function StaffStatusBadge({
    status,
    label,
    isNew = false,
}: {
    status: StaffStatus;
    label: string;
    isNew?: boolean;
}) {
    const tone: StatusTone =
        status === 'baja'
            ? 'neutral'
            : status === 'baja_pendiente' || isNew
              ? 'warning'
              : 'success';

    return <StatusBadge tone={tone}>{label}</StatusBadge>;
}
