import { createRoute } from '@tanstack/react-router'
import { adminRoute } from './__root'
import { useServicios, useDashboard } from '@/features/hooks'
import { Card, CardContent } from '@/components/ui/card'
import { CalendarDays, DollarSign, Paintbrush, Clock, TrendingUp } from 'lucide-react'
import { CardSkeleton, TableRowSkeleton } from '@/components/Skeleton'

export const adminDashboardRoute = createRoute({
  getParentRoute: () => adminRoute,
  path: '/dashboard',
  component: AdminDashboard,
})

function AdminDashboard() {
  const { data: servicios } = useServicios()
  const { data: dashboardData, isLoading } = useDashboard()

  const s = dashboardData?.stats ?? {}

  const stats = [
    { label: 'Reservas de Hoy', value: s.reservas_hoy ?? '—', icon: CalendarDays, bg: 'bg-blue-100', text: 'text-blue-700', badge: 'Hoy' },
    { label: 'Reservas esta Semana', value: s.reservas_semana ?? '—', icon: TrendingUp, bg: 'bg-purple-100', text: 'text-purple-700', badge: 'Semana' },
    { label: 'Reservas este Mes', value: s.reservas_mes ?? '—', icon: CalendarDays, bg: 'bg-green-100', text: 'text-green-700', badge: 'Mes' },
    { label: 'Ingresos del Mes', value: s.ingresos_mes != null ? `$${Number(s.ingresos_mes).toLocaleString('es-CO')}` : '$0', icon: DollarSign, bg: 'bg-yellow-100', text: 'text-yellow-700', badge: 'Ingresos' },
    { label: 'Servicios Activos', value: servicios?.length ?? 0, icon: Paintbrush, bg: 'bg-indigo-100', text: 'text-indigo-700', badge: 'Activos' },
    { label: 'Reservas Pendientes', value: s.reservas_pendientes ?? '—', icon: Clock, bg: 'bg-orange-100', text: 'text-orange-700', badge: 'Pendientes' },
  ]

  const reservasRecientes = dashboardData?.reservas_recientes ?? []
  const serviciosPopulares = dashboardData?.servicios_populares ?? []

  return (
    <div>
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        {stats.map((st) => (
          <Card key={st.label} className="hover:-translate-y-1 transition-transform">
            <CardContent className="p-6">
              <div className="flex items-center justify-between mb-4">
                <div className={`w-12 h-12 ${st.bg} rounded-lg flex items-center justify-center`}>
                  <st.icon className={`w-6 h-6 ${st.text}`} />
                </div>
                <span className={`text-xs font-semibold px-3 py-1 rounded-full ${st.bg} ${st.text}`}>
                  {st.badge}
                </span>
              </div>
              <h3 className="text-3xl font-bold text-primary mb-1">{isLoading ? '—' : st.value}</h3>
              <p className="text-gray-500 text-sm">{st.label}</p>
            </CardContent>
          </Card>
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card className="lg:col-span-2">
          <div className="p-6 border-b bg-gradient-to-r from-gray-50 to-white">
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold text-primary flex items-center gap-2">
                <CalendarDays className="w-5 h-5" />
                Reservas Recientes
              </h3>
            </div>
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-gray-600 uppercase text-xs">
                <tr>
                  <th className="px-6 py-3 text-left">Cliente</th>
                  <th className="px-6 py-3 text-left">Servicio</th>
                  <th className="px-6 py-3 text-left">Fecha</th>
                  <th className="px-6 py-3 text-left">Estado</th>
                  <th className="px-6 py-3 text-left">Pago</th>
                </tr>
              </thead>
              <tbody className="divide-y">
                {isLoading ? (
                  <>
                    <TableRowSkeleton cols={5} />
                    <TableRowSkeleton cols={5} />
                    <TableRowSkeleton cols={5} />
                  </>
                ) : reservasRecientes.length === 0 ? (
                  <tr>
                    <td colSpan={5} className="px-6 py-12 text-center text-gray-400">
                      <CalendarDays className="w-8 h-8 mx-auto mb-3 text-gray-300" />
                      No hay reservas recientes
                    </td>
                  </tr>
                ) : (
                  reservasRecientes.map((r: any) => (
                    <tr key={r.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4">
                        <p className="font-semibold text-gray-800">{r.nombre_cliente}</p>
                        <p className="text-xs text-gray-400">{r.id}</p>
                      </td>
                      <td className="px-6 py-4 text-sm text-gray-700">{r.servicio}</td>
                      <td className="px-6 py-4 text-sm">
                        <p className="text-gray-800">{new Date(r.fecha + 'T00:00:00').toLocaleDateString('es-CO')}</p>
                        <p className="text-gray-500">{r.hora_inicio}</p>
                      </td>
                      <td className="px-6 py-4">
                        <span className={`px-3 py-1 text-xs font-semibold rounded-full ${r.estado === 'confirmada' ? 'text-green-700 bg-green-100' : 'text-yellow-700 bg-yellow-100'}`}>
                          {r.estado === 'confirmada' ? 'Confirmada' : 'Pendiente'}
                        </span>
                      </td>
                      <td className="px-6 py-4">
                        <span className={`px-3 py-1 text-xs font-semibold rounded-full ${r.estado_pago === 'pagado' ? 'text-blue-700 bg-blue-100' : 'text-orange-700 bg-orange-100'}`}>
                          {r.estado_pago === 'pagado' ? 'Pagado' : 'Pendiente'}
                        </span>
                      </td>
                    </tr>
                  ))
                )}
              </tbody>
            </table>
          </div>
        </Card>

        <Card>
          <div className="p-6 border-b bg-gradient-to-r from-gray-50 to-white">
            <h3 className="text-lg font-bold text-primary flex items-center gap-2">
              <Paintbrush className="w-5 h-5" />
              Servicios Populares
            </h3>
          </div>
          <div className="p-6 space-y-4">
            {serviciosPopulares.length === 0 ? (
              <p className="text-sm text-gray-400 text-center py-4">Sin datos</p>
            ) : (
              serviciosPopulares.map((sp: any) => (
                <div key={sp.nombre}>
                  <div className="flex items-center justify-between mb-2">
                    <span className="text-sm font-semibold text-gray-700">{sp.nombre}</span>
                    <span className="text-sm font-bold text-primary">{sp.cantidad}</span>
                  </div>
                  <div className="w-full bg-gray-200 rounded-full h-2">
                    <div className="bg-primary h-2 rounded-full" style={{ width: `${sp.porcentaje}%` }} />
                  </div>
                  <p className="text-xs text-gray-500 mt-1">{sp.porcentaje}% del total</p>
                </div>
              ))
            )}
          </div>
        </Card>
      </div>
    </div>
  )
}
