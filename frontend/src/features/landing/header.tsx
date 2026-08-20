import { useQuery } from '@tanstack/react-query'
import { getHorarios } from '@/services/api'
import { Star, Share2, Heart } from 'lucide-react'

export function Header() {
  const { data: horarios } = useQuery({ queryKey: ['horarios'], queryFn: getHorarios })

  const now = new Date()
  const diaSemana = now.getDay()
  const horaActual = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`

  let abierto = false
  let proximaApertura = ''
  if (horarios) {
    const hoy = horarios[diaSemana]
    if (hoy && hoy.activo) {
      abierto = horaActual >= hoy.apertura && horaActual < hoy.cierre
      if (!abierto && horaActual < hoy.apertura) {
        proximaApertura = `a las ${hoy.apertura}`
      }
    }
  }

  const diaNombres = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado']

  return (
    <header className="mb-6 flex justify-between items-start">
      <div>
        <div className="flex items-center gap-3 mb-2">
          <img src="/img/Favicon-Page.png" alt="Pabón Tattoo" className="w-10 h-10 rounded-lg object-cover" />
          <h1 className="text-xl md:text-4xl font-bold tracking-tight uppercase">Pabón Tattoo Studio</h1>
        </div>
        <div className="flex flex-wrap items-center text-sm gap-2">
          <div className="flex items-center">
            <span className="font-medium mr-1">4.8</span>
            <div className="flex text-accent">
              {[1, 2, 3, 4, 5].map((i) => <Star key={i} className="w-4 h-4 fill-current" />)}
            </div>
            <span className="text-gray-500 ml-1">(66)</span>
          </div>
          <span className="text-gray-300 hidden sm:inline">•</span>
          {abierto
            ? <span className="text-green-600 font-medium">Abierto</span>
            : <span className="text-red-600 font-medium">Cerrado</span>
          }
          {!abierto && proximaApertura && (
            <span className="text-gray-600">- abre el {diaNombres[diaSemana]} {proximaApertura}</span>
          )}
          {abierto && horarios?.[diaSemana] && (
            <span className="text-gray-600">- cierra a las {horarios[diaSemana]!.cierre}</span>
          )}
          <span className="text-gray-300 hidden sm:inline">•</span>
          <span className="text-gray-600">Cúcuta, Colombia</span>
          <a className="text-blue-600 hover:underline ml-1" href="https://maps.app.goo.gl/oia7ZQsMPJAMa6G8A" target="_blank" rel="noopener noreferrer">Cómo llegar</a>
        </div>
      </div>
      <div className="flex gap-2">
        <button aria-label="Compartir" className="p-2 rounded-full border border-gray-200 hover:bg-gray-50 transition-colors">
          <Share2 className="w-5 h-5" />
        </button>
        <button aria-label="Guardar favorito" className="p-2 rounded-full border border-gray-200 hover:bg-gray-50 transition-colors">
          <Heart className="w-5 h-5" />
        </button>
      </div>
    </header>
  )
}
