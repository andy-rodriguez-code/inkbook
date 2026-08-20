import { ChevronRight } from 'lucide-react'

const STEPS = ['Servicios', 'Fecha y hora', 'Confirmar']

export function BookingStepper({ currentStep }: { currentStep: number }) {
  return (
    <div className="hidden md:flex items-center gap-2 text-sm mb-8">
      {STEPS.map((label, i) => {
        const stepNum = i + 1
        const isActive = currentStep === stepNum
        const isPast = currentStep > stepNum

        return (
          <div key={label} className="flex items-center gap-2">
            <span
              className={
                isActive
                  ? 'font-bold text-primary border-b border-primary pb-0.5'
                  : isPast
                    ? 'text-gray-400'
                    : 'text-gray-400'
              }
            >
              {label}
            </span>
            {i < STEPS.length - 1 && (
              <ChevronRight className="w-4 h-4 text-gray-300" />
            )}
          </div>
        )
      })}
    </div>
  )
}
