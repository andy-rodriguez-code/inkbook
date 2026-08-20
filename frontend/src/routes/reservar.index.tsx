import { createRoute } from '@tanstack/react-router'
import { reservarLayoutRoute } from './reservar'
import { BookingFlow } from '@/features/booking/BookingFlow'

export const reservarIndexRoute = createRoute({
  getParentRoute: () => reservarLayoutRoute,
  path: '/',
  component: () => <BookingFlow step={1} />,
})
