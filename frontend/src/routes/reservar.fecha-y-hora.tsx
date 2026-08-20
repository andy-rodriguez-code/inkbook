import { createRoute } from '@tanstack/react-router'
import { reservarLayoutRoute } from './reservar'
import { BookingFlow } from '@/features/booking/BookingFlow'

export const reservarFechaRoute = createRoute({
  getParentRoute: () => reservarLayoutRoute,
  path: '/fecha-y-hora',
  component: () => <BookingFlow step={2} />,
})
