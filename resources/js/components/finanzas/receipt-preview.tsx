import { usePage } from "@inertiajs/react";
import StatusBadge from "@/components/status-badge";
import { formatDate, formatMoney } from "@/lib/format";
import type { Receipt } from "./types";

/** Vista previa de un recibo simple, con el mismo contenido que el PDF. */
export default function ReceiptPreview({ receipt }: { receipt: Receipt }) {
    const { organization } = usePage().props;

    return (
        <div className="relative space-y-3 rounded-lg border bg-white p-4 text-sm">
            <div className="flex items-start justify-between gap-2">
                <div>
                    <p className="text-xs text-muted-foreground">
                        {organization?.legal_name ?? organization?.name}
                    </p>
                    <p className="font-semibold">Recibo No. {receipt.folio}</p>
                </div>
                <div className="text-right text-xs text-muted-foreground">
                    {formatDate(receipt.date)}
                    {receipt.cancelled && (
                        <div className="mt-1">
                            <StatusBadge tone="danger">Cancelado</StatusBadge>
                        </div>
                    )}
                </div>
            </div>
            <p className={receipt.cancelled ? "text-muted-foreground" : ""}>
                Recibimos de <strong>{receipt.received_from}</strong> la
                cantidad de
            </p>
            <p className="text-2xl font-semibold tabular-nums">
                {formatMoney(receipt.amount)}
            </p>
            <p className="text-xs font-medium tracking-wide">
                ({receipt.amount_words})
            </p>
            <p>
                por concepto de <strong>{receipt.concept}</strong>.
            </p>
            {receipt.legend && (
                <p className="rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground">
                    {receipt.legend}
                </p>
            )}
        </div>
    );
}
