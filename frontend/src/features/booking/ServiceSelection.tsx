import { useBooking, formatDuration } from './BookingContext'
import { useServicios } from '@/features/hooks'
import { Check, Plus } from 'lucide-react'
import { useState } from 'react'

export function ServiceSelection() {
  const { state, dispatch } = useBooking()
  const { data: servicios, isLoading } = useServicios()
  const [categoriaActiva, setCategoriaActiva] = useState('Todos')

  if (isLoading) {
    return (
      <div className="space-y-4">
        {Array.from({ length: 4 }).map((_, i) => (
          <div key={i} className="h-32 bg-gray-100 rounded-2xl animate-pulse" />
        ))}
      </div>
    )
  }

  const categorias = ['Todos', ...new Set((servicios ?? []).map((s) => s.categoria).filter(Boolean))]

  const filtrados = categoriaActiva === 'Todos'
    ? servicios
    : (servicios ?? []).filter((s) => s.categoria === categoriaActiva)

  const isSelected = (id: number) => state.selectedServices.some((s) => s.id === id)

  return (
    <div>
      <h2 className="text-2xl md:text-4xl font-bold tracking-tight mb-2">Servicios</h2>
      <p className="text-gray-500 mb-6">Selecciona uno o más servicios para tu reserva</p>

      {categorias.length > 1 && (
        <div className="flex gap-3 overflow-x-auto pb-2 mb-8 scrollbar-hide">
          {categorias.map((cat) => (
            <button
              key={cat}
              onClick={() => setCategoriaActiva(cat)}
              className={`shrink-0 rounded-full px-5 py-2 text-sm font-medium transition-colors
                ${categoriaActiva === cat
                  ? 'bg-primary text-white'
                  : 'bg-gray-100 border border-gray-200 hover:bg-gray-200'
                }
              `}
            >
              {cat}
            </button>
          ))}
        </div>
      )}

      <div className="space-y-4">
        {(filtrados ?? []).map((servicio) => {
          const selected = isSelected(servicio.id)
          return (
            <div
              key={servicio.id}
              onClick={() => dispatch({ type: 'TOGGLE_SERVICE', service: servicio })}
              className={`relative bg-white rounded-2xl p-4 md:p-6 shadow-sm cursor-pointer transition-all hover:shadow-md
                ${selected ? 'border-2 border-primary' : 'border border-gray-200'}
              `}
            >
              <div className="flex gap-4">
                {servicio.imagen && (
                  <img
                    src={`/img/${servicio.imagen}`}
                    alt={servicio.nombre}
                    className="w-20 h-20 rounded-lg object-cover flex-shrink-0"
                    loading="lazy"
                  />
                )}
                <div className="flex-1 min-w-0">
                  <h3 className="font-semibold text-lg">{servicio.nombre}</h3>
                  {servicio.descripcion && (
                    <p className="text-sm text-gray-400 mt-1 line-clamp-2">{servicio.descripcion}</p>
                  )}
                  <div className="flex items-center gap-4 mt-2 text-sm">
                    <span className="text-gray-500">{formatDuration(servicio.duracion_minutos)}</span>
                    <span className="font-bold text-black">${Number(servicio.precio).toLocaleString('es-CO')}</span>
                  </div>
                </div>

                <div
                  className={`absolute bottom-4 right-4 md:bottom-6 md:right-6 w-8 h-8 rounded-full flex items-center justify-center
                    ${selected ? 'bg-primary text-white' : 'border border-gray-300 text-gray-400'}
                  `}
                >
                  {selected ? <Check className="w-4 h-4" /> : <Plus className="w-4 h-4" />}
                </div>
              </div>
            </div>
          )
        })}
      </div>
    </div>
  )
}
