import { createRoute } from '@tanstack/react-router'
import { adminRoute } from './__root'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog'
import { DatePicker } from '@/components/DatePicker'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useServicios } from '@/features/hooks'
import { useState } from 'react'
import { Plus, Trash2, ChevronLeft, ChevronRight } from 'lucide-react'
import { toast } from 'sonner'

export const adminCalendarioRoute = createRoute({
  getParentRoute: () => adminRoute,
  path: '/calendario',
  component: AdminCalendario,
})

function AdminCalendario() {
  const queryClient = useQueryClient()
  const { data: servicios } = useServicios()
  const { data: events } = useQuery({
    queryKey: ['calendar-events'],
    queryFn: () => fetch('/admin/api/obtener_reservas.php', { credentials: 'include' }).then(r => r.json()).catch(() => []),
    staleTime: 30_000,
  })

  const today = new Date()
  const [currentMonth, setCurrentMonth] = useState(today.getMonth())
  const [currentYear, setCurrentYear] = useState(today.getFullYear())
  const [viewModal, setViewModal] = useState(false)
  const [newModal, setNewModal] = useState(false)
  const [selectedEvent, setSelectedEvent] = useState<any>(null)
  const [newDate, setNewDate] = useState('')
  const [newCliente, setNewCliente] = useState('')
  const [newEmail, setNewEmail] = useState('')
  const [newTelefono, setNewTelefono] = useState('')
  const [newHora, setNewHora] = useState('09:00')
  const [newServicio, setNewServicio] = useState('')
  const [newNotas, setNewNotas] = useState('')

  const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
  const dayNames = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb']

  const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate()
  const firstDay = new Date(currentYear, currentMonth, 1).getDay()

  const isToday = (day: number) => day === today.getDate() && currentMonth === today.getMonth() && currentYear === today.getFullYear()

  const getEventsForDay = (day: number) => {
    const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`
    if (!events || !Array.isArray(events)) return []
    return events.filter((e: any) => e.start?.startsWith(dateStr))
  }

  const handleDayClick = (day: number) => {
    const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`
    const dayEvents = getEventsForDay(day)
    if (dayEvents.length > 0) {
      setSelectedEvent(dayEvents[0])
      setViewModal(true)
    } else {
      openNewModal(dateStr)
    }
  }

  const openNewModal = (dateStr?: string) => {
    setNewDate(dateStr || `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`)
    setNewCliente('')
    setNewEmail('')
    setNewTelefono('')
    setNewHora('09:00')
    setNewServicio('')
    setNewNotas('')
    setNewModal(true)
  }

  const goToday = () => { setCurrentMonth(today.getMonth()); setCurrentYear(today.getFullYear()) }

  const handlePrevMonth = () => {
    if (currentMonth === 0) { setCurrentMonth(11); setCurrentYear(y => y - 1) }
    else setCurrentMonth(m => m - 1)
  }
  const handleNextMonth = () => {
    if (currentMonth === 11) { setCurrentMonth(0); setCurrentYear(y => y + 1) }
    else setCurrentMonth(m => m + 1)
  }

  const deleteEvent = async (id: number) => {
    await fetch(`/admin/api/eliminar_reserva.php?id=${id}`, { method: 'DELETE', credentials: 'include' })
    queryClient.invalidateQueries({ queryKey: ['calendar-events'] })
    setViewModal(false)
    toast.success('Reserva cancelada exitosamente')
  }

  const saveReservation = async () => {
    const res = await fetch('/admin/api/guardar_reserva.php', {
      method: 'POST',
      credentials: 'include',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        servicio_id: newServicio,
        cliente_nombre: newCliente,
        cliente_email: newEmail,
        cliente_telefono: newTelefono,
        fecha: newDate,
        hora_inicio: newHora,
        notas: newNotas,
      }),
    })
    queryClient.invalidateQueries({ queryKey: ['calendar-events'] })
    setNewModal(false)
  }

  return (
    <div>
      <style>{`
        .calendar-cell { position: relative; transition: all 0.2s; cursor: pointer; }
        .calendar-cell:hover:not(.empty) { background: #f5f5f5; }
        .calendar-cell.today { box-shadow: inset 0 0 0 2px #111111; }
        .calendar-cell.empty { cursor: default; }
        .calendar-event { background: #111111; color: white; font-size: 0.65rem; padding: 1px 5px; border-radius: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; margin-bottom: 1px; }
        .calendar-event.confirmada { background: #10B981; }
        .calendar-event.cancelada { background: #EF4444; }
      `}</style>

      <div className="flex justify-between items-center mb-6">
        <h3 className="text-xl font-bold text-primary">Calendario de Reservas</h3>
        <div className="flex gap-2">
          <Button variant="outline" size="sm" onClick={goToday}>Hoy</Button>
          <Button className="bg-primary hover:bg-gray-800 text-white rounded-full" size="sm" onClick={() => openNewModal()}>
            <Plus className="w-4 h-4 mr-1" /> Nueva Reserva
          </Button>
        </div>
      </div>

      <Card>
        <CardContent className="p-6">
          <div className="flex items-center justify-between mb-6">
            <Button variant="outline" size="sm" onClick={() => { setCurrentYear(y => y - 1) }} title="Año anterior">
              <ChevronLeft className="w-4 h-4" /><ChevronLeft className="w-4 h-4 -ml-2" />
            </Button>
            <Button variant="ghost" size="sm" onClick={handlePrevMonth} className="text-lg">
              <ChevronLeft className="w-5 h-5 mr-1" />
            </Button>
            <h4 className="text-xl font-bold text-primary min-w-[200px] text-center">{monthNames[currentMonth]} {currentYear}</h4>
            <Button variant="ghost" size="sm" onClick={handleNextMonth} className="text-lg">
              <ChevronRight className="w-5 h-5 ml-1" />
            </Button>
            <Button variant="outline" size="sm" onClick={() => { setCurrentYear(y => y + 1) }} title="Año siguiente">
              <ChevronRight className="w-4 h-4" /><ChevronRight className="w-4 h-4 -ml-2" />
            </Button>
          </div>

          <div className="grid grid-cols-7 gap-1">
            {dayNames.map(d => (
              <div key={d} className="text-center text-xs font-semibold text-gray-400 py-3 uppercase tracking-wider">{d}</div>
            ))}
            {Array.from({ length: firstDay }).map((_, i) => (
              <div key={`empty-${i}`} className="calendar-cell empty h-24 bg-gray-50 rounded-lg" />
            ))}
            {Array.from({ length: daysInMonth }).map((_, i) => {
              const day = i + 1
              const todayClass = isToday(day)
              const dayEvents = getEventsForDay(day)
              return (
                <div
                  key={day}
                  onClick={() => handleDayClick(day)}
                  className={`calendar-cell h-24 border border-gray-100 rounded-lg p-1.5 ${todayClass ? 'today' : ''} ${dayEvents.length > 0 ? 'bg-gray-50' : ''}`}
                >
                  <span className={`text-xs font-semibold inline-flex items-center justify-center w-6 h-6 rounded-full ${todayClass ? 'bg-primary text-white' : 'text-gray-600'}`}>
                    {day}
                  </span>
                  <div className="mt-1 space-y-0.5">
                    {dayEvents.slice(0, 3).map((ev: any, j: number) => (
                      <div key={j} className={`calendar-event ${ev.estado || ''}`} title={ev.title}>
                        {ev.title?.split(' - ')[0]}
                      </div>
                    ))}
                    {dayEvents.length > 3 && <div className="text-[10px] text-gray-400 font-medium">+{dayEvents.length - 3} más</div>}
                  </div>
                </div>
              )
            })}
          </div>
        </CardContent>
      </Card>

      <Dialog open={viewModal} onOpenChange={setViewModal}>
        <DialogContent className="max-w-lg">
          <DialogHeader>
            <DialogTitle>Detalles de Reserva</DialogTitle>
          </DialogHeader>
          {selectedEvent && (
            <div className="space-y-3">
              <div className="grid grid-cols-2 gap-3">
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Cliente</p><p className="font-semibold text-primary">{selectedEvent.extendedProps?.cliente_nombre || selectedEvent.title}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Servicio</p><p className="font-semibold text-primary">{selectedEvent.extendedProps?.servicio_nombre || ''}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Fecha</p><p className="font-semibold">{selectedEvent.start?.split('T')[0]}</p></div>
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Horario</p><p className="font-semibold">{selectedEvent.start?.split('T')[1]?.substring(0, 5)} - {selectedEvent.end?.split('T')[1]?.substring(0, 5)}</p></div>
              </div>
              {selectedEvent.extendedProps?.cliente_email && (
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Email</p><p className="font-semibold text-sm">{selectedEvent.extendedProps.cliente_email}</p></div>
              )}
              {selectedEvent.extendedProps?.cliente_telefono && (
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Teléfono</p><p className="font-semibold text-sm">{selectedEvent.extendedProps.cliente_telefono}</p></div>
              )}
              {selectedEvent.extendedProps?.notas && (
                <div className="bg-gray-50 p-4 rounded-xl"><p className="text-xs text-gray-400 mb-1">Notas</p><p className="text-sm">{selectedEvent.extendedProps.notas}</p></div>
              )}
              <DialogFooter className="gap-2">
                <Button variant="outline" onClick={() => setViewModal(false)} className="flex-1">Cerrar</Button>
                <Button variant="destructive" onClick={() => deleteEvent(selectedEvent.id)} className="flex-1"><Trash2 className="w-4 h-4 mr-1" /> Eliminar</Button>
              </DialogFooter>
            </div>
          )}
        </DialogContent>
      </Dialog>

      <Dialog open={newModal} onOpenChange={setNewModal}>
        <DialogContent className="max-w-xl">
          <DialogHeader>
            <DialogTitle>Nueva Reserva</DialogTitle>
          </DialogHeader>
          <form className="space-y-4" onSubmit={(e) => { e.preventDefault(); saveReservation() }}>
            <div className="bg-gray-50 p-4 rounded-xl">
              <Label htmlFor="newDate" className="text-sm font-semibold text-gray-700 mb-2 block">Fecha</Label>
              <DatePicker value={newDate} onChange={setNewDate} placeholder="Elegí la fecha" />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div>
                <Label htmlFor="newServicio">Servicio</Label>
                <Select value={newServicio} onValueChange={(v) => setNewServicio(v ?? '')}>
                  <SelectTrigger><SelectValue placeholder="Seleccionar" /></SelectTrigger>
                  <SelectContent>
                    {(servicios ?? []).map((s: any) => (
                      <SelectItem key={s.id} value={String(s.id)}>{s.nombre}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
              <div>
                <Label htmlFor="newHora">Hora</Label>
                <Select value={newHora} onValueChange={(v) => setNewHora(v ?? '')}>
                  <SelectTrigger><SelectValue /></SelectTrigger>
                  <SelectContent>
                    {['09:00','09:30','10:00','10:30','11:00','11:30','12:00','12:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30','17:00','17:30','18:00'].map(h => (
                      <SelectItem key={h} value={h}>{h}</SelectItem>
                    ))}
                  </SelectContent>
                </Select>
              </div>
            </div>
            <div>
              <Label htmlFor="newCliente">Nombre del Cliente *</Label>
              <Input id="newCliente" value={newCliente} onChange={(e) => setNewCliente(e.target.value)} placeholder="Nombre completo" />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <div><Label htmlFor="newEmail">Email *</Label><Input id="newEmail" type="email" value={newEmail} onChange={(e) => setNewEmail(e.target.value)} placeholder="email@ejemplo.com" /></div>
              <div><Label htmlFor="newTelefono">Teléfono *</Label><Input id="newTelefono" type="tel" value={newTelefono} onChange={(e) => setNewTelefono(e.target.value)} placeholder="+57 300 123 4567" /></div>
            </div>
            <div>
              <Label htmlFor="newNotas">Notas</Label><Input id="newNotas" value={newNotas} onChange={(e) => setNewNotas(e.target.value)} placeholder="Notas adicionales..." />
            </div>
            <DialogFooter className="gap-2 pt-2">
              <Button variant="outline" type="button" onClick={() => setNewModal(false)} className="flex-1">Cancelar</Button>
              <Button type="submit" className="flex-1 bg-primary hover:bg-gray-800 text-white rounded-full" disabled={!newCliente || !newEmail || !newTelefono || !newServicio}>
                Guardar Reserva
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </div>
  )
}
