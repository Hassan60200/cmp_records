'use client';

const sections = [
  {
    title: 'Un son pro dans un vrai studio',
    text: 'Enregistre ta voix avec du matos de qualité : micro Neumann, cabine insonorisée, mixage pro. Que tu poses du boom bap, de la trap ou de l\'afro, on t\'accompagne pour sortir un vrai son.',
    image: '/studio_rap.jpg',
  },
  {
    title: 'Des beats exclusifs à ton image',
    text: 'Choisis parmi nos prods ou travaille avec nos beatmakers pour un son sur mesure. Trap, drill, afro ou old school — y’a ce qu’il te faut.',
    image: '/cmp-records.jpg',
  },
  {
    title: 'Réserve ta session en ligne',
    text: 'Check les dispos en ligne et réserve ta session en 2 minutes. Paiement en ligne ou sur place. Le studio est ouvert 7j/7, même tard le soir.',
    image: '/cmp-records_jolo.jpg',
  },
];
export default function Home() {
  return (
      <main className="bg-black text-white">
        {/* Hero Section */}
        <section className="h-screen flex flex-col justify-center items-center text-center px-4 bg-[url('/cmp-records.jpg')] bg-cover bg-center">
          <h1 className="text-5xl md:text-6xl font-extrabold backdrop-blur-sm">Pose ton son. On fait le reste.</h1>
          <p className="mt-4 text-lg text-gray-300">Studio rap haut de gamme — Enregistrement, beats & mix</p>
          <div className="mt-6 space-x-4">
            <a href="/booking" className="bg-green-600 hover:bg-green-700 px-6 py-3 rounded-lg">Réserver</a>
          </div>
        </section>

        {/* Sections avec alternance */}
        {sections.map((section, i) => (
            <AlternatingSection key={i} {...section} index={i} />
        ))}
      </main>
  );
}

function AlternatingSection({ title, text, image, index }) {
  const isEven = index % 2 === 0;

  return (
      <section className="py-12 px-6 md:px-16 bg-gray-100 dark:bg-gray-900">
        <div
            className={`grid md:grid-cols-2 gap-10 items-center ${
                isEven ? '' : 'md:flex-row-reverse'
            }`}
        >
          <div className={isEven ? '' : 'md:order-2'}>
            <h2 className="text-2xl font-bold text-gray-900 dark:text-white mb-4">{title}</h2>
            <p className="text-gray-700 dark:text-gray-300 leading-relaxed">{text}</p>
          </div>
          <div className={isEven ? '' : 'md:order-1'}>
            <img src={image} alt={title} className="rounded-xl shadow-lg w-full" />
          </div>
        </div>
      </section>
  );
}
