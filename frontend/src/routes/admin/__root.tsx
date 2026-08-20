import { Outlet, createRoute, Link, useRouterState, redirect } from '@tanstack/react-router'
import { rootRoute } from '../__root'
import { ChartLine, CalendarCheck, Paintbrush, Clock, Calendar, Globe, LogOut, Sun, Moon } from 'lucide-react'
import { cn } from '@/lib/utils'
import { useTheme } from 'next-themes'
import { useEffect, useState } from 'react'

const links = [
  { to: '/admin/dashboard', icon: ChartLine, label: 'Dashboard' },
  { to: '/admin/reservas', icon: CalendarCheck, label: 'Reservas' },
  { to: '/admin/servicios', icon: Paintbrush, label: 'Servicios' },
  { to: '/admin/horarios', icon: Clock, label: 'Horarios' },
  { to: '/admin/calendario', icon: Calendar, label: 'Calendario' },
]

export const adminRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/admin',
  beforeLoad: async () => {
    try {
      const res = await fetch('/admin/api/obtener_reservas.php', { credentials: 'include' })
      if (!res.ok) throw redirect({ to: '/admin/login' })
    } catch (e) {
      if (e instanceof Error && e.message.includes('redirect')) throw e
      throw redirect({ to: '/admin/login' })
    }
  },
  component: AdminLayout,
})

function AdminLayout() {
  const router = useRouterState()
  const currentPath = router.location.pathname
  const { theme, setTheme } = useTheme()
  const [mounted, setMounted] = useState(false)

  useEffect(() => { setMounted(true) }, [])

  return (
    <div className="flex h-screen overflow-hidden bg-surface">
      <aside className="w-64 bg-white shadow-lg flex-shrink-0 flex flex-col border-r border-gray-100">
        <div className="p-6 bg-primary text-white">
          <div className="flex items-center gap-3">
            <img src="/img/Favicon-Page.png" alt="Logo" className="w-10 h-10 rounded" />
            <div>
              <h1 className="text-base font-bold">Pabón Studio</h1>
              <p className="text-xs text-gray-400">Panel Admin</p>
            </div>
          </div>
        </div>
        <nav className="flex-1 p-4 space-y-1" aria-label="Navegación principal">
          {links.map(({ to, icon: Icon, label }) => {
            const active = currentPath === to
            return (
              <Link
                key={to}
                to={to}
                aria-current={active ? 'page' : undefined}
                className={cn(
                  'flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-medium transition-all',
                  active
                    ? 'bg-primary text-white shadow-md'
                    : 'text-gray-600 hover:bg-gray-100'
                )}
              >
                <Icon className="w-5 h-5" />
                <span>{label}</span>
              </Link>
            )
          })}
        </nav>
        <div className="p-4 border-t space-y-1">
          <a href="/" className="flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-gray-600 hover:bg-gray-100 transition-colors">
            <Globe className="w-5 h-5" />
            <span>Ver Sitio Web</span>
          </a>
          <a href="/admin/logout.php" className="flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-red-500 hover:bg-red-50 transition-colors">
            <LogOut className="w-5 h-5" />
            <span>Cerrar Sesión</span>
          </a>
        </div>
      </aside>

      <div className="flex-1 flex flex-col overflow-hidden">
        <header className="bg-white shadow-sm px-8 py-4 flex items-center justify-between border-b border-gray-100">
          <div>
            <h2 className="text-lg font-bold text-primary">Panel de Administración</h2>
            <p className="text-sm text-gray-500">
              {new Date().toLocaleDateString('es-CO', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
            </p>
          </div>
          <div className="flex items-center gap-3">
            {mounted && (
              <button
                onClick={() => setTheme(theme === 'dark' ? 'light' : 'dark')}
                className="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors"
                aria-label="Cambiar tema"
              >
                {theme === 'dark' ? <Sun className="w-4 h-4 text-yellow-500" /> : <Moon className="w-4 h-4 text-gray-500" />}
              </button>
            )}
            <span className="text-sm text-gray-400">{new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' })}</span>
            <div className="w-9 h-9 bg-primary rounded-full flex items-center justify-center text-white font-bold text-xs">
              A
            </div>
          </div>
        </header>
        <main className="flex-1 overflow-y-auto p-8">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
