import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-slate-100 px-4 py-8">
            <div className="mb-6 flex items-center gap-3">
                <div className="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-500 text-lg font-bold text-white shadow-sm">
                    M
                </div>
                <div>
                    <p className="text-sm font-semibold tracking-wide text-slate-900">
                        MAWADI
                    </p>
                    <p className="text-[11px] uppercase tracking-widest text-slate-500">
                        Water Billing
                    </p>
                </div>
            </div>

            <div className="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white px-6 py-8 shadow-sm">
                {children}
            </div>

            <Link
                href="/"
                className="mt-6 text-xs text-slate-400 hover:text-slate-600"
            >
                Mawadi Billing System
            </Link>
        </div>
    );
}
