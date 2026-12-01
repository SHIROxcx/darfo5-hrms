import IdleTimeoutWarning from '@/components/idle-timeout-warning';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { AppLayoutProps } from '@/types';

export default ({ children, breadcrumbs, ...props }: AppLayoutProps) => (
    <AppLayoutTemplate breadcrumbs={breadcrumbs} {...props}>
        {children}
        <IdleTimeoutWarning />
    </AppLayoutTemplate>
);
