import { useBooking, getTotalPrice, getTotalDuration, formatDuration } from './BookingContext'
import { Button } from '@/components/ui/button'
import { ArrowRight, Clock, X } from 'lucide-react'

export function BookingSidebar({ currentStep, onContinue }: { currentStep: number; onContinue: () => void }) {
  const { state, dispatch } = useBooking()
  const { selectedServices } = state
  const total = getTotalPrice(selectedServices)
  const duration = getTotalDuration(selectedServices)

  const getCTALabel = () => {
    switch (currentStep) {
      case 1: return 'Continuar'
      case 2: return 'Continuar'
      case 3: return 'Confirmar reserva'
      default: return 'Continuar'
    }
  }

  const isCTAEnabled = () => {
    switch (currentStep) {
      case 1: return selectedServices.length > 0
      case 2: return !!state.date && !!state.time
      case 3: return !!state.nombre && !!state.email && !!state.telefono
      default: return false
    }
  }

  return (
    <aside className="hidden md:flex md:w-[380px] lg:w-[420px] flex-shrink-0 flex-col">
      <div className="sticky top-8 bg-white rounded-2xl p-6 shadow-sm border border-gray-200/50 flex flex-col" style={{ maxHeight: 'calc(100vh - 64px)' }}>
        <div className="flex items-center gap-4 mb-4">
          <img src="/img/Favicon-Page.png" alt="Logo" className="w-[60px] h-[60px] rounded-lg object-cover" />
          <div>
            <h3 className="font-bold text-base">Pabón Company</h3>
            <div className="flex items-center gap-1 text-sm text-yellow-500">
              {'★'.repeat(5)}
              <span className="text-gray-400 text-xs ml-1">4.8</span>
            </div>
            <p className="text-xs text-gray-400">Tattoo & Piercing Studio</p>
          </div>
        </div>

        <div className="border-t border-gray-200/40 my-3" />

        <div className="flex-1 overflow-y-auto space-y-3 pr-1">
          {selectedServices.length === 0 ? (
            <p className="text-sm text-gray-400 text-center py-8">Selecciona al menos un servicio</p>
          ) : (
            selectedServices.map((s) => (
              <div key={s.id} className="flex justify-between items-start">
                <div className="flex-1 min-w-0">
                  <p className="font-semibold text-sm text-gray-800 truncate">{s.nombre}</p>
                  <p className="text-xs text-gray-400">
                    <Clock className="w-3 h-3 inline mr-1" />
                    {formatDuration(s.duracion_minutos)}
                  </p>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                  <span className="font-bold text-sm">${Number(s.precio).toLocaleString('es-CO')}</span>
                  <button
                    onClick={() => dispatch({ type: 'TOGGLE_SERVICE', service: s })}
                    className="text-gray-300 hover:text-red-500 transition-colors"
                  >
                    <X className="w-4 h-4" />
                  </button>
                </div>
              </div>
            ))
          )}
        </div>

        <div className="border-t border-gray-200/40 my-3" />

        <div className="space-y-3">
          <div className="flex justify-between items-center">
            <span className="text-sm text-gray-500">Total</span>
            <span className="font-bold text-lg">${total.toLocaleString('es-CO')}</span>
          </div>
          {duration > 0 && (
            <p className="text-xs text-gray-400">
              <Clock className="w-3 h-3 inline mr-1" />
              {selectedServices.length} servicio{selectedServices.length !== 1 ? 's' : ''} · {formatDuration(duration)}
            </p>
          )}
          <Button
            className="w-full bg-primary hover:bg-gray-800 text-white rounded-full h-auto py-3 font-medium"
            disabled={!isCTAEnabled()}
            onClick={onContinue}
          >
            {getCTALabel()}
            <ArrowRight className="w-4 h-4 ml-2" />
          </Button>
        </div>
      </div>
    </aside>
  )
}
