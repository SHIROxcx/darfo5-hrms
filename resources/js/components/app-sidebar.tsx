import { Link, usePage } from '@inertiajs/react';
import {
    Calendar,
    FileText,
    Folder,
    IdCard,
    LayoutGrid,
    MessagesSquare,
    ScrollText,
    Settings,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as idRequestsIndex } from '@/routes/admin/id-requests';
import { index as memosIndex } from '@/routes/admin/memos';
import { my as myId } from '@/routes/id-requests';
import { index as myMemosIndex } from '@/routes/memos';
import type { NavItem } from '@/types';
import AppLogo from './app-logo';

const commonNavItems: NavItem[] = [
    { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
];

const referenceDataNavItem: NavItem = {
    title: 'Settings',
    href: '/admin/reference-data/holidays',
    icon: Settings,
    items: [
        { title: 'Holidays', href: '/admin/reference-data/holidays' },
        { title: 'Positions', href: '/admin/reference-data/positions' },
        { title: 'Eligibilities', href: '/admin/reference-data/eligibilities' },
        {
            title: "Bachelor's Degrees",
            href: '/admin/reference-data/bachelors-degrees',
        },
        {
            title: 'Graduate Programs',
            href: '/admin/reference-data/graduate-programs',
        },
        {
            title: 'Divisions & Sections',
            href: '/admin/reference-data/divisions',
        },
    ],
};

const superAdminNavItems: NavItem[] = [
    { title: 'User Management', href: '/superadmin/users', icon: ShieldCheck },
    { title: 'Leave Management', href: '/admin/leave', icon: Calendar },
    { title: 'Memos & Announcements', href: memosIndex(), icon: ScrollText },
    referenceDataNavItem,
];

const adminNavItems: NavItem[] = [
    { title: 'Personal Data Sheet', href: '/pds', icon: FileText },
    { title: 'Employee Management', href: '/admin/employees', icon: Users },
    { title: 'ID Requests', href: idRequestsIndex(), icon: IdCard },
    { title: 'Leave Management', href: '/admin/leave', icon: Calendar },
    { title: 'Memos & Announcements', href: memosIndex(), icon: ScrollText },
    referenceDataNavItem,
];

const employeeNavItems: NavItem[] = [
    { title: 'Personal Data Sheet', href: '/pds', icon: FileText },
    { title: 'My ID', href: myId(), icon: IdCard },
    { title: 'My Leave', href: '/my-leave', icon: Calendar },
    { title: 'Memos & Announcements', href: myMemosIndex(), icon: ScrollText },
];

interface AuthUser {
    id: number;
    name: string;
    email: string;
    roles: string[];
}

interface PageProps {
    auth: { user: AuthUser };
    [key: string]: unknown;
}

export function AppSidebar() {
    const { openMobile, setOpenMobile } = useSidebar();
    const { auth } = usePage<PageProps>().props;
    const roles = Array.isArray(auth.user?.roles) ? auth.user.roles : [];

    const isSuperAdmin = roles.includes('superadmin');
    const isAdmin = roles.includes('admin');
    const isEmployee = roles.includes('employee');

    const roleNavItems = isSuperAdmin
        ? superAdminNavItems
        : isAdmin
          ? adminNavItems
          : isEmployee
            ? employeeNavItems
            : [];

    const mainNavItems = [...commonNavItems, ...roleNavItems];

    function closeMobileIfOpen() {
        if (openMobile) setOpenMobile(false);
    }

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="border-b border-sidebar-border">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link
                                href={dashboard()}
                                prefetch
                                onClick={closeMobileIfOpen}
                            >
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="pt-2">
                <NavMain items={mainNavItems} onNavClick={closeMobileIfOpen} />
            </SidebarContent>
        </Sidebar>
    );
}
