import { cn } from "@/lib/utils";

/**
 * Contenido del aviso ya convertido a HTML por el servidor
 * (Markdown con el HTML escrito a mano escapado).
 */
export default function NoticeContent({
    html,
    className,
}: {
    html: string;
    className?: string;
}) {
    return (
        <div
            className={cn(
                "max-w-3xl text-sm leading-relaxed",
                "[&_h1]:mb-3 [&_h1]:text-xl [&_h1]:font-semibold",
                "[&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:text-base [&_h2]:font-semibold",
                "[&_h3]:mt-4 [&_h3]:mb-1 [&_h3]:font-semibold",
                "[&_p]:mb-3 [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_li]:mb-1",
                "[&_blockquote]:mb-4 [&_blockquote]:rounded-lg [&_blockquote]:border [&_blockquote]:border-amber-300 [&_blockquote]:bg-amber-50 [&_blockquote]:px-4 [&_blockquote]:py-3 [&_blockquote_p]:mb-0",
                className,
            )}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
