import { createRoute } from '@tanstack/react-router'
import { adminRoute } from './__root'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog'
import { useReservas } from '@/features/hooks'
import { DatePicker } from '@/components/DatePicker'
import { useState } from 'react'
import { Search, RotateCcw, Eye, Edit, Trash2 } from 'lucide-react'
import { toast } from 'sonner'
import { useQueryClient } from '@tanstack/react-query'

export const adminReservasRoute = createRoute({
  getParentRoute: () => adminRoute,
  path: '/reservas',
  component: AdminReservas,
})

function AdminReservas() {
  const queryClient = useQueryClient()
  const [filtros, setFiltros] = useState<Record<string, string>>({})
  const [fechaFilter, setFechaFilter] = useState('')
  const { data: reservas, isLoading } = useReservas(filtros)
  const [detailModal, setDetailModal] = useState(false)
  const [estadoModal, setEstadoModal] = useState(false)
  const [selected, setSelected] = useState<any>(null)
  const [nuevoEstado, setNuevoEstado] = useState('')
  const [nuevoPago, setNuevoPago] = useState('')

  const applyFilters = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    const f: Record<string, string> = {}
    for (const [k, v] of form.entries()) if (v) f[k] = v as string
    if (fechaFilter) f['fecha'] = fechaFilter
    setFiltros(f)
  }

  const cambiarEstado = async () => {
    const formData = new FormData()
    formData.append('accion', 'cambiar_estado')
    formData.append('reserva_id', String(selected?.id))
    formData.append('estado', nuevoEstado || selected?.estado)
    formData.append('estado_pago', nuevoPago || selected?.estado_pago)
    await fetch('/admin/reservas.php', { method: 'POST', credentials: 'include', body: formData })
    queryClient.invalidateQueries({ queryKey: ['reservas'] })
    setEstadoModal(false)
    toast.success('Estado actualizado')
  }

  const cancelarReserva = async (id: number) => {
    await fetch(`/admin/api/eliminar_reserva.php?id=${id}`, { method: 'DELETE', credentials: 'include' })
    queryClient.invalidateQueries({ queryKey: ['reservas'] })
    toast.success('Reserva cancelada')
  }

  const abrirDetalles = (r: any) => { setSelected(r); setDetailModal(true) }
  const abrirEstado = (r: any) => { setSelected(r); setNuevoEstado(r.estado); setNuevoPago(r.estado_pago); setEstadoModal(true) }

  return (
    <div>
      <Card className="mb-6">
        <CardContent className="p-6">
          <form onSubmit={applyFilters} className="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Buscar</label>
              <Input name="busqueda" placeholder="Nombre o código..." />
            </div>
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Fecha</label>
              <DatePicker value={fechaFilter} onChange={setFechaFilter} placeholder="Todas las fechas" />
            </div>
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Estado</label>
              <select name="estado" className="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-gray-900">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="confirmada">Confirmada</option>
                <option value="cancelada">Cancelada</option>
              </select>
            </div>
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Servicio</label>
              <select name="servicio" className="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-gray-900">
                <option value="">Todos</option>
              </select>
            </div>
            <div className="md:col-span-4 flex gap-2">
              <Button type="submit" className="bg-primary hover:bg-gray-800 text-white rounded-full"><Search className="w-4 h-4 mr-2" />Filtrar</Button>
              <Button type="button" variant="outline" onClick={() => { setFiltros({}); setFechaFilter(''); }}><RotateCcw className="w-4 h-4 mr-2" />Limpiar</Button>
            </div>
          </form>
        </CardContent>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead className="bg-primary text-white">
              <tr>
                <th className="px-6 py-4 text-left">Código</th>
                <th className="px-6 py-4 text-left">Cliente</th>
                <th className="px-6 py-4 text-left">Servicio</th>
                <th className="px-6 py-4 text-left">Fecha y Hora</th>
                <th className="px-6 py-4 text-left">Estado</th>
                <th className="px-6 py-4 text-left">Pago</th>
                <th className="px-6 py-4 text-left">Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y">
              {isLoading ? (
                <tr><td colSpan={7} className="px-6 py-12 text-center text-gray-400">Cargando...</td></tr>
              ) : (!reservas || reservas.length === 0) ? (
                <tr><td colSpan={7} className="px-6 py-12 text-center text-gray-400"><Search className="w-10 h-10 mx-auto mb-3 text-gray-300" />No se encontraron reservas</td></tr>
              ) : (
                reservas.map((r: any) => (
                  <tr key={r.id} className="hover:bg-gray-50">
                    <td className="px-6 py-4 font-mono text-xs">{r.id}</td>
                    <td className="px-6 py-4"><p className="font-medium">{r.nombre_cliente || r.extendedProps?.cliente_nombre}</p><p className="text-xs text-gray-400">{r.correo || r.extendedProps?.cliente_email}</p></td>
                    <td className="px-6 py-4">{r.servicio_nombre || r.title}</td>
                    <td className="px-6 py-4 text-xs">{r.fecha || r.start?.split('T')[0]} / {r.hora_inicio || r.start?.split('T')[1]?.substring(0, 5)}</td>
                    <td className="px-6 py-4"><Badge variant={r.estado === 'confirmada' ? 'default' : r.estado === 'cancelada' ? 'destructive' : 'secondary'} className="text-xs">{r.estado || 'pendiente'}</Badge></td>
                    <td className="px-6 py-4"><Badge variant="outline" className="text-xs">{r.estado_pago || 'pendiente'}</Badge></td>
                    <td className="px-6 py-4">
                      <div className="flex gap-1">
                        <Button variant="ghost" size="sm" onClick={() => abrirDetalles(r)}><Eye className="w-4 h-4" /></Button>
                        <Button variant="ghost" size="sm" onClick={() => abrirEstado(r)}><Edit className="w-4 h-4" /></Button>
                        <Button variant="ghost" size="sm" className="text-red-500" onClick={() => cancelarReserva(r.id)}><Trash2 className="w-4 h-4" /></Button>
                      </div>
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </Card>

      <Dialog open={detailModal} onOpenChange={setDetailModal}>
        <DialogContent className="max-w-lg">
          <DialogHeader><DialogTitle>Detalles de Reserva</DialogTitle></DialogHeader>
          {selected && (
            <div className="space-y-3">
              <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Código</p><p className="font-bold text-lg">{selected.id}</p></div>
              <div className="grid grid-cols-2 gap-3">
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Cliente</p><p className="font-semibold">{selected.nombre_cliente || selected.extendedProps?.cliente_nombre}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Email</p><p>{selected.correo || selected.extendedProps?.cliente_email}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Teléfono</p><p>{selected.telefono || selected.extendedProps?.cliente_telefono}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Servicio</p><p className="font-semibold">{selected.servicio_nombre || selected.title}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Fecha</p><p>{selected.fecha || selected.start?.split('T')[0]}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Horario</p><p>{selected.hora_inicio || selected.start?.split('T')[1]?.substring(0, 5)} - {selected.hora_fin || selected.end?.split('T')[1]?.substring(0, 5)}</p></div>
              </div>
              {selected.mensaje && <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400">Notas</p><p>{selected.mensaje}</p></div>}
              <DialogFooter><Button variant="outline" onClick={() => setDetailModal(false)}>Cerrar</Button></DialogFooter>
            </div>
          )}
        </DialogContent>
      </Dialog>

      <Dialog open={estadoModal} onOpenChange={setEstadoModal}>
        <DialogContent className="max-w-md">
          <DialogHeader><DialogTitle>Cambiar Estado</DialogTitle></DialogHeader>
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Estado de la Reserva</label>
              <select value={nuevoEstado} onChange={(e) => setNuevoEstado(e.target.value)} className="w-full border border-gray-300 rounded-lg px-4 py-2">
                <option value="pendiente">Pendiente</option>
                <option value="confirmada">Confirmada</option>
                <option value="cancelada">Cancelada</option>
              </select>
            </div>
            <div>
              <label className="block text-sm font-semibold text-gray-700 mb-2">Estado del Pago</label>
              <select value={nuevoPago} onChange={(e) => setNuevoPago(e.target.value)} className="w-full border border-gray-300 rounded-lg px-4 py-2">
                <option value="pendiente">Pendiente</option>
                <option value="pagado">Pagado</option>
                <option value="fallido">Fallido</option>
              </select>
            </div>
            <DialogFooter className="gap-2">
              <Button variant="outline" onClick={() => setEstadoModal(false)} className="flex-1">Cancelar</Button>
              <Button onClick={cambiarEstado} className="flex-1 bg-primary hover:bg-gray-800 text-white rounded-full">Guardar</Button>
            </DialogFooter>
          </div>
        </DialogContent>
      </Dialog>
    </div>
  )
}
