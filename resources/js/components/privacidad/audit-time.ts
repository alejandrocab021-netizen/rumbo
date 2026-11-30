/** "Hoy 09:12", "Ayer 17:05" o "27 nov 2026 11:30" en la hora local del navegador. */
export function auditTime(value: string | null): string {
    if (!value) {
        return "—";
    }

    const date = new Date(value);
    const time = new Intl.DateTimeFormat("es-MX", {
        hour: "2-digit",
        minute: "2-digit",
        hour12: false,
    }).format(date);

    const startOf = (d: Date) =>
        new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    const diffDays = Math.round(
        (startOf(new Date()) - startOf(date)) / 86_400_000,
    );

    if (diffDays === 0) {
        return `Hoy ${time}`;
    }

    if (diffDays === 1) {
        return `Ayer ${time}`;
    }

    const day = new Intl.DateTimeFormat("es-MX", {
        day: "numeric",
        month: "short",
        year:
            date.getFullYear() === new Date().getFullYear()
                ? undefined
                : "numeric",
    }).format(date);

    return `${day} ${time}`;
}
