import { useQuery } from '@tanstack/react-query'
import { getServicios } from '@/services/api'
import type { Servicio } from '@/types'
import { Clock } from 'lucide-react'
import { useState } from 'react'
import { formatDuration, formatPrice } from '@/lib/utils'

export function ServiceList() {
  const { data: servicios, isLoading } = useQuery({
    queryKey: ['servicios'],
    queryFn: getServicios,
  })

  const [categoria, setCategoria] = useState('Todos')

  const filtrados = servicios?.filter((s: Servicio) =>
    categoria === 'Todos' ? true : s.categoria === categoria
  )

  const categorias = ['Todos', ...new Set((servicios ?? []).map((s: Servicio) => s.categoria))]

  return (
    <div>
      <h2 className="text-2xl font-bold mb-4">Servicios</h2>
      <div className="flex gap-2 overflow-x-auto pb-2 mb-4 border-b border-gray-100 scrollbar-hide">
        {categorias.map((cat) => (
          <button
            key={cat}
            onClick={() => setCategoria(cat)}
            className={`px-4 py-1.5 rounded-full text-sm font-medium whitespace-nowrap transition-colors ${categoria === cat ? 'bg-primary text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'}`}
          >
            {cat}
          </button>
        ))}
      </div>

      {isLoading && (
        <div className="space-y-4">
          {[1, 2, 3].map((i) => (
            <div key={i} className="flex gap-4 p-4 bg-white rounded-2xl shadow-sm border border-gray-100 items-center animate-pulse">
              <div className="w-20 h-20 bg-gray-200 rounded-lg" />
              <div className="flex-1 space-y-2">
                <div className="h-5 bg-gray-200 rounded w-2/3" />
                <div className="h-4 bg-gray-200 rounded w-1/2" />
              </div>
            </div>
          ))}
        </div>
      )}

      <div className="flex flex-col gap-4">
        {filtrados?.map((servicio: Servicio) => (
          <div key={servicio.id} className="flex gap-4 p-4 bg-white rounded-2xl shadow-sm border border-gray-100 items-center">
            {servicio.imagen
              ? <img alt={servicio.nombre} className="w-16 h-16 sm:w-20 sm:h-20 rounded-lg object-cover shrink-0" src={`/img/${servicio.imagen}`} loading="lazy" />
              : <div className="w-16 h-16 sm:w-20 sm:h-20 rounded-lg bg-gradient-to-br from-gray-700 to-gray-900 flex items-center justify-center shrink-0"><span className="text-white text-xs">Sin imagen</span></div>
            }
            <div className="flex-1 min-w-0">
              <h3 className="font-semibold text-lg">{servicio.nombre}</h3>
              <p className="text-sm text-gray-500 mb-1 hidden sm:block">{servicio.descripcion}</p>
              <div className="flex items-center text-sm text-gray-600 gap-2 sm:gap-4">
                <span className="flex items-center gap-1 whitespace-nowrap"><Clock className="w-4 h-4 shrink-0" /> {formatDuration(servicio.duracion_minutos)}</span>
                <span className="font-semibold text-black whitespace-nowrap">{formatPrice(servicio.precio)}</span>
              </div>
            </div>
            <a href={`/reservar?servicio=${servicio.id}`} className="px-5 py-2.5 sm:px-6 sm:py-3 bg-primary text-white rounded-full text-sm font-medium hover:bg-gray-800 transition-colors shrink-0">
              Reservar
            </a>
          </div>
        ))}
      </div>
    </div>
  )
}
