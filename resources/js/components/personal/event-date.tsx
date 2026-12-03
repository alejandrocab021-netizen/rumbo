import { formatDate } from '@/lib/format';

/** Bloque de fecha "DIC / 04" para listas de eventos. */
export default function EventDate({ date }: { date: string }) {
    const month = formatDate(date, { month: 'short' })
        .replace('.', '')
        .toUpperCase();
    const day = formatDate(date, { day: '2-digit' });

    return (
        <div className="flex w-14 flex-none flex-col items-center rounded-lg bg-primary/10 py-1.5 text-primary">
            <span className="text-[11px] font-semibold tracking-wide">
                {month}
            </span>
            <span className="text-xl leading-tight font-semibold tabular-nums">
                {day}
            </span>
        </div>
    );
}
