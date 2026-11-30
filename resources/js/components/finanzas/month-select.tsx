import { router } from "@inertiajs/react";
import { NativeSelect } from "@/components/ui/native-select";
import type { Option } from "./types";

/** Selector de mes que recarga la página con ?mes=AAAA-MM. */
export default function MonthSelect({
    value,
    options,
    url,
}: {
    value: string;
    options: Option[];
    url: string;
}) {
    return (
        <NativeSelect
            aria-label="Mes"
            className="w-auto min-w-44"
            value={value}
            onChange={(e) =>
                router.get(
                    url,
                    { mes: e.target.value },
                    { preserveScroll: true },
                )
            }
        >
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </NativeSelect>
    );
}
