/** Formatos para México. */
const money = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
});

export function formatMoney(value: number | string | null | undefined): string {
    return money.format(Number(value ?? 0));
}

export function formatDate(
    value: string | null | undefined,
    options: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    },
): string {
    if (!value) {
        return '—';
    }

    const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? new Date(`${value}T12:00:00`)
        : new Date(value);

    return new Intl.DateTimeFormat('es-MX', options).format(date);
}

export function formatDateTime(value: string | null | undefined): string {
    return formatDate(value, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('');
}
