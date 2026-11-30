import { Link } from "@inertiajs/react";
import { cn } from "@/lib/utils";

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/** Paginación simple a partir de los links del paginador de Laravel. */
export default function Pagination({ links }: { links: PaginationLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    const clean = (label: string) =>
        label
            .replace("&laquo;", "‹")
            .replace("&raquo;", "›")
            .replace(/pagination\.previous|Previous/i, "‹")
            .replace(/pagination\.next|Next/i, "›");

    return (
        <nav
            aria-label="Paginación"
            className="flex flex-wrap items-center gap-1"
        >
            {links.map((link, i) =>
                link.url ? (
                    <Link
                        key={i}
                        href={link.url}
                        preserveScroll
                        className={cn(
                            "min-w-8 rounded-md border px-2.5 py-1 text-center text-sm",
                            link.active
                                ? "border-primary bg-primary text-primary-foreground"
                                : "hover:bg-muted",
                        )}
                    >
                        {clean(link.label)}
                    </Link>
                ) : (
                    <span
                        key={i}
                        className="min-w-8 rounded-md px-2.5 py-1 text-center text-sm text-muted-foreground"
                    >
                        {clean(link.label)}
                    </span>
                ),
            )}
        </nav>
    );
}
