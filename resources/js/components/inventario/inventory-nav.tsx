import { Link, usePage } from "@inertiajs/react";
import { cn } from "@/lib/utils";

const items = [
    { href: "/inventario", label: "Existencias" },
    { href: "/inventario/activos", label: "Activos" },
    { href: "/inventario/categorias", label: "Categorías" },
];

/** Pestañas del módulo de Inventario. */
export default function InventoryNav() {
    const { url } = usePage();
    const path = url.split("?")[0];

    return (
        <nav
            aria-label="Secciones de Inventario"
            className="flex flex-wrap gap-1 border-b"
        >
            {items.map((item) => {
                const active =
                    item.href === "/inventario"
                        ? path === "/inventario" ||
                          path.startsWith("/inventario/articulos")
                        : path.startsWith(item.href);

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={active ? "page" : undefined}
                        className={cn(
                            "-mb-px border-b-2 px-3 py-2 text-sm font-medium transition-colors",
                            active
                                ? "border-primary text-foreground"
                                : "border-transparent text-muted-foreground hover:text-foreground",
                        )}
                    >
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}
