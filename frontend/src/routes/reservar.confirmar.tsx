import { createRoute } from '@tanstack/react-router'
import { reservarLayoutRoute } from './reservar'
import { BookingFlow } from '@/features/booking/BookingFlow'

export const reservarConfirmarRoute = createRoute({
  getParentRoute: () => reservarLayoutRoute,
  path: '/confirmar',
  component: () => <BookingFlow step={3} />,
})
