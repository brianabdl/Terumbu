import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <AppLogoIcon className="size-8 shrink-0" />
            <span className="ml-1 truncate text-lg leading-tight font-bold tracking-tight text-brand-navy dark:text-white">
                terumbu
            </span>
        </>
    );
}
