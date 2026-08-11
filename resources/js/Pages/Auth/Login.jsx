
import { useState } from 'react';
import Checkbox from '@mui/material/Checkbox';
import GuestLayout from '@/Layouts/GuestLayout';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { Head, Link, useForm } from '@inertiajs/react';
// Import images from resources (Vite will process them)
import stockflowLogo from '../../StockFlowPOS-logo.png';
import stockflowIcon from '../../StockFlowPOS-icon.png';

export default function Login({ status, canResetPassword, version }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const [submitted, setSubmitted] = useState(false);

    const submit = (e) => {
        e.preventDefault();

        if (submitted || processing) return;

        setSubmitted(true);

        post(route('login'), {
            onFinish: () => {
                reset('password');
                setSubmitted(false);
            },
            onError: () => setSubmitted(false),
        });
    };

    return (
        <GuestLayout>
            <Head title="Log in" />

            {status && <div className="mb-4 font-medium text-sm text-green-600">{status}</div>}

            <form onSubmit={submit}>
                <div>
                    <InputLabel htmlFor="email" value="Email or User name" />

                    <TextInput
                        id="email"
                        type="text"
                        name="email"
                        value={data.email}
                        className="mt-1 block w-full p-3 border"
                        autoComplete="username"
                        isFocused={true}
                        onChange={(e) => setData('email', e.target.value)}
                    />

                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div className="mt-4">
                    <InputLabel htmlFor="password" value="Password" />

                    <TextInput
                        id="password"
                        type="password"
                        name="password"
                        value={data.password}
                        className="mt-1 block w-full p-3 border"
                        autoComplete="current-password"
                        onChange={(e) => setData('password', e.target.value)}
                    />
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div className="block mt-4">
                    <label className="flex items-center">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                        />
                        <span className="ms-2 text-sm text-gray-600">Remember me</span>
                    </label>
                </div>

                <div className="flex items-center justify-end mt-4">
                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            Forgot your password?
                        </Link>
                    )}

                    <PrimaryButton className="ms-4" disabled={processing}>
                        Log in
                    </PrimaryButton>
                </div>
            </form>
            <div className="divide-y divide-gray-300 divde-solid">
            <div className="text-center py-2"></div>
            <div className="text-center py-3 text-gray-400 uppercase">StockFlowPOS version {version} <br></br> Developed by: StockFlow Technologies </div>
            </div>

            <div className="mt-4 flex justify-center">
                <button
                    type="button"
                    onClick={() => window.location.reload()}
                    className="text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    Refresh page
                </button>
            </div>

            <div className='flex justify-center'>
            <img src={stockflowLogo} alt="StockFlowPOS Logo" style={{height:'60px', objectFit:'contain'}}/>
                <img src={stockflowIcon} alt="StockFlowPOS Icon" style={{height:'60px', objectFit:'contain'}}/>
            </div>
            
        </GuestLayout>
    );
}
