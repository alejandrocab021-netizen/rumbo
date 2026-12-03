import StatusBadge from '@/components/status-badge';
import type { StatusTone } from '@/components/status-badge';

const tones: Record<string, StatusTone> = {
    valoracion: 'warning',
    tratamiento: 'info',
    egresado: 'success',
    baja: 'neutral',
};

/** Pastilla del estatus del residente (En valoración, En tratamiento, Egresado, Baja). */
export default function ResidentStatus({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return <StatusBadge tone={tones[status] ?? 'neutral'}>{label}</StatusBadge>;
}
