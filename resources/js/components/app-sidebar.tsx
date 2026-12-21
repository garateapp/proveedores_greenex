import { NavFooter } from '@/components/nav-footer';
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
import { type NavItem, type NavSection, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BookOpen,
    Building2,
    ClipboardCheck,
    ClipboardList,
    Clock,
    CreditCard,
    FileCheck,
    FileText,
    LayoutGrid,
    MapPin,
    QrCode,
    Save,
    Settings,
    TicketCheck,
    FileBarChart,
    UploadCloud,
    Users,
    UtensilsCrossed,
    Wrench,
} from 'lucide-react';
import AppLogo from './app-logo';

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const page = usePage<SharedData>();
    const isAdmin = page.props.auth?.user?.isAdmin ?? false;
    const isSupervisor = page.props.auth?.user?.isSupervisor ?? false;

    const dashboardItem: NavItem = {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    };

    const configuracionItems: NavItem[] = isAdmin
        ? [
              {
                  title: 'Tipos de Faena',
                  href: '/tipo-faenas',
                  icon: MapPin,
              },
              {
                  title: 'Faenas',
                  href: '/faenas',
                  icon: MapPin,
              },
              {
                  title: 'Tipos de Documentos',
                  href: '/tipo-documentos',
                  icon: FileText,
              },
              {
                  title: 'Plantillas Firma',
                  href: '/admin/plantillas-documentos-trabajador',
                  icon: FileText,
              },
              {
                  title: 'Contratistas',
                  href: '/admin/contratistas',
                  icon: Building2,
              },
              {
                  title: 'Traspaso de Personal',
                  href: '/admin/contratistas/transferencia',
                  icon: ArrowLeftRight,
              },
              {
                  title: 'Usuarios',
                  href: '/admin/users',
                  icon: Users,
              },
              {
                  title: 'Configuración de Parámetros',
                  href: '/admin/configuracion-parametros',
                  icon: Settings,
              },
              {
                  title: 'Reporte Costo Mano de Obra',
                  href: '/admin/reportes/costo-mano-obra',
                  icon: FileBarChart,
              },
              {
                  title: 'Ubicaciones',
                  href: '/admin/ubicaciones',
                  icon: MapPin,
              },
              {
                  title: 'Turnos',
                  href: '/admin/turnos',
                  icon: Clock,
              },
              {
                  title: 'Tarjetas QR',
                  href: '/admin/packing/tarjetas',
                  icon: QrCode,
              },
              {
                  title: 'Centros de Costo',
                  href: '/admin/centros-costo',
                  icon: Building2,
              },
              {
                  title: 'Vales de Lote',
                  href: '/admin/garatepass/vales-lote',
                  icon: UtensilsCrossed,
              },
              {
                  title: 'Tickets Emitidos',
                  href: '/admin/garatepass/tickets',
                  icon: TicketCheck,
              },
              {
                  title: 'Auditoría',
                  href: '/admin/audit-logs',
                  icon: ClipboardList,
              },
              {
                  title: 'Filtro Garate',
                  href: '/filtro-garate',
                  icon: QrCode,
              },
              {
                  title: 'Dispositivos',
                  href: '/filtro-garate/dispositivos',
                  icon: Save,
              },
          ]
        : [];

    const contratistasItems: NavItem[] = [
        {
            title: 'Personal',
            href: '/trabajadores',
            icon: Users,
        },
        {
            title: 'Matriz Documentación',
            href: '/trabajadores/documentacion',
            icon: ClipboardCheck,
        },
        {
            title: 'Estados de Pago',
            href: '/estados-pago',
            icon: CreditCard,
        },
        // {
        //     title: 'Asistencia',
        //     href: '/asistencias',
        //     icon: Clock,
        // },
        {
            title: 'Marcaciones Packing',
            href: '/packing/marcaciones',
            icon: ClipboardList,
        },

    ];

    const documentacionItems: NavItem[] = [
        {
            title: 'Centro de Carga',
            href: '/centro-carga',
            icon: UploadCloud,
        },
        {
            title: 'Centro Contratistas',
            href: '/centro-carga-contratistas',
            icon: UploadCloud,
        },
        {
            title: 'Documentos',
            href: '/documentos',
            icon: FileText,
        },
        ...(isAdmin || isSupervisor
            ? [
                  {
                      title: 'Aprobaciones',
                      href: '/documentos/aprobaciones',
                      icon: FileCheck,
                  },
              ]
            : []),
    ];

    const herramientasItems: NavItem[] = isSupervisor
        ? []
        : [
              ...(isAdmin
                  ? [
                        {
                            title: 'Reporte asistencia packing',
                            href: '/admin/packing/asistencia-reporte',
                            icon: ClipboardCheck,
                        },
                        {
                            title: 'Reporte Marcaciones Packing',
                            href: '/admin/packing/marcaciones/reporte',
                            icon: FileBarChart,
                        },
                        {
                            title: 'Cuadratura asistencia',
                            href: '/herramientas/cuadratura-asistencia',
                            icon: Wrench,
                        },
                        {
                            title: 'Reporte Filtro Garate',
                            href: '/herramientas/reporte-filtro-garate',
                            icon: FileBarChart,
                        },
                        {
                            title: 'Reporte salida planta',
                            href: '/herramientas/reporte-salida-planta',
                            icon: FileBarChart,
                        },
                    ]
                  : []),
          ];

    const navSections: NavSection[] = [
        {
            title: 'Configuración',
            icon: Settings,
            items: configuracionItems,
            defaultOpen: true,
        },
        {
            title: 'Contratistas',
            icon: Building2,
            items: contratistasItems,
            defaultOpen: true,
        },
        {
            title: 'Documentación',
            icon: FileText,
            items: documentacionItems,
            defaultOpen: true,
        },
        {
            title: 'Ayuda',
            icon: BookOpen,
            items: [
                {
                    title: 'Centro de Ayuda',
                    href: '/ayuda',
                    icon: BookOpen,
                },
            ],
            defaultOpen: true,
        },
        {
            title: 'Herramientas',
            icon: Wrench,
            items: herramientasItems,
            defaultOpen: true,
        },
    ].filter((section) => section.items.length > 0);

    return (
        <Sidebar collapsible="icon" variant="inset" className="portal-sidebar">
            <SidebarHeader className="portal-sidebar-section border-b border-sidebar-border/70 px-3 py-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild className="h-12">
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="portal-sidebar-section px-1">
                <NavMain primaryItem={dashboardItem} sections={navSections} />
            </SidebarContent>

            <SidebarFooter className="portal-sidebar-section border-t border-sidebar-border/70">
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}

