import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

/** A page anyone can open without logging in (the public job openings): a plain top bar with the agency name and the way in. */
export default function PublicLayout({ children }: { children: ReactNode }) {
    const { auth } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col bg-gray-50">
            <header className="border-b border-green-900/20 bg-green-800">
                <div className="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-4 py-3 md:px-6">
                    <Link href={home()} className="flex items-center gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white p-0.5">
                            <img
                                src="/images/da-masarig-logo.png"
                                alt=""
                                className="size-full object-contain"
                            />
                        </span>
                        <span className="leading-tight">
                            <span className="block text-base font-bold text-white">
                                DA Regional Field Office 5
                            </span>
                            <span className="block text-xs text-green-100">
                                Job openings
                            </span>
                        </span>
                    </Link>

                    <nav className="flex items-center gap-2">
                        {auth.user ? (
                            <Button asChild variant="secondary" size="sm">
                                <Link href={dashboard()}>Go to my account</Link>
                            </Button>
                        ) : (
                            <>
                                <Button
                                    asChild
                                    variant="ghost"
                                    size="sm"
                                    className="text-white hover:bg-white/10 hover:text-white"
                                >
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                <Button asChild variant="secondary" size="sm">
                                    <Link href={register()}>
                                        Create account
                                    </Link>
                                </Button>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-3 md:p-5">
                {children}
            </main>

            <footer className="py-6 text-center text-xs text-gray-500">
                © DARFO 5 - ICT UNIT {new Date().getFullYear()}
            </footer>
        </div>
    );
}
