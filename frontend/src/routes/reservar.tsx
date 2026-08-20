import { createRoute, Outlet } from '@tanstack/react-router'
import { rootRoute } from './__root'
import { BookingProvider } from '@/features/booking/BookingContext'

export const reservarLayoutRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/reservar',
  component: () => (
    <BookingProvider>
      <Outlet />
    </BookingProvider>
  ),
})
