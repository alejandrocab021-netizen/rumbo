import { Head, Link, router } from '@inertiajs/react';
import { Download, Pencil, Send } from 'lucide-react';
import PageHeader from '@/components/page-header';
import NoticeContent from '@/components/privacidad/notice-content';
import NoticeStatusBadge from '@/components/privacidad/notice-status-badge';
import type { NoticeSummary } from '@/components/privacidad/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { formatDate } from '@/lib/format';
import { useCan } from '@/lib/permissions';

export default function AvisoShow({
    notice,
}: {
    notice: NoticeSummary & { html: string };
}) {
    const canManage = useCan('privacy.manage');
    const isDraft = notice.status === 'draft';

    const publish = () => {
        if (
            window.confirm(
                `¿Publicar la versión ${notice.version}? La versión vigente quedará retirada y el texto publicado ya no podrá editarse.`,
            )
        ) {
            router.post(`/privacidad/aviso/${notice.id}/publicar`);
        }
    };

    return (
        <>
            <Head title={`Aviso ${notice.version}`} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Aviso de privacidad"
                    title={`Versión ${notice.version}`}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            <NoticeStatusBadge
                                status={notice.status}
                                label={notice.status_label}
                            />
                            {notice.published_at &&
                                `Publicado el ${formatDate(notice.published_at)}`}
                            {notice.retired_at &&
                                ` · Retirado el ${formatDate(notice.retired_at)}`}
                        </span>
                    }
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <a href={`/privacidad/aviso/${notice.id}/pdf`}>
                                    <Download /> PDF
                                </a>
                            </Button>
                            {canManage && isDraft && (
                                <>
                                    <Button variant="outline" asChild>
                                        <Link
                                            href={`/privacidad/aviso/${notice.id}/editar`}
                                        >
                                            <Pencil /> Editar borrador
                                        </Link>
                                    </Button>
                                    <Button onClick={publish}>
                                        <Send /> Publicar
                                    </Button>
                                </>
                            )}
                        </>
                    }
                />
                <Card>
                    <CardContent>
                        <NoticeContent html={notice.html} />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AvisoShow.layout = {
    breadcrumbs: [
        { title: 'Privacidad y datos', href: '/privacidad' },
        { title: 'Aviso de privacidad', href: '/privacidad/aviso' },
        { title: 'Versión', href: '#' },
    ],
};
