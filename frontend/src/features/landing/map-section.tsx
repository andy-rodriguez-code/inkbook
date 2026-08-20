
export function MapSection() {
  return (
    <section className="mt-12 flex flex-col md:flex-row gap-8 items-center bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
      <div className="w-full md:w-1/3">
        <h2 className="text-2xl font-bold mb-2">Cómo llegar</h2>
        <p className="text-sm font-medium text-gray-900 mb-1">Av. 0 #17-21 Loc 103, Barrio Blanco</p>
        <p className="text-sm text-gray-500 mb-4">Cúcuta, Norte de Santander</p>
        <p className="text-gray-600 text-sm mb-6">
          Estamos ubicados en una zona céntrica y de fácil acceso. Contamos con parqueadero y acceso para personas con movilidad reducida.
        </p>
        <a
          href="https://maps.app.goo.gl/oia7ZQsMPJAMa6G8A"
          target="_blank"
          rel="noopener noreferrer"
          className="block w-full py-2.5 bg-primary text-white rounded-full font-medium hover:bg-gray-800 transition-colors text-center"
        >
          Cómo llegar
        </a>
      </div>
      <div className="w-full md:w-2/3 h-64 rounded-xl overflow-hidden">
        <iframe
          title="PABON TATTOO"
          src="https://www.google.com/maps?q=7.8805802,-72.497222&z=17&output=embed"
          width="100%"
          height="100%"
          style={{ border: 0 }}
          allowFullScreen
          loading="lazy"
          referrerPolicy="no-referrer-when-downgrade"
        />
      </div>
    </section>
  )
}
