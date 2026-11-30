import StatusBadge from "@/components/status-badge";
import type { StatusTone } from "@/components/status-badge";

const tones: Record<string, StatusTone> = {
    received: "info",
    in_process: "warning",
    attended: "success",
    rejected: "neutral",
};

export default function ArcoStatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    return <StatusBadge tone={tones[status] ?? "neutral"}>{label}</StatusBadge>;
}
