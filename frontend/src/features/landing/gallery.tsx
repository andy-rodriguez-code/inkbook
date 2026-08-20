export function ImageGallery() {
  return (
    <section className="grid grid-cols-1 md:grid-cols-3 gap-2 mb-8 rounded-2xl overflow-hidden relative" style={{ height: '400px' }}>
      <div className="md:col-span-2 h-full bg-gray-200 flex items-center justify-center">
        <span className="text-gray-400 text-lg">Galería del estudio</span>
      </div>
      <div className="hidden md:grid grid-rows-2 gap-2 h-full">
        <div className="w-full h-full bg-gray-300 flex items-center justify-center rounded-lg">
          <span className="text-gray-500 text-sm">Área de trabajo</span>
        </div>
        <div className="relative w-full h-full bg-gray-300 flex items-center justify-center rounded-lg">
          <span className="text-gray-500 text-sm">Detalle del estudio</span>
          <button className="absolute bottom-4 right-4 bg-white text-primary px-4 py-2 rounded-full font-medium shadow-md hover:bg-gray-50 transition-colors text-sm flex items-center gap-2">
            Ver todas las imágenes
          </button>
        </div>
      </div>
    </section>
  )
}
