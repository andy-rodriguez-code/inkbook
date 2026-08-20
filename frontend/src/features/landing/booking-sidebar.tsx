import { useQuery } from '@tanstack/react-query'
import { getHorarios } from '@/services/api'
import { Clock, MapPin, ChevronUp } from 'lucide-react'

const DIA_NOMBRES = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']

export function BookingSidebar() {
  const { data: horarios } = useQuery({ queryKey: ['horarios'], queryFn: getHorarios })

  const now = new Date()
  const diaHoy = now.getDay()

  return (
    <div className="sticky top-6 flex flex-col gap-6">
      <div className="bg-white rounded-2xl p-6 shadow-md border border-gray-100">
        <a
          href="/reservar"
          className="block w-full py-3 mb-6 bg-primary text-white rounded-full font-medium text-lg hover:bg-gray-800 transition-colors text-center"
        >
          Reservar ahora
        </a>

        <div className="border-t border-b border-gray-100 py-4 mb-4">
          <div className="flex items-center justify-between mb-4 cursor-pointer">
            <div className="flex items-center gap-2">
              <Clock className="w-5 h-5 text-gray-500" />
              <span className="font-medium text-sm">
                {(() => {
                  if (!horarios) return 'Cargando...'
                  const hoy = horarios[diaHoy]
                  if (!hoy || !hoy.activo) return <span className="text-red-600">Cerrado</span>
                  const horaActual = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
                  if (horaActual >= hoy.apertura && horaActual < hoy.cierre) {
                    return <span className="text-green-600">Abierto</span>
                  }
                  return <span className="text-red-600">Cerrado</span>
                })()}
              </span>
            </div>
            <ChevronUp className="w-4 h-4 text-gray-400" />
          </div>
          <ul className="space-y-2 text-sm text-gray-600">
            {DIA_NOMBRES.map((nombre, i) => {
              const dia = horarios?.[i]
              const activo = dia?.activo ?? false
              const esHoy = i === diaHoy
              return (
                <li key={nombre} className={`flex justify-between items-center ${esHoy ? 'font-medium ' : ''}${!activo && esHoy ? 'text-red-600' : esHoy ? 'text-black' : ''}`}>
                  <span className="flex items-center gap-2">
                    <span className={`w-2 h-2 rounded-full ${activo ? 'bg-green-500' : 'bg-red-500'}`} />
                    <span className={!activo ? 'text-red-600' : ''}>{nombre}</span>
                  </span>
                  <span className={!activo ? 'text-red-600' : ''}>{activo ? `${dia!.apertura} - ${dia!.cierre}` : 'Cerrado'}</span>
                </li>
              )
            })}
          </ul>
        </div>

        <div>
          <div className="flex items-start gap-2 mb-2">
            <MapPin className="w-5 h-5 text-gray-500 shrink-0 mt-0.5" />
            <div>
              <p className="text-sm font-medium text-gray-900">Av. 0 #17-21 Loc 103, Barrio Blanco</p>
              <p className="text-sm text-gray-600">Cúcuta, Norte de Santander</p>
              <a className="text-blue-600 text-sm hover:underline" href="https://maps.app.goo.gl/oia7ZQsMPJAMa6G8A" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
            </div>
          </div>
          <div className="h-32 rounded-xl mt-3 overflow-hidden border border-gray-100">
            <iframe
              title="PABON TATTOO"
              src="https://www.google.com/maps?q=7.8805802,-72.497222&z=17&output=embed"
              width="100%"
              height="100%"
              style={{ border: 0 }}
              allowFullScreen
              loading="lazy"
              referrerPolicy="no-referrer-when-downgrade"
            />
          </div>
        </div>
      </div>
    </div>
  )
}
