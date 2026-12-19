import { useState, useRef, useEffect } from "react";
import { motion, AnimatePresence, useInView } from "framer-motion";
import { ChevronLeft, ChevronRight, Play, Pause, Volume2, VolumeX, X, Gift } from "lucide-react";
import { getWhatsAppLink } from "@/data/products";

import giftVideo01 from "@/assets/videos/christmas/xmas-gift-01.mp4";
import giftVideo02 from "@/assets/videos/christmas/xmas-gift-02.mp4";
import giftVideo03 from "@/assets/videos/christmas/xmas-gift-03.mp4";
import giftVideo04 from "@/assets/videos/christmas/xmas-gift-04.mp4";
import giftVideo05 from "@/assets/videos/christmas/xmas-gift-05.mp4";
import giftVideo06 from "@/assets/videos/christmas/xmas-gift-06.mp4";
import giftVideo07 from "@/assets/videos/christmas/xmas-gift-07.mp4";
import giftVideo08 from "@/assets/videos/christmas/xmas-gift-08.mp4";
import giftVideo09 from "@/assets/videos/christmas/xmas-gift-09.mp4";
import giftVideo10 from "@/assets/videos/christmas/xmas-gift-10.mp4";
import giftVideo11 from "@/assets/videos/christmas/xmas-gift-11.mp4";
import giftVideo12 from "@/assets/videos/christmas/xmas-gift-12.mp4";
import giftVideo13 from "@/assets/videos/christmas/xmas-gift-13.mp4";
import giftVideo14 from "@/assets/videos/christmas/xmas-gift-14.mp4";
import giftVideo15 from "@/assets/videos/christmas/xmas-gift-15.mp4";
import giftVideo16 from "@/assets/videos/christmas/xmas-gift-16.mp4";
import giftVideo17 from "@/assets/videos/christmas/xmas-gift-17.mp4";

const videos = [
  giftVideo01, giftVideo02, giftVideo03, giftVideo04, giftVideo05,
  giftVideo06, giftVideo07, giftVideo08, giftVideo09, giftVideo10,
  giftVideo11, giftVideo12, giftVideo13, giftVideo14, giftVideo15,
  giftVideo16, giftVideo17,
].map((src, i) => ({ id: i + 1, src }));

const ORDER_MESSAGE = "Hi! I'd like to order a Christmas Gift Set.";

// Many mobile browsers never paint a frame for a muted <video> with
// preload="metadata" until it's told to seek - without this it just
// renders black. Seeking slightly into the clip forces a real frame
// to decode and show as the thumbnail. (Same fix as VideoCarousel.)
const ThumbnailVideo = ({ src, className }: { src: string; className?: string }) => {
  const ref = useRef<HTMLVideoElement>(null);

  return (
    <video
      ref={ref}
      src={src}
      muted
      playsInline
      preload="metadata"
      onLoadedMetadata={(e) => {
        const video = e.currentTarget;
        try {
          video.currentTime = Math.min(1, video.duration / 4 || 1);
        } catch {
          /* ignore */
        }
      }}
      className={className}
    />
  );
};

const ChristmasGiftSection = () => {
  const [isOpen, setIsOpen] = useState(false);
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isPlaying, setIsPlaying] = useState(true);
  const [isMuted, setIsMuted] = useState(true);
  const videoRefs = useRef<(HTMLVideoElement | null)[]>([]);
  const sectionRef = useRef(null);
  const isInView = useInView(sectionRef, { once: true, margin: "-100px" });

  const openModal = (index: number) => {
    setCurrentIndex(index);
    setIsPlaying(true);
    setIsOpen(true);
  };

  const closeModal = () => {
    videoRefs.current.forEach((video) => video?.pause());
    setIsOpen(false);
  };

  const nextSlide = () => {
    setCurrentIndex((prev) => (prev + 1) % videos.length);
  };

  const prevSlide = () => {
    setCurrentIndex((prev) => (prev - 1 + videos.length) % videos.length);
  };

  const togglePlay = () => {
    const video = videoRefs.current[currentIndex];
    if (video) {
      if (isPlaying) {
        video.pause();
      } else {
        video.play();
      }
      setIsPlaying(!isPlaying);
    }
  };

  const toggleMute = () => {
    videoRefs.current.forEach((video) => {
      if (video) {
        video.muted = !isMuted;
      }
    });
    setIsMuted(!isMuted);
  };

  useEffect(() => {
    if (!isOpen) return;
    videoRefs.current.forEach((video, index) => {
      if (video) {
        if (index === currentIndex) {
          video.currentTime = 0;
          if (isPlaying) {
            video.play().catch(() => {});
          }
        } else {
          video.pause();
        }
      }
    });
  }, [currentIndex, isPlaying, isOpen]);

  const handleVideoEnd = () => {
    nextSlide();
  };

  useEffect(() => {
    document.body.style.overflow = isOpen ? "hidden" : "";
    return () => {
      document.body.style.overflow = "";
    };
  }, [isOpen]);

  return (
    <section ref={sectionRef} className="py-16 lg:py-20 bg-gradient-to-b from-red-900 via-[#1a3a2a] to-charcoal overflow-hidden">
      <div className="container-custom">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={isInView ? { opacity: 1, y: 0 } : {}}
          transition={{ duration: 0.5 }}
          className="text-center mb-8"
        >
          <span className="inline-flex items-center gap-2 text-xs font-medium tracking-widest text-amber-300 uppercase mb-3">
            <Gift size={14} /> Christmas Gift Sets
          </span>
          <h2 className="font-serif font-bold text-2xl sm:text-3xl lg:text-4xl text-cream leading-tight mb-3">
            Give the Gift of <span className="text-gradient-gold">Beautiful Skin</span>
          </h2>
          <p className="text-cream/70 text-sm sm:text-base max-w-xl mx-auto">
            Our products, beautifully boxed and ribboned for the season. Watch the unboxing below.
          </p>
        </motion.div>

        {/* Film-strip of all clips - works the same on mobile and desktop since
            there are too many (17) for a single "edge to edge" teaser band */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={isInView ? { opacity: 1, y: 0 } : {}}
          transition={{ duration: 0.5, delay: 0.1 }}
          className="flex gap-2.5 sm:gap-3 overflow-x-auto snap-x snap-mandatory scroll-px-0 -mx-4 px-4 pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        >
          {videos.map((video, index) => (
            <button
              key={video.id}
              onClick={() => openModal(index)}
              className="relative flex-shrink-0 w-[32%] sm:w-[20%] lg:w-[14%] aspect-[9/16] rounded-xl overflow-hidden bg-black/40 snap-start"
            >
              <ThumbnailVideo src={video.src} className="absolute inset-0 w-full h-full object-cover" />
              <div className="absolute inset-0 bg-black/20" />
              <div className="absolute inset-0 flex items-center justify-center">
                <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center">
                  <Play size={14} className="text-white ml-0.5" fill="white" />
                </div>
              </div>
            </button>
          ))}
        </motion.div>

        {/* CTA */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          animate={isInView ? { opacity: 1, y: 0 } : {}}
          transition={{ duration: 0.5, delay: 0.2 }}
          className="text-center mt-8"
        >
          <a
            href={getWhatsAppLink(ORDER_MESSAGE)}
            target="_blank"
            rel="noopener noreferrer"
            className="inline-flex items-center gap-2 px-8 py-4 bg-red-600 text-white rounded-full font-semibold transition-all duration-200 hover:bg-red-700 hover:scale-105 shadow-lg"
          >
            Order a Gift Set on WhatsApp
            <ChevronRight size={20} />
          </a>
        </motion.div>
      </div>

      {/* Lightbox Modal - same pattern as VideoCarousel's */}
      <AnimatePresence>
        {isOpen && (
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            className="fixed inset-0 z-[100] bg-black/90 backdrop-blur-sm flex items-center justify-center p-4"
            onClick={(e) => {
              if (e.target === e.currentTarget) closeModal();
            }}
          >
            <motion.div
              initial={{ opacity: 0, scale: 0.95 }}
              animate={{ opacity: 1, scale: 1 }}
              exit={{ opacity: 0, scale: 0.95 }}
              transition={{ duration: 0.25 }}
              className="relative w-full max-w-sm"
            >
              <button
                onClick={closeModal}
                className="absolute -top-12 right-0 sm:-right-2 w-10 h-10 rounded-full bg-white/10 backdrop-blur-sm flex items-center justify-center text-white hover:bg-white/20 transition-colors z-10"
                aria-label="Close"
              >
                <X size={20} />
              </button>

              <div className="relative aspect-[9/16] max-h-[80vh] rounded-2xl overflow-hidden bg-black shadow-2xl">
                {videos.map((video, index) => (
                  <video
                    key={video.id}
                    ref={(el) => (videoRefs.current[index] = el)}
                    src={video.src}
                    muted={isMuted}
                    playsInline
                    loop={false}
                    onEnded={handleVideoEnd}
                    className={`absolute inset-0 w-full h-full object-contain transition-opacity duration-500 ${
                      index === currentIndex ? "opacity-100" : "opacity-0"
                    }`}
                  />
                ))}

                <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/30 pointer-events-none" />

                <div className="absolute inset-0 flex items-center justify-between p-3 sm:p-4">
                  <button
                    onClick={prevSlide}
                    className="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center text-white hover:bg-white/30 transition-colors"
                  >
                    <ChevronLeft size={22} />
                  </button>

                  <button
                    onClick={togglePlay}
                    className="w-14 h-14 sm:w-16 sm:h-16 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center text-white hover:bg-white/30 transition-colors"
                  >
                    {isPlaying ? <Pause size={28} /> : <Play size={28} className="ml-1" />}
                  </button>

                  <button
                    onClick={nextSlide}
                    className="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center text-white hover:bg-white/30 transition-colors"
                  >
                    <ChevronRight size={22} />
                  </button>
                </div>

                <div className="absolute bottom-4 left-4 right-4 flex items-center justify-between">
                  <button
                    onClick={toggleMute}
                    className="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/20 backdrop-blur-sm flex items-center justify-center text-white hover:bg-white/30 transition-colors"
                  >
                    {isMuted ? <VolumeX size={16} /> : <Volume2 size={16} />}
                  </button>

                  <span className="text-white/70 text-xs font-medium">
                    {currentIndex + 1} / {videos.length}
                  </span>
                </div>
              </div>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </section>
  );
};

export default ChristmasGiftSection;
