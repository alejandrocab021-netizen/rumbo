import { Head, Link, router, usePage } from '@inertiajs/react';
import { ShieldCheck, ShieldOff } from 'lucide-react';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import PersonalTabs from '@/components/personal/personal-tabs';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { initials } from '@/lib/format';

type Account = {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    active: boolean;
    two_factor: boolean;
    is_self: boolean;
    staff_member_id: number | null;
};

type Option = { value: string; label: string };

export default function Cuentas({
    accounts,
    roles,
    personalActive,
}: {
    accounts: Account[];
    roles: Option[];
    personalActive: boolean;
}) {
    const { errors } = usePage().props as { errors?: Record<string, string> };

    const changeRole = (account: Account, role: string) => {
        if (role === account.role) {
            return;
        }

        const label = roles.find((r) => r.value === role)?.label ?? role;

        if (!confirm(`¿Cambiar el rol de ${account.name} a ${label}?`)) {
            return;
        }

        router.put(
            `/personal/cuentas/${account.id}`,
            { role },
            { preserveScroll: true },
        );
    };

    const toggle = (account: Account) => {
        const verb = account.active ? 'desactivar' : 'reactivar';

        if (
            !confirm(`¿Seguro que deseas ${verb} el acceso de ${account.name}?`)
        ) {
            return;
        }

        router.post(
            `/personal/cuentas/${account.id}/${account.active ? 'desactivar' : 'reactivar'}`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Cuentas de acceso" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Equipo del centro"
                    title="Cuentas de acceso"
                    description="Quién entra al sistema y con qué rol. Las altas con acceso se registran desde Personal; aquí puedes cambiar el rol o desactivar el acceso."
                />

                <PersonalTabs
                    active="cuentas"
                    personalActive={personalActive}
                />

                <InputError message={errors?.role ?? errors?.active} />

                <Card className="py-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-4">Persona</TableHead>
                                <TableHead>Rol</TableHead>
                                <TableHead>Verificación en dos pasos</TableHead>
                                <TableHead>Acceso</TableHead>
                                <TableHead className="pr-4 text-right">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {accounts.map((a) => (
                                <TableRow
                                    key={a.id}
                                    className={
                                        a.active
                                            ? undefined
                                            : 'text-muted-foreground'
                                    }
                                >
                                    <TableCell className="pl-4">
                                        <div className="flex items-center gap-3">
                                            <span className="flex size-9 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                                {initials(a.name)}
                                            </span>
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {a.staff_member_id &&
                                                    personalActive ? (
                                                        <Link
                                                            href={`/personal/${a.staff_member_id}`}
                                                            className="hover:underline"
                                                        >
                                                            {a.name}
                                                        </Link>
                                                    ) : (
                                                        a.name
                                                    )}
                                                    {a.is_self && (
                                                        <span className="text-muted-foreground">
                                                            {' '}
                                                            (tú)
                                                        </span>
                                                    )}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {a.email}
                                                </p>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>
                                        <NativeSelect
                                            aria-label={`Rol de ${a.name}`}
                                            className="w-52"
                                            value={a.role}
                                            disabled={a.is_self}
                                            onChange={(e) =>
                                                changeRole(a, e.target.value)
                                            }
                                        >
                                            {roles.map((r) => (
                                                <option
                                                    key={r.value}
                                                    value={r.value}
                                                >
                                                    {r.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </TableCell>
                                    <TableCell>
                                        {a.two_factor ? (
                                            <span className="inline-flex items-center gap-1.5 text-sm text-emerald-700">
                                                <ShieldCheck className="size-4" />{' '}
                                                Activa
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                                                <ShieldOff className="size-4" />{' '}
                                                No activada
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell>
                                        <StatusBadge
                                            tone={
                                                a.active ? 'success' : 'neutral'
                                            }
                                        >
                                            {a.active
                                                ? 'Activo'
                                                : 'Desactivado'}
                                        </StatusBadge>
                                    </TableCell>
                                    <TableCell className="pr-4 text-right">
                                        {!a.is_self && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => toggle(a)}
                                            >
                                                {a.active
                                                    ? 'Desactivar acceso'
                                                    : 'Reactivar acceso'}
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </Card>
            </div>
        </>
    );
}

Cuentas.layout = {
    breadcrumbs: [{ title: 'Cuentas de acceso', href: '/personal/cuentas' }],
};
