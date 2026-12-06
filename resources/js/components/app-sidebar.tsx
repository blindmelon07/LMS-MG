import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarRange,
    ChartColumn,
    Target,
    ClipboardList,
    FileUp,
    LayoutGrid,
    ListChecks,
    School,
    UserCog,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import admin from '@/routes/admin';
import analytics from '@/routes/analytics';
import assessments from '@/routes/assessments';
import competencies from '@/routes/competencies';
import learners from '@/routes/learners';
import type { NavItem } from '@/types';

type NavGroup = {
    label: string;
    items: NavItem[];
};

function useNavGroups(): NavGroup[] {
    const { auth } = usePage().props;
    const isAdmin = auth.user.role === 'admin';

    const groups: NavGroup[] = [
        {
            label: 'Platform',
            items: [
                { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            ],
        },
        {
            label: 'Learner Information',
            items: [
                {
                    title: 'Learner Profiles',
                    href: learners.index(),
                    icon: Users,
                },
                ...(isAdmin
                    ? [
                          {
                              title: 'Import / Export',
                              href: learners.import(),
                              icon: FileUp,
                          },
                      ]
                    : []),
            ],
        },
        {
            label: 'Assessment & Examination',
            items: [
                {
                    title: 'Assessments',
                    href: assessments.index(),
                    icon: ClipboardList,
                },
                {
                    title: 'Learning Competencies',
                    href: competencies.index(),
                    icon: ListChecks,
                },
            ],
        },
        {
            label: 'Academic Analytics',
            items: [
                {
                    title: 'Class Performance',
                    href: analytics.classPerformance(),
                    icon: ChartColumn,
                },
                {
                    title: 'Competency Analysis',
                    href: analytics.competencies(),
                    icon: Target,
                },
            ],
        },
    ];

    if (isAdmin) {
        groups.push({
            label: 'System Administration',
            items: [
                {
                    title: 'User Management',
                    href: admin.users.index(),
                    icon: UserCog,
                },
                {
                    title: 'School Years',
                    href: admin.schoolYears.index(),
                    icon: CalendarRange,
                },
                {
                    title: 'Grade Levels & Sections',
                    href: admin.sections.index(),
                    icon: School,
                },
                {
                    title: 'Learning Areas',
                    href: admin.learningAreas.index(),
                    icon: BookOpen,
                },
            ],
        });
    }

    return groups;
}

export function AppSidebar() {
    const navGroups = useNavGroups();

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {navGroups.map((group) => (
                    <NavMain
                        key={group.label}
                        label={group.label}
                        items={group.items}
                    />
                ))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
