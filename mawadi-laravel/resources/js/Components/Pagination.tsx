import { Link } from '@inertiajs/react';

type Paginator = {
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
};

function label(value: string): string {
    return value
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace(/<[^>]+>/g, '');
}

export default function Pagination({ paginator }: { paginator: Paginator }) {
    if (paginator.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-3 border-t border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-xs text-slate-500">
                Showing {paginator.from ?? 0}–{paginator.to ?? 0} of{' '}
                {paginator.total.toLocaleString()}
            </p>

            <div className="flex flex-wrap gap-1">
                {paginator.links.map((link, index) =>
                    link.url ? (
                        <Link
                            key={index}
                            href={link.url}
                            preserveScroll
                            className={`rounded-md border px-2.5 py-1 text-xs ${
                                link.active
                                    ? 'border-slate-900 bg-slate-900 text-white'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            }`}
                        >
                            {label(link.label)}
                        </Link>
                    ) : (
                        <span
                            key={index}
                            className="rounded-md border border-slate-100 px-2.5 py-1 text-xs text-slate-300"
                        >
                            {label(link.label)}
                        </span>
                    ),
                )}
            </div>
        </div>
    );
}
