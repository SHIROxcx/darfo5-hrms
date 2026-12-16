import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-9 shrink-0 items-center justify-center rounded-full bg-[#fff] p-0.5 group-data-[collapsible=icon]:size-8">
                {/* <AppLogoIcon className="size-5 fill-current text-white dark:text-black" /> */}
                <img
                    src="/images/da-masarig-logo.png"
                    alt="DA Masarig Logo"
                    className="size-full object-contain"
                />
            </div>
            <div className="ml-1 grid flex-1 text-left leading-tight">
                <span className="truncate text-lg font-bold text-white">
                    HRIS
                </span>
                <span className="truncate text-xs text-sidebar-foreground">
                    DA Regional Field Office 5
                </span>
            </div>
        </>
    );
}
