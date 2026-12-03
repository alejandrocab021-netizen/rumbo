import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type {
    Movement,
    MovementType,
    Option,
} from '@/components/finanzas/types';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { cn } from '@/lib/utils';

type EditableMovement = Movement & {
    resident_id: number | null;
    attachment_name: string | null;
    locked: boolean;
};

type Props = {
    movement: EditableMovement | null;
    defaults: {
        type: MovementType;
        date: string;
        issue_receipt: boolean;
    } | null;
    options: {
        income_categories: Option[];
        expense_categories: Option[];
        vouchers: Option[];
        residents: { id: number; label: string }[];
    };
    nextReceiptFolio: string;
};

type FormData = {
    type: MovementType;
    amount: string;
    date: string;
    category: string;
    concept: string;
    party: string;
    resident_id: string;
    voucher_type: string;
    attachment: File | null;
    issue_receipt: boolean;
    _method?: string;
};

const incomeVouchers = ['recibo', 'factura', 'sin_comprobante'];
const expenseVouchers = [
    'factura',
    'nota',
    'recibo_nomina',
    'recibo',
    'sin_comprobante',
];

export default function MovimientoForm({
    movement,
    defaults,
    options,
    nextReceiptFolio,
}: Props) {
    const isEdit = movement !== null;
    const locked = movement?.locked ?? false;
    const initialType: MovementType =
        movement?.type ?? defaults?.type ?? 'ingreso';

    const { data, setData, post, processing, errors, progress } =
        useForm<FormData>({
            type: initialType,
            amount: movement ? movement.amount.toFixed(2) : '',
            date: movement?.date ?? defaults?.date ?? '',
            category:
                movement?.category ??
                (initialType === 'ingreso'
                    ? options.income_categories[0]?.value
                    : options.expense_categories[0]?.value) ??
                '',
            concept: movement?.concept ?? '',
            party: movement?.party ?? '',
            resident_id: movement?.resident_id
                ? String(movement.resident_id)
                : '',
            voucher_type:
                movement?.voucher_type ??
                (initialType === 'ingreso' ? 'recibo' : 'factura'),
            attachment: null,
            issue_receipt: isEdit ? false : (defaults?.issue_receipt ?? false),
            ...(isEdit ? { _method: 'put' } : {}),
        });

    const isIncome = data.type === 'ingreso';
    const categories = isIncome
        ? options.income_categories
        : options.expense_categories;
    const vouchers = options.vouchers.filter((v) =>
        (isIncome ? incomeVouchers : expenseVouchers).includes(v.value),
    );
    const receiptWillBeIssued = !isEdit && isIncome && data.issue_receipt;

    const pickType = (type: MovementType) => {
        if (locked || type === data.type) {
            return;
        }
        setData((prev) => ({
            ...prev,
            type,
            category:
                (type === 'ingreso'
                    ? options.income_categories[0]?.value
                    : options.expense_categories[0]?.value) ?? '',
            voucher_type: type === 'ingreso' ? 'recibo' : 'factura',
            resident_id: '',
            issue_receipt: type === 'ingreso' && !isEdit,
        }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const url = isEdit
            ? `/finanzas/movimientos/${movement.id}`
            : '/finanzas/movimientos';
        post(url, { forceFormData: true, preserveScroll: true });
    };

    const field = 'h-10';

    return (
        <>
            <Head
                title={isEdit ? 'Editar movimiento' : 'Registrar movimiento'}
            />
            <form
                onSubmit={submit}
                className="flex max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6"
            >
                <PageHeader
                    title={
                        isEdit ? 'Editar movimiento' : 'Registrar movimiento'
                    }
                    description="El movimiento se suma al mes abierto. Los meses cerrados no se pueden editar."
                />

                {locked && movement?.receipt && (
                    <div className="rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
                        Este movimiento tiene el recibo {movement.receipt.folio}
                        . El tipo, monto, fecha, concepto y donante ya no se
                        pueden cambiar; si hay un error, cancela el movimiento y
                        regístralo de nuevo.
                    </div>
                )}

                <Card>
                    <CardContent className="grid gap-5">
                        <div className="grid gap-2">
                            <span className="text-sm font-medium">
                                Tipo de movimiento
                            </span>
                            <div
                                role="group"
                                aria-label="Tipo de movimiento"
                                className="flex flex-wrap gap-2"
                            >
                                {(['ingreso', 'egreso'] as const).map((t) => (
                                    <Button
                                        key={t}
                                        type="button"
                                        variant={
                                            data.type === t
                                                ? 'default'
                                                : 'outline'
                                        }
                                        aria-pressed={data.type === t}
                                        disabled={locked}
                                        onClick={() => pickType(t)}
                                    >
                                        {t === 'ingreso' ? 'Ingreso' : 'Egreso'}
                                    </Button>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-5 md:grid-cols-3">
                            <FormField
                                label="Monto (MXN)"
                                htmlFor="amount"
                                required
                                error={errors.amount}
                            >
                                <Input
                                    id="amount"
                                    type="number"
                                    inputMode="decimal"
                                    min="0.01"
                                    step="0.01"
                                    placeholder="$0.00"
                                    className={field}
                                    value={data.amount}
                                    disabled={locked}
                                    onChange={(e) =>
                                        setData('amount', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Fecha"
                                htmlFor="date"
                                required
                                error={errors.date}
                            >
                                <Input
                                    id="date"
                                    type="date"
                                    className={field}
                                    value={data.date}
                                    disabled={locked}
                                    onChange={(e) =>
                                        setData('date', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Categoría"
                                htmlFor="category"
                                required
                                error={errors.category}
                            >
                                <NativeSelect
                                    id="category"
                                    className={field}
                                    value={data.category}
                                    onChange={(e) =>
                                        setData('category', e.target.value)
                                    }
                                >
                                    {categories.map((c) => (
                                        <option key={c.value} value={c.value}>
                                            {c.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        </div>

                        <FormField
                            label="Concepto"
                            htmlFor="concept"
                            required
                            error={errors.concept}
                        >
                            <Input
                                id="concept"
                                placeholder="Describe el movimiento"
                                className={field}
                                value={data.concept}
                                disabled={locked}
                                onChange={(e) =>
                                    setData('concept', e.target.value)
                                }
                            />
                        </FormField>

                        <div className="grid gap-5 md:grid-cols-2">
                            <FormField
                                label={
                                    isIncome
                                        ? 'Donante'
                                        : 'Proveedor o beneficiario'
                                }
                                htmlFor="party"
                                required={receiptWillBeIssued}
                                hint={
                                    receiptWillBeIssued
                                        ? 'Aparece en el recibo como “Recibimos de”.'
                                        : undefined
                                }
                                error={errors.party}
                            >
                                <Input
                                    id="party"
                                    className={field}
                                    value={data.party}
                                    disabled={locked}
                                    onChange={(e) =>
                                        setData('party', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Comprobante"
                                htmlFor="voucher_type"
                                error={errors.voucher_type}
                            >
                                <NativeSelect
                                    id="voucher_type"
                                    className={field}
                                    value={
                                        receiptWillBeIssued || locked
                                            ? 'recibo'
                                            : data.voucher_type
                                    }
                                    disabled={receiptWillBeIssued || locked}
                                    onChange={(e) =>
                                        setData('voucher_type', e.target.value)
                                    }
                                >
                                    {vouchers.map((v) => (
                                        <option key={v.value} value={v.value}>
                                            {v.value === 'recibo' && isIncome
                                                ? 'Recibo simple'
                                                : v.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        </div>

                        {isIncome && (
                            <FormField
                                label="Residente (opcional)"
                                htmlFor="resident_id"
                                hint="Para cuotas de recuperación."
                                error={errors.resident_id}
                            >
                                <NativeSelect
                                    id="resident_id"
                                    className={field}
                                    value={data.resident_id}
                                    onChange={(e) =>
                                        setData('resident_id', e.target.value)
                                    }
                                >
                                    <option value="">Sin residente</option>
                                    {options.residents.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        )}

                        <div className="flex flex-col gap-3 rounded-lg border-2 border-dashed p-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p className="text-sm font-medium">
                                    Adjuntar comprobante
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Foto o PDF de la factura, nota o recibo
                                    (máx. 10 MB).
                                    {movement?.attachment_name &&
                                        !data.attachment && (
                                            <>
                                                {' '}
                                                Archivo actual:{' '}
                                                {movement.attachment_name}.
                                            </>
                                        )}
                                </p>
                                {data.attachment && (
                                    <p className="mt-1 text-xs">
                                        {data.attachment.name}
                                    </p>
                                )}
                                {progress && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Subiendo… {progress.percentage}%
                                    </p>
                                )}
                                {errors.attachment && (
                                    <p className="mt-1 text-sm text-red-600">
                                        {errors.attachment}
                                    </p>
                                )}
                            </div>
                            <label
                                className={cn(
                                    'inline-flex h-9 cursor-pointer items-center rounded-md border border-primary px-4 text-sm font-medium text-primary',
                                )}
                            >
                                Elegir archivo
                                <input
                                    type="file"
                                    accept="image/*,application/pdf"
                                    className="sr-only"
                                    onChange={(e) =>
                                        setData(
                                            'attachment',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </label>
                        </div>

                        {isIncome && !isEdit && (
                            <label className="flex items-start gap-3 text-sm leading-relaxed">
                                <Checkbox
                                    className="mt-0.5"
                                    checked={data.issue_receipt}
                                    onCheckedChange={(v) =>
                                        setData('issue_receipt', v === true)
                                    }
                                />
                                <span>
                                    Emitir recibo simple de donativo (será el
                                    No. {nextReceiptFolio}). No es comprobante
                                    fiscal; la A.C. emite aparte sus recibos o
                                    facturas deducibles.
                                </span>
                            </label>
                        )}
                    </CardContent>
                </Card>

                <div className="flex flex-wrap justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link href="/finanzas">Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {isEdit ? 'Guardar cambios' : 'Guardar movimiento'}
                    </Button>
                </div>
            </form>
        </>
    );
}

MovimientoForm.layout = {
    breadcrumbs: [
        { title: 'Finanzas', href: '/finanzas' },
        { title: 'Movimiento', href: '/finanzas/movimientos/nuevo' },
    ],
};
