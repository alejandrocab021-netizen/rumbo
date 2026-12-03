import { Link } from '@inertiajs/react';
import EventDate from '@/components/personal/event-date';
import type { StaffEventItem } from '@/components/personal/event-dialog';
import StatusBadge from '@/components/status-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDate } from '@/lib/format';

type Data = {
    expiringAgreements: {
        id: number;
        institution: string;
        expires_on: string;
        days_left: number;
    }[];
    upcomingEvents: StaffEventItem[];
    pendingExits:
        | {
              id: number;
              name: string;
              position: string | null;
              exit_date: string | null;
          }[]
        | null;
};

/** Sección "Personal y voluntarios" del panel de inicio. */
export default function PersonalDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const { expiringAgreements, upcomingEvents, pendingExits } = data as Data;

    return (
        <div className="grid gap-4 lg:grid-cols-2">
            {pendingExits && pendingExits.length > 0 && (
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Bajas pendientes de aprobación
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ul className="divide-y">
                            {pendingExits.map((m) => (
                                <li
                                    key={m.id}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <div>
                                        <Link
                                            href={`/personal/${m.id}`}
                                            className="text-sm font-medium hover:underline"
                                        >
                                            {m.name}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            {[
                                                m.position,
                                                m.exit_date &&
                                                    `baja el ${formatDate(m.exit_date)}`,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                    <StatusBadge tone="warning">
                                        Por revisar
                                    </StatusBadge>
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle className="text-base">
                        Cursos y eventos
                    </CardTitle>
                    <Link
                        href="/personal?pestana=eventos"
                        className="text-sm text-primary hover:underline"
                    >
                        Ver todos
                    </Link>
                </CardHeader>
                <CardContent>
                    {upcomingEvents.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No hay eventos próximos.
                        </p>
                    ) : (
                        <ul className="grid gap-3">
                            {upcomingEvents.map((e) => (
                                <li
                                    key={e.id}
                                    className="flex items-center gap-3"
                                >
                                    <EventDate date={e.date} />
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium">
                                            {e.title}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {e.open_call
                                                ? 'Convocatoria abierta'
                                                : [
                                                      e.location,
                                                      e.time,
                                                      e.enrolled > 0 &&
                                                          `${e.enrolled} inscritos`,
                                                  ]
                                                      .filter(Boolean)
                                                      .join(' · ')}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader className="flex flex-row items-center justify-between">
                    <CardTitle className="text-base">
                        Convenios por vencer
                    </CardTitle>
                    <Link
                        href="/personal?pestana=convenios"
                        className="text-sm text-primary hover:underline"
                    >
                        Ver convenios
                    </Link>
                </CardHeader>
                <CardContent>
                    {expiringAgreements.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Ningún convenio vence en los próximos 30 días.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {expiringAgreements.map((a) => (
                                <li
                                    key={a.id}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <div>
                                        <p className="text-sm font-medium">
                                            {a.institution}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            Vence el {formatDate(a.expires_on)}
                                        </p>
                                    </div>
                                    <StatusBadge tone="warning">
                                        {a.days_left === 0
                                            ? 'Vence hoy'
                                            : `${a.days_left} días`}
                                    </StatusBadge>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}
