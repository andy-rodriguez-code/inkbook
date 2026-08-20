import { useNavigate, useSearch } from '@tanstack/react-router'
import { useBooking } from './BookingContext'
import { BookingStepper } from './BookingStepper'
import { BookingSidebar } from './BookingSidebar'
import { BookingBottomBar } from './BookingBottomBar'
import { ServiceSelection } from './ServiceSelection'
import { DateTimeSelection } from './DateTimeSelection'
import { BookingConfirmation } from './BookingConfirmation'
import { useServicios } from '@/features/hooks'
import { ArrowLeft, X } from 'lucide-react'
import { useEffect, useRef } from 'react'

const STEP_ROUTES: Record<number, string> = {
  1: '/reservar',
  2: '/reservar/fecha-y-hora',
  3: '/reservar/confirmar',
}

export function BookingFlow({ step }: { step: number }) {
  const { state, dispatch } = useBooking()
  const { data: servicios } = useServicios()
  const navigate = useNavigate()
  const search = useSearch({ strict: false }) as Record<string, string>
  const preloaded = useRef(false)

  useEffect(() => {
    if (preloaded.current || !servicios) return
    const servicioId = search.servicio ? parseInt(search.servicio, 10) : 0
    if (servicioId > 0) {
      const servicio = servicios.find((s) => s.id === servicioId)
      if (servicio) {
        preloaded.current = true
        dispatch({ type: 'TOGGLE_SERVICE', service: servicio })
      }
    }
  }, [servicios, search.servicio, dispatch])

  useEffect(() => {
    if (step > 1 && state.selectedServices.length === 0) {
      navigate({ to: '/reservar' })
    }
  }, [step, state.selectedServices.length, navigate])

  const handleContinue = () => {
    if (step < 3) {
      navigate({ to: STEP_ROUTES[step + 1] })
    }
  }

  return (
    <main className="min-h-screen bg-[#fdf8f8]">
      <div className="max-w-[1280px] mx-auto px-4 md:px-6 py-4 md:py-6">
        <div className="flex items-center justify-between mb-4 md:mb-0">
          <a
            href="/"
            className="w-10 h-10 rounded-full border border-gray-200 flex items-center justify-center bg-white hover:bg-gray-50 transition-colors"
          >
            <ArrowLeft className="w-5 h-5" />
          </a>
          <BookingStepper currentStep={step} />
          <a
            href="/"
            className="hidden md:flex w-10 h-10 rounded-full border border-gray-200 items-center justify-center bg-white hover:bg-gray-50 transition-colors"
          >
            <X className="w-5 h-5" />
          </a>
        </div>

        <div className="flex gap-8">
          <div className="flex-1 min-w-0 pb-24 md:pb-0">
            <div id="booking-services">
              {step === 1 && <ServiceSelection />}
              {step === 2 && <DateTimeSelection />}
              {step === 3 && <BookingConfirmation />}
            </div>
          </div>

          <BookingSidebar currentStep={step} onContinue={handleContinue} />
        </div>
      </div>

      <BookingBottomBar currentStep={step} onContinue={handleContinue} />
    </main>
  )
}
