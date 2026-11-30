import { formatMoney } from "@/lib/format";
import { cn } from "@/lib/utils";
import type { MovementType } from "./types";

/** Monto con signo y color: +$10,000.00 (ingreso) / -$1,850.00 (egreso). */
export default function SignedAmount({
    type,
    amount,
    muted = false,
    className,
}: {
    type: MovementType;
    amount: number;
    muted?: boolean;
    className?: string;
}) {
    return (
        <span
            className={cn(
                "font-medium whitespace-nowrap tabular-nums",
                muted
                    ? "text-muted-foreground line-through"
                    : type === "ingreso"
                      ? "text-emerald-700"
                      : "text-red-700",
                className,
            )}
        >
            {type === "ingreso" ? "+" : "-"}
            {formatMoney(amount)}
        </span>
    );
}
