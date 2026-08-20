import { createRoute } from '@tanstack/react-router'
import { rootRoute } from './__root'
import { Header } from '@/features/landing/header'
import { ImageGallery } from '@/features/landing/gallery'
import { ServiceList } from '@/features/landing/service-list'
import { BookingSidebar } from '@/features/landing/booking-sidebar'
import { ReviewCarousel } from '@/features/landing/review-carousel'
import { MapSection } from '@/features/landing/map-section'
import { Footer } from '@/features/landing/footer'

export const indexRoute = createRoute({
  getParentRoute: () => rootRoute,
  path: '/',
  component: HomePage,
})

function HomePage() {
  return (
    <>
      <main className="max-w-7xl mx-auto px-4 py-8">
        <Header />
        <ImageGallery />
        <div className="flex flex-col lg:flex-row gap-6 mt-8">
          <div className="w-full lg:w-[65%]">
            <ServiceList />
          </div>
          <div className="w-full lg:w-[35%] relative">
            <BookingSidebar />
          </div>
        </div>
        <ReviewCarousel />
        <MapSection />
      </main>
      <Footer />
    </>
  )
}
