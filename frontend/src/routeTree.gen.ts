import { rootRoute } from './routes/__root'
import { indexRoute } from './routes/index'
import { reservarLayoutRoute } from './routes/reservar'
import { reservarIndexRoute } from './routes/reservar.index'
import { reservarFechaRoute } from './routes/reservar.fecha-y-hora'
import { reservarConfirmarRoute } from './routes/reservar.confirmar'
import { confirmarRoute } from './routes/confirmar.$id'
import { adminLoginRoute } from './routes/admin/login'
import { adminRoute } from './routes/admin/__root'
import { adminDashboardRoute } from './routes/admin/dashboard'
import { adminReservasRoute } from './routes/admin/reservas'
import { adminServiciosRoute } from './routes/admin/servicios'
import { adminHorariosRoute } from './routes/admin/horarios'
import { adminCalendarioRoute } from './routes/admin/calendario'

export const routeTree = rootRoute.addChildren([
  indexRoute,
  reservarLayoutRoute.addChildren([
    reservarIndexRoute,
    reservarFechaRoute,
    reservarConfirmarRoute,
  ]),
  confirmarRoute,
  adminLoginRoute,
  adminRoute.addChildren([
    adminDashboardRoute,
    adminReservasRoute,
    adminServiciosRoute,
    adminHorariosRoute,
    adminCalendarioRoute,
  ]),
])
