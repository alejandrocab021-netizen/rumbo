import { auditTime } from "@/components/privacidad/audit-time";
import type { AuditRow } from "@/components/privacidad/types";

/** Lista legible de la bitácora: "Hoy 09:12 · Mariana Torres consultó el expediente R-014". */
export default function AuditLogList({ logs }: { logs: AuditRow[] }) {
    if (logs.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Aún no hay registros en la bitácora.
            </p>
        );
    }

    return (
        <ul className="divide-y">
            {logs.map((log) => (
                <li key={log.id} className="flex gap-4 py-2.5 text-sm">
                    <span className="w-24 shrink-0 text-muted-foreground tabular-nums">
                        {auditTime(log.created_at)}
                    </span>
                    <span>
                        <span className="font-medium">{log.user}</span>{" "}
                        {log.description}
                    </span>
                </li>
            ))}
        </ul>
    );
}
