import { useState } from 'react'
import { useBooking, getTotalPrice, getTotalDuration, formatDuration } from './BookingContext'
import { Button } from '@/components/ui/button'
import { ArrowRight, Clock, ShoppingCart, X, ChevronDown, ChevronUp } from 'lucide-react'

export function BookingBottomBar({ currentStep, onContinue }: { currentStep: number; onContinue: () => void }) {
  const { state } = useBooking()
  const { selectedServices } = state
  const total = getTotalPrice(selectedServices)
  const duration = getTotalDuration(selectedServices)
  const [drawerOpen, setDrawerOpen] = useState(false)

  const getCTALabel = () => {
    switch (currentStep) {
      case 1: return 'Continuar'
      case 2: return 'Continuar'
      case 3: return 'Confirmar'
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
    <>
      {drawerOpen && (
        <div className="fixed inset-0 bg-black/40 backdrop-blur-sm z-40 md:hidden" onClick={() => setDrawerOpen(false)} />
      )}

      <div className={`fixed bottom-0 left-0 right-0 z-50 md:hidden transition-transform duration-300 ${drawerOpen ? 'translate-y-0' : ''}`}>
        {drawerOpen && (
          <div className="bg-white rounded-t-3xl shadow-lg border-t border-gray-200 px-6 pt-5 pb-8">
            <div className="flex items-center justify-between mb-4">
              <h3 className="font-bold text-lg">Resumen</h3>
              <button onClick={() => setDrawerOpen(false)} className="p-1 rounded-full hover:bg-gray-100">
                <X className="w-5 h-5" />
              </button>
            </div>
            <div className="space-y-3 mb-4">
              {selectedServices.map((s) => (
                <div key={s.id} className="flex justify-between items-start">
                  <div className="flex-1 min-w-0">
                    <p className="font-semibold text-sm truncate">{s.nombre}</p>
                    <p className="text-xs text-gray-400">
                      <Clock className="w-3 h-3 inline mr-1" />{formatDuration(s.duracion_minutos)}
                    </p>
                  </div>
                  <span className="font-bold text-sm ml-4">${Number(s.precio).toLocaleString('es-CO')}</span>
                </div>
              ))}
            </div>
            <div className="border-t border-gray-200 pt-3">
              <div className="flex justify-between items-center mb-4">
                <span className="text-sm text-gray-500">Total</span>
                <span className="font-bold text-lg">${total.toLocaleString('es-CO')}</span>
              </div>
              <Button className="w-full bg-primary hover:bg-gray-800 text-white rounded-full h-auto py-3 font-medium" disabled={!isCTAEnabled()} onClick={onContinue}>
                {getCTALabel()}
                <ArrowRight className="w-4 h-4 ml-2" />
              </Button>
            </div>
          </div>
        )}

        <div className="bg-white border-t border-gray-200 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] px-6 py-4 flex items-center justify-between">
          <button onClick={() => selectedServices.length > 0 && setDrawerOpen(!drawerOpen)} className="flex flex-col items-start">
            <span className="font-bold text-lg">${total.toLocaleString('es-CO')}</span>
            <span className="text-xs text-gray-400 flex items-center gap-1">
              <ShoppingCart className="w-3 h-3" />
              {selectedServices.length} servicio{selectedServices.length !== 1 ? 's' : ''}
              {duration > 0 && <> · {formatDuration(duration)}</>}
              {selectedServices.length > 0 && (drawerOpen ? <ChevronDown className="w-3 h-3" /> : <ChevronUp className="w-3 h-3" />)}
            </span>
          </button>
          <Button className="bg-primary hover:bg-gray-800 text-white rounded-full h-auto py-3 px-6 font-bold" disabled={!isCTAEnabled()} onClick={onContinue}>
            {getCTALabel()}
            <ArrowRight className="w-4 h-4 ml-2" />
          </Button>
        </div>
      </div>
    </>
  )
}
