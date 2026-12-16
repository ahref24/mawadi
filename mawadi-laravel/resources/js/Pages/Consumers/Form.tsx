import Checkbox from '@/Components/Checkbox';
import FlashMessage from '@/Components/FlashMessage';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import AppLayout from '@/Layouts/AppLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

export type ConsumerFormData = {
    account_no: string;
    name: string;
    consumer_type: string;
    location: string;
    contacts: string;
    reader_id: string;
    meter_id: string;
    payment_mode: string;
    is_registered: boolean;
    has_senior_discount: boolean;
    has_franchise_discount: boolean;
    is_active: boolean;
};

type ExistingConsumer = Omit<ConsumerFormData, 'location' | 'contacts' | 'reader_id' | 'meter_id' | 'payment_mode'> & {
    id: number;
    location: string | null;
    contacts: string | null;
    reader_id: string | null;
    meter_id: string | null;
    payment_mode: string | null;
};

export default function ConsumerForm({
    consumer,
    zones,
    types,
}: {
    consumer: ExistingConsumer | null;
    zones: string[];
    types: string[];
}) {
    const editing = consumer !== null;

    const { data, setData, post, patch, processing, errors } = useForm<ConsumerFormData>({
        account_no: consumer?.account_no ?? '',
        name: consumer?.name ?? '',
        consumer_type: consumer?.consumer_type ?? 'Residential',
        location: consumer?.location ?? '',
        contacts: consumer?.contacts ?? '',
        reader_id: consumer?.reader_id ?? '',
        meter_id: consumer?.meter_id ?? '',
        payment_mode: consumer?.payment_mode ?? '',
        is_registered: consumer?.is_registered ?? true,
        has_senior_discount: consumer?.has_senior_discount ?? false,
        has_franchise_discount: consumer?.has_franchise_discount ?? false,
        is_active: consumer?.is_active ?? true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (editing && consumer) {
            patch(`/consumers/${consumer.id}`);
        } else {
            post('/consumers');
        }
    };

    return (
        <AppLayout
            header={
                <div>
                    <h1 className="text-lg font-semibold text-slate-900">
                        {editing ? 'Edit consumer' : 'New consumer'}
                    </h1>
                    <p className="text-xs text-slate-500">
                        {editing
                            ? `Updating ${consumer.account_no}`
                            : 'Register a new service account.'}
                    </p>
                </div>
            }
        >
            <Head title={editing ? 'Edit consumer' : 'New consumer'} />

            <FlashMessage className="mb-4" />

            <form onSubmit={submit} className="mx-auto max-w-4xl space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Account
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel htmlFor="account_no" value="Account number" />
                            <TextInput
                                id="account_no"
                                value={data.account_no}
                                onChange={(event) =>
                                    setData('account_no', event.target.value)
                                }
                                className="mt-1 block w-full font-mono"
                                placeholder="011-12-001"
                                required
                            />
                            <InputError message={errors.account_no} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="consumer_type" value="Consumer type" />
                            <select
                                id="consumer_type"
                                value={data.consumer_type}
                                onChange={(event) =>
                                    setData('consumer_type', event.target.value)
                                }
                                className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                            >
                                {types.map((type) => (
                                    <option key={type} value={type}>
                                        {type}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.consumer_type} className="mt-1" />
                        </div>

                        <div className="sm:col-span-2">
                            <InputLabel htmlFor="name" value="Name" />
                            <TextInput
                                id="name"
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                className="mt-1 block w-full"
                                required
                            />
                            <InputError message={errors.name} className="mt-1" />
                        </div>

                        <div className="sm:col-span-2">
                            <InputLabel htmlFor="location" value="Address / location" />
                            <TextInput
                                id="location"
                                value={data.location}
                                onChange={(event) =>
                                    setData('location', event.target.value)
                                }
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.location} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="contacts" value="Contact number" />
                            <TextInput
                                id="contacts"
                                value={data.contacts}
                                onChange={(event) =>
                                    setData('contacts', event.target.value)
                                }
                                className="mt-1 block w-full"
                            />
                            <InputError message={errors.contacts} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="payment_mode" value="Payment mode" />
                            <TextInput
                                id="payment_mode"
                                value={data.payment_mode}
                                onChange={(event) =>
                                    setData('payment_mode', event.target.value)
                                }
                                className="mt-1 block w-full"
                                placeholder="Cash / Online"
                            />
                            <InputError message={errors.payment_mode} className="mt-1" />
                        </div>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Meter & zone
                    </h2>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <InputLabel htmlFor="reader_id" value="Zone / reader" />
                            <TextInput
                                id="reader_id"
                                list="zone-options"
                                value={data.reader_id}
                                onChange={(event) =>
                                    setData('reader_id', event.target.value)
                                }
                                className="mt-1 block w-full uppercase"
                                placeholder="ZONE1"
                            />
                            <datalist id="zone-options">
                                {zones.map((zone) => (
                                    <option key={zone} value={zone} />
                                ))}
                            </datalist>
                            <InputError message={errors.reader_id} className="mt-1" />
                        </div>

                        <div>
                            <InputLabel htmlFor="meter_id" value="Meter number" />
                            <TextInput
                                id="meter_id"
                                value={data.meter_id}
                                onChange={(event) =>
                                    setData('meter_id', event.target.value)
                                }
                                className="mt-1 block w-full font-mono"
                            />
                            <InputError message={errors.meter_id} className="mt-1" />
                        </div>
                    </div>
                </section>

                <section className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-sm font-semibold text-slate-900">
                        Flags & discounts
                    </h2>

                    <div className="mt-4 grid gap-3 sm:grid-cols-2">
                        <Toggle
                            id="is_active"
                            label="Account is active"
                            hint="Inactive accounts are excluded from reading sheets."
                            checked={data.is_active}
                            onChange={(value) => setData('is_active', value)}
                        />
                        <Toggle
                            id="is_registered"
                            label="Registered consumer"
                            hint="Legacy registration status."
                            checked={data.is_registered}
                            onChange={(value) => setData('is_registered', value)}
                        />
                        <Toggle
                            id="has_senior_discount"
                            label="Senior citizen discount"
                            hint="Applies when monthly consumption is 30 m³ or less."
                            checked={data.has_senior_discount}
                            onChange={(value) =>
                                setData('has_senior_discount', value)
                            }
                        />
                        <Toggle
                            id="has_franchise_discount"
                            label="Franchise discount"
                            hint="Applies the franchise discount rule during billing."
                            checked={data.has_franchise_discount}
                            onChange={(value) =>
                                setData('has_franchise_discount', value)
                            }
                        />
                    </div>
                </section>

                <div className="flex items-center justify-end gap-3">
                    <Link href={editing && consumer ? `/consumers/${consumer.id}` : '/consumers'}>
                        <SecondaryButton type="button">Cancel</SecondaryButton>
                    </Link>
                    <PrimaryButton disabled={processing}>
                        {editing ? 'Save changes' : 'Create consumer'}
                    </PrimaryButton>
                </div>
            </form>
        </AppLayout>
    );
}

function Toggle({
    id,
    label,
    hint,
    checked,
    onChange,
}: {
    id: string;
    label: string;
    hint: string;
    checked: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <label
            htmlFor={id}
            className="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50"
        >
            <Checkbox
                id={id}
                checked={checked}
                onChange={(event) => onChange(event.target.checked)}
            />
            <span>
                <span className="block text-sm font-medium text-slate-800">
                    {label}
                </span>
                <span className="block text-xs text-slate-500">{hint}</span>
            </span>
        </label>
    );
}
