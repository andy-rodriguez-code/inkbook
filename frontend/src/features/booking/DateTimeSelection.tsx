import { useState } from 'react'
import { format } from 'date-fns'
import { es } from 'date-fns/locale'
import { useBooking } from './BookingContext'
import { useHorasDisponibles } from '@/features/hooks'
import { Calendar, Clock } from 'lucide-react'
import { Calendar as CalendarCmp } from '@/components/ui/calendar'
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover'

export function DateTimeSelection() {
  const { state, dispatch } = useBooking()
  const { date, time, selectedServices } = state
  const [open, setOpen] = useState(false)

  const servicioId = selectedServices[0]?.id ?? 0
  const today = new Date().toISOString().split('T')[0]!
  const effectiveDate = date || today

  const { data: horasData, isLoading } = useHorasDisponibles(effectiveDate || null, servicioId)

  const maxDate = new Date(Date.now() + 60 * 86400000).toISOString().split('T')[0]!

  const selected = date ? new Date(date + 'T00:00:00') : undefined
  const startMonth = today ? new Date(today + 'T00:00:00') : undefined
  const endMonth = maxDate ? new Date(maxDate + 'T00:00:00') : undefined

  const fechaFormateada = new Date(effectiveDate + 'T00:00:00').toLocaleDateString('es-CO', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })

  const esDomingo = new Date(effectiveDate + 'T00:00:00').getDay() === 0

  return (
    <div>
      <div className="flex items-center justify-between gap-3 mb-4">
        <h2 className="text-2xl md:text-4xl font-bold tracking-tight">Fecha y hora</h2>
        <div className="flex items-center gap-2">
          <span className="text-sm text-gray-500">Seleccione una fecha</span>
          <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger>
              <div
                className="w-10 h-10 bg-black rounded-full flex items-center justify-center shrink-0 hover:bg-gray-800 transition-colors cursor-pointer"
              >
                <Calendar className="w-5 h-5 text-white" />
              </div>
            </PopoverTrigger>
            <PopoverContent className="w-auto p-0" align="end">
              <CalendarCmp
                mode="single"
                selected={selected}
                onSelect={(d) => {
                  if (d) {
                    dispatch({ type: 'SET_DATE', date: format(d, 'yyyy-MM-dd') })
                    setOpen(false)
                  }
                }}
                startMonth={startMonth}
                endMonth={endMonth}
                locale={es}
              />
            </PopoverContent>
          </Popover>
        </div>
      </div>
      <div className="bg-white border border-gray-200 rounded-lg px-4 py-3 mb-4 text-center">
        <p className="text-lg md:text-xl font-semibold text-black">{fechaFormateada}</p>
      </div>

      <div>
        <p className="text-sm font-semibold text-gray-700 mb-3 flex items-center gap-2">
          <Clock className="w-4 h-4" /> Horarios disponibles
        </p>

        {isLoading ? (
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            {Array.from({ length: 8 }).map((_, i) => (
              <div key={i} className="h-12 bg-gray-100 rounded-lg animate-pulse" />
            ))}
          </div>
        ) : horasData?.cerrado || esDomingo ? (
          <div className="bg-red-50 border border-red-200 rounded-xl p-4 text-red-600 text-sm">
            Cerrado{esDomingo ? ' — no se trabajan los domingos' : ''}
          </div>
        ) : !horasData?.horarios?.length ? (
          <div className="bg-yellow-50 border border-yellow-200 rounded-xl p-4 text-yellow-700 text-sm">
            No hay horarios disponibles para esta fecha.
          </div>
        ) : (
          <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            {horasData.horarios.map((slot) => (
              <button
                key={slot.hora}
                disabled={!slot.disponible}
                onClick={() => {
                  if (!date) dispatch({ type: 'SET_DATE', date: today })
                  dispatch({ type: 'SET_TIME', time: slot.hora })
                }}
                className={`relative py-3 px-4 rounded-lg border text-center font-semibold transition-all text-sm
                  ${!slot.disponible
                    ? 'opacity-30 cursor-not-allowed border-gray-200 bg-gray-50'
                    : time === slot.hora
                      ? 'border-2 border-primary text-primary shadow-sm bg-primary/5'
                      : 'border border-gray-200 bg-white hover:border-primary hover:shadow-sm'
                  }
                `}
              >
                <span className="relative z-10">
                  {slot.hora} - {slot.hora_fin}
                </span>
              </button>
            ))}
          </div>
        )}
      </div>
    </div>
  )
}
