/** "Hoy 09:00", "Mañana 10:30", "sáb 10:30" o "12 dic 09:00" para la próxima sesión. */
export function formatNextSession(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    const date = new Date(value);
    const now = new Date();
    const time = new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);

    const startOfDay = (d: Date) =>
        new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();
    const days = Math.round((startOfDay(date) - startOfDay(now)) / 86_400_000);

    if (days === 0) {
        return `Hoy ${time}`;
    }

    if (days === 1) {
        return `Mañana ${time}`;
    }

    if (days > 1 && days < 7) {
        const weekday = new Intl.DateTimeFormat('es-MX', { weekday: 'short' })
            .format(date)
            .replace('.', '');

        return `${weekday.charAt(0).toUpperCase()}${weekday.slice(1)} ${time}`;
    }

    const day = new Intl.DateTimeFormat('es-MX', {
        day: 'numeric',
        month: 'short',
    })
        .format(date)
        .replace('.', '');

    return `${day} ${time}`;
}

/** Edad + sexo legible. */
export function sexLabel(sex: string | null): string {
    return sex === 'M' ? 'Masculino' : sex === 'F' ? 'Femenino' : '—';
}
