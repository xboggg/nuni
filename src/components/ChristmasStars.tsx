import { useState } from "react";
import * as Dialog from "@radix-ui/react-dialog";
import { Play, X } from "lucide-react";

import mercyVideo from "@/assets/videos/christmas/star-mercy-asiedu.mp4";
import mercyPoster from "@/assets/bundles/star-mercy-asiedu.jpg";
import michaelVideo from "@/assets/videos/christmas/star-michael-afranie.mp4";
import michaelPoster from "@/assets/bundles/star-michael-afranie.jpg";

const stars = [
  { name: "Mercy Asiedu", role: "Kumawood actress", video: mercyVideo, poster: mercyPoster },
  { name: "Michael Afranie", role: "Kumawood actor", video: michaelVideo, poster: michaelPoster },
];

type Star = (typeof stars)[number];

// Sits directly above ChristmasGiftSection, whose gradient starts at red-900.
const ChristmasStars = () => {
  const [playing, setPlaying] = useState<Star | null>(null);

  return (
    <section className="pt-12 lg:pt-16 pb-2 bg-red-900 text-cream">
      <div className="container-custom">
        <h2 className="font-serif font-bold text-2xl sm:text-3xl lg:text-4xl text-center leading-tight mb-2">
          Kumawood stars get their gifts
        </h2>
        <p className="text-cream/80 text-sm sm:text-base text-center mb-6 lg:mb-8">
          Watch them receive their NG Cosmetics Christmas packages.
        </p>
        <div className="grid sm:grid-cols-2 gap-4 lg:gap-6 max-w-5xl mx-auto">
          {stars.map((star) => (
            <button
              key={star.name}
              type="button"
              onClick={() => setPlaying(star)}
              className="group text-left"
              aria-label={`Play video: ${star.name} receives a Christmas package`}
            >
              <span className="relative block aspect-video rounded-2xl overflow-hidden bg-black/40">
                <img src={star.poster} alt="" loading="lazy" className="w-full h-full object-cover" />
                <span className="absolute inset-0 flex items-center justify-center bg-black/15 group-hover:bg-black/5 transition-colors">
                  <span className="w-14 h-14 rounded-full bg-red-700 flex items-center justify-center shadow-lg">
                    <Play size={22} className="text-white ml-1" fill="white" />
                  </span>
                </span>
              </span>
              <span className="block mt-3 font-semibold text-lg leading-tight">{star.name}</span>
              <span className="block text-sm text-cream/75">{star.role}</span>
            </button>
          ))}
        </div>
      </div>

      <Dialog.Root open={!!playing} onOpenChange={(open) => !open && setPlaying(null)}>
        <Dialog.Portal>
          <Dialog.Overlay className="fixed inset-0 z-[100] bg-black/95" />
          <Dialog.Content
            aria-describedby={undefined}
            className="fixed inset-0 z-[101] flex flex-col items-center justify-center p-4 outline-none"
            onClick={(e) => e.target === e.currentTarget && setPlaying(null)}
          >
            <Dialog.Close
              className="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 text-white flex items-center justify-center hover:bg-white/25"
              aria-label="Close"
            >
              <X size={22} />
            </Dialog.Close>
            {playing && (
              <>
                <video
                  src={playing.video}
                  poster={playing.poster}
                  controls
                  autoPlay
                  playsInline
                  className="w-full max-w-3xl max-h-[75vh] aspect-video rounded-2xl bg-black"
                />
                <Dialog.Title className="mt-4 font-semibold text-white text-center">
                  {playing.name}, {playing.role}
                </Dialog.Title>
              </>
            )}
          </Dialog.Content>
        </Dialog.Portal>
      </Dialog.Root>
    </section>
  );
};

export default ChristmasStars;
