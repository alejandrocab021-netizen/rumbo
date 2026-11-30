import StatusBadge from "@/components/status-badge";
import type { Closure } from "./types";

/** Estado de un cierre mensual: firmado, en espera de firma o cerrado. */
export default function ClosureStatus({
    closure,
    requiresSignature,
}: {
    closure: Closure;
    requiresSignature: boolean;
}) {
    if (closure.signed) {
        return <StatusBadge tone="success">Firmado por el Comité</StatusBadge>;
    }

    if (closure.awaiting_signature) {
        return (
            <StatusBadge tone="warning">Espera firma del Comité</StatusBadge>
        );
    }

    return (
        <StatusBadge tone="neutral">
            {requiresSignature ? "Cerrado" : "Cerrado (sin firma requerida)"}
        </StatusBadge>
    );
}
