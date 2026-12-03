import { Scale } from 'lucide-react';

/** Recordatorio de que el aviso requiere revisión legal. */
export default function LegalReviewNotice() {
    return (
        <div className="flex gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
            <Scale className="mt-0.5 size-4 shrink-0" />
            <p>
                La plantilla es un modelo general y{' '}
                <strong>requiere revisión legal</strong>. Un abogado debe
                revisar y adaptar el texto a la operación real del centro antes
                de publicarlo.
            </p>
        </div>
    );
}
