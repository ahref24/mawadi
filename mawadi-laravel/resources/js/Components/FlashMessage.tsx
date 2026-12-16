import { usePage } from '@inertiajs/react';

export default function FlashMessage({ className = '' }: { className?: string }) {
    const flash = usePage().props.flash;
    const message = flash?.error ?? flash?.success;

    if (!message) {
        return null;
    }

    const isError = Boolean(flash?.error);

    return (
        <div
            className={`rounded-lg border px-4 py-3 text-sm ${
                isError
                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-700'
            } ${className}`}
        >
            {message}
        </div>
    );
}
