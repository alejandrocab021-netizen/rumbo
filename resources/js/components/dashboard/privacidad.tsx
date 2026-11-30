import { Link } from "@inertiajs/react";
import { ChevronRight, ShieldCheck } from "lucide-react";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { cn } from "@/lib/utils";

type Alert = {
    tone: "warning" | "danger";
    title: string;
    detail: string;
    href: string;
};

type Data = {
    alerts?: Alert[];
    consents?: { compliant: number; active: number };
    open_requests?: number;
};

/** Sección del panel: alertas de Privacidad y datos. */
export default function PrivacidadDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const { alerts = [], consents, open_requests = 0 } = data as Data;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <ShieldCheck className="size-4" /> Privacidad y datos
                </CardTitle>
                <CardDescription>
                    {consents
                        ? `Consentimientos al día: ${consents.compliant} de ${consents.active}`
                        : ""}
                    {` · Solicitudes ARCO abiertas: ${open_requests}`}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {alerts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Sin pendientes de privacidad.
                    </p>
                ) : (
                    <ul className="divide-y">
                        {alerts.map((alert, i) => (
                            <li key={i}>
                                <Link
                                    href={alert.href}
                                    className="flex items-center gap-3 py-2.5 text-sm hover:bg-muted/50"
                                >
                                    <span
                                        className={cn(
                                            "size-2 shrink-0 rounded-full",
                                            alert.tone === "danger"
                                                ? "bg-red-500"
                                                : "bg-amber-500",
                                        )}
                                    />
                                    <span className="flex-1">
                                        <span className="block font-medium">
                                            {alert.title}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {alert.detail}
                                        </span>
                                    </span>
                                    <ChevronRight className="size-4 text-muted-foreground" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
