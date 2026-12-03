import StatusBadge from '@/components/status-badge';

export default function NoticeStatusBadge({
    status,
    label,
}: {
    status: string;
    label: string;
}) {
    const tone =
        status === 'published'
            ? 'success'
            : status === 'draft'
              ? 'info'
              : 'neutral';

    return <StatusBadge tone={tone}>{label}</StatusBadge>;
}
