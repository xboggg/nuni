import { useState, useEffect, useCallback, useRef } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { ChevronLeft, ChevronRight, Leaf, Sparkles } from "lucide-react";
import { Link } from "react-router-dom";
import FallingLeaves from "./FallingLeaves";
import FallingSnow from "./FallingSnow";
import { useLanguage } from "@/lib/i18n";
import { apiGet } from "@/lib/adminApi";
import { useHomepageContent } from "@/hooks/useHomepageContent";
import { getWhatsAppLink } from "@/data/products";

// Seasonal toggle - set to false after the holidays to remove the snow
// overlay and gift-set banner without touching the rest of the hero.
const XMAS_MODE = true;
const XMAS_BANNER_MESSAGE = "Hi! I'd like to order a Christmas Gift Set.";

// Fallback images shown only if the live API is unreachable, so the hero
// section is never blank for a real visitor.
import cocoaButterHero from "@/assets/cocoa-butter-hero.jpg";
import acneSoapHero from "@/assets/acne-soap-hero.jpg";
import heroLuxFar from "@/assets/hero-lux-far.jpg";
import doveLeft from "@/assets/doves/dove-left.png";
import doveRight from "@/assets/doves/dove-right.png";

const fallbackHeroImages = [heroLuxFar, acneSoapHero, cocoaButterHero].map((src) => ({
  src,
  focalX: 50,
  focalY: 50,
}));

interface HeroImage {
  src: string;
  focalX: number;
  focalY: number;
}

const HeroCarousel = () => {
  const [heroImages, setHeroImages] = useState<HeroImage[]>(fallbackHeroImages);
  const [currentIndex, setCurrentIndex] = useState(0);
  const [isAutoPlaying, setIsAutoPlaying] = useState(true);
  const { t } = useLanguage();
  const heroContent = useHomepageContent("hero");
  const badge = heroContent?.badge ?? t.hero.badge;
  const headline = heroContent?.headline ?? t.hero.headline;
  const headlineHighlight = heroContent?.headlineHighlight ?? t.hero.headlineHighlight;
  const subheadline = heroContent?.subheadline ?? t.hero.subheadline;

  useEffect(() => {
    apiGet("hero")
      .then((slides: { src: string; focalX?: number; focalY?: number }[]) => {
        if (slides.length > 0) {
          setHeroImages(
            slides.map((s) => ({
              src: s.src,
              focalX: s.focalX ?? 50,
              focalY: s.focalY ?? 50,
            }))
          );
        }
      })
      .catch(() => {
        // Keep showing the bundled fallback images.
      });
  }, []);

  const nextSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev + 1) % heroImages.length);
  }, [heroImages.length]);

  const prevSlide = useCallback(() => {
    setCurrentIndex((prev) => (prev - 1 + heroImages.length) % heroImages.length);
  }, [heroImages.length]);

  const goToSlide = (index: number) => {
    setCurrentIndex(index);
    setIsAutoPlaying(false);
    setTimeout(() => setIsAutoPlaying(true), 10000);
  };

  // Touch swipe support
  const touchStartX = useRef<number | null>(null);
  const touchEndX = useRef<number | null>(null);
  const SWIPE_THRESHOLD = 50;

  const handleTouchStart = (e: React.TouchEvent) => {
    touchStartX.current = e.touches[0].clientX;
    touchEndX.current = null;
  };

  const handleTouchMove = (e: React.TouchEvent) => {
    touchEndX.current = e.touches[0].clientX;
  };

  const handleTouchEnd = () => {
    if (touchStartX.current === null || touchEndX.current === null) return;
    const distance = touchStartX.current - touchEndX.current;
    if (Math.abs(distance) > SWIPE_THRESHOLD) {
      setIsAutoPlaying(false);
      if (distance > 0) {
        nextSlide();
      } else {
        prevSlide();
      }
      setTimeout(() => setIsAutoPlaying(true), 10000);
    }
    touchStartX.current = null;
    touchEndX.current = null;
  };

  // Auto-play functionality
  useEffect(() => {
    if (!isAutoPlaying) return;
    const timer = setInterval(nextSlide, 5000);
    return () => clearInterval(timer);
  }, [isAutoPlaying, nextSlide]);

  // Keyboard navigation
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === "ArrowLeft") prevSlide();
      if (e.key === "ArrowRight") nextSlide();
    };
    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [nextSlide, prevSlide]);

  return (
    <section
      id="hero"
      className="relative min-h-screen overflow-hidden bg-neutral-900"
      onTouchStart={handleTouchStart}
      onTouchMove={handleTouchMove}
      onTouchEnd={handleTouchEnd}
    >
      {/* Static background to prevent white flash */}
      <div
        className="absolute inset-0 bg-cover transition-none"
        style={{
          backgroundImage: `url(${heroImages[currentIndex].src})`,
          backgroundPosition: `${heroImages[currentIndex].focalX}% ${heroImages[currentIndex].focalY}%`,
        }}
      />

      {/* Falling Leaves / Snow Overlay - desktop only, kept off mobile to reduce clutter */}
      <div className="hidden md:block">
        {XMAS_MODE ? <FallingSnow /> : <FallingLeaves />}
      </div>

      {/* Seasonal Gift Set banner */}
      {XMAS_MODE && (
        <div className="absolute top-16 md:top-20 left-0 right-0 z-20 bg-gradient-to-r from-red-700 via-rose-600 to-red-700 text-white text-center py-2 px-4 text-xs sm:text-sm font-medium shadow-md">
          🎄 Christmas Gift Sets are here — beautifully wrapped, ready to order.{" "}
          <a
            href={getWhatsAppLink(XMAS_BANNER_MESSAGE)}
            target="_blank"
            rel="noopener noreferrer"
            className="underline font-semibold whitespace-nowrap"
          >
            Order on WhatsApp
          </a>
        </div>
      )}

      {/* Background Images with Breathing Effect */}
      <AnimatePresence mode="sync">
        <motion.div
          key={currentIndex}
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          transition={{ duration: 0.8, ease: "easeInOut" }}
          className="absolute inset-0"
        >
          <motion.div
            animate={{
              scale: [1, 1.02, 1],
            }}
            transition={{
              duration: 8,
              repeat: Infinity,
              ease: "easeInOut",
            }}
            className="absolute inset-0"
          >
            <div
              className="absolute inset-0 bg-cover"
              style={{
                backgroundImage: `url(${heroImages[currentIndex].src})`,
                backgroundPosition: `${heroImages[currentIndex].focalX}% ${heroImages[currentIndex].focalY}%`,
              }}
            />
            {/* Gradient overlay for text readability - stronger on left side, extended on mobile since the text column spans full width there */}
            <div className="absolute inset-0 bg-gradient-to-r from-black/80 via-black/55 to-black/15 md:from-black/70 md:via-black/40 md:to-black/10" />
            <div className="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-black/25 md:from-black/40 md:via-transparent md:to-black/20" />
          </motion.div>
        </motion.div>
      </AnimatePresence>

      {/* Content - positioned to the left on desktop */}
      <div className="relative z-10 min-h-screen flex items-center">
        <div className="w-full px-4 sm:px-6 lg:px-8 pt-20">
          <div className="max-w-2xl lg:max-w-xl xl:max-w-2xl text-left ml-0 mr-auto lg:ml-8 xl:ml-16">
            {/* Badge, flanked by doves */}
            <div className="relative flex items-center gap-3 mb-6">
              <motion.img
                src={doveLeft}
                alt=""
                aria-hidden="true"
                initial={{ opacity: 0, x: -20 }}
                animate={{ opacity: 1, x: 0, y: [0, -8, 0] }}
                transition={{
                  opacity: { delay: 0.1, duration: 0.6 },
                  x: { delay: 0.1, duration: 0.6 },
                  y: { delay: 0.8, duration: 4, repeat: Infinity, ease: "easeInOut" },
                }}
                className="w-8 h-8 sm:w-12 sm:h-12 lg:w-14 lg:h-14 object-contain drop-shadow-lg flex-shrink-0"
              />

              <motion.div
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ delay: 0.2 }}
                className="inline-flex items-center gap-2 px-3 sm:px-4 py-2 bg-white/90 backdrop-blur-sm rounded-full border border-white/20 shadow-lg"
              >
                <Sparkles size={16} className="text-primary" />
                <span className="text-sm font-medium text-neutral-800">
                  {badge}
                </span>
              </motion.div>

              <motion.img
                src={doveRight}
                alt=""
                aria-hidden="true"
                initial={{ opacity: 0, x: 20 }}
                animate={{ opacity: 1, x: 0, y: [0, -8, 0] }}
                transition={{
                  opacity: { delay: 0.1, duration: 0.6 },
                  x: { delay: 0.1, duration: 0.6 },
                  y: { delay: 1.2, duration: 4, repeat: Infinity, ease: "easeInOut" },
                }}
                className="w-8 h-8 sm:w-12 sm:h-12 lg:w-14 lg:h-14 object-contain drop-shadow-lg flex-shrink-0"
              />
            </div>

            {/* Headline - with text shadow for better contrast */}
            <motion.h1
              initial={{ opacity: 0, y: 30 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.3 }}
              className="text-4xl md:text-5xl lg:text-6xl xl:text-7xl font-serif font-bold text-white leading-tight mb-6"
              style={{ textShadow: '2px 2px 8px rgba(0,0,0,0.5), 0 0 40px rgba(0,0,0,0.3)' }}
            >
              {headline}{" "}
              <span
                className="text-transparent bg-clip-text"
                style={{
                  backgroundImage: 'linear-gradient(135deg, #a3e635 0%, #65c97f 50%, #a3e635 100%)',
                  WebkitBackgroundClip: 'text',
                  WebkitTextFillColor: 'transparent',
                  filter: 'drop-shadow(1px 2px 3px rgba(0,0,0,0.9))'
                }}
              >
                {headlineHighlight}
              </span>
            </motion.h1>

            {/* Subheadline - improved contrast */}
            <motion.p
              initial={{ opacity: 0, y: 30 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.4 }}
              className="text-lg md:text-xl text-white/90 leading-relaxed mb-8 max-w-xl"
              style={{ textShadow: '1px 1px 4px rgba(0,0,0,0.5)' }}
            >
              {subheadline}
            </motion.p>

            {/* CTA Buttons */}
            <motion.div
              initial={{ opacity: 0, y: 30 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: 0.5 }}
              className="flex flex-wrap gap-4 mb-12"
            >
              <Link
                to="/products"
                className="inline-flex items-center gap-2 px-8 py-4 bg-primary text-primary-foreground rounded-full font-semibold text-lg transition-all duration-300 hover:shadow-green hover:scale-105 shadow-lg"
              >
                {t.hero.exploreProducts}
              </Link>
              <Link
                to="/contact"
                className="inline-flex items-center gap-2 px-8 py-4 border-2 border-white bg-white/10 backdrop-blur-sm text-white rounded-full font-semibold text-lg transition-all duration-300 hover:bg-white hover:text-primary shadow-lg"
              >
                {t.hero.contactUs}
              </Link>
            </motion.div>

            {/* Natural Badge */}
            <motion.div
              initial={{ opacity: 0, scale: 0.8 }}
              animate={{ opacity: 1, scale: 1 }}
              transition={{ delay: 0.6 }}
              className="inline-flex items-center gap-3 px-5 py-3 bg-white/90 backdrop-blur-sm rounded-2xl border border-white/20 shadow-lg"
            >
              <div className="w-10 h-10 bg-primary rounded-full flex items-center justify-center">
                <Leaf size={20} className="text-primary-foreground" />
              </div>
              <span className="text-sm font-medium text-neutral-800">
                {t.hero.naturalBadge}
              </span>
            </motion.div>
          </div>
        </div>
      </div>

      {/* Navigation Arrows - desktop only; mobile relies on swipe + dots, arrows there clipped the subtext */}
      <button
        onClick={prevSlide}
        className="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 bg-white/20 backdrop-blur-sm rounded-full items-center justify-center text-white hover:bg-white/40 transition-all duration-200"
        aria-label="Previous slide"
      >
        <ChevronLeft size={20} />
      </button>
      <button
        onClick={nextSlide}
        className="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 z-20 w-10 h-10 bg-white/20 backdrop-blur-sm rounded-full items-center justify-center text-white hover:bg-white/40 transition-all duration-200"
        aria-label="Next slide"
      >
        <ChevronRight size={20} />
      </button>

      {/* Dots Navigation */}
      <div className="absolute bottom-8 left-1/2 -translate-x-1/2 z-20 flex gap-3">
        {heroImages.map((_, index) => (
          <button
            key={index}
            onClick={() => goToSlide(index)}
            className={`w-3 h-3 rounded-full transition-all duration-300 ${
              index === currentIndex
                ? "bg-primary w-8"
                : "bg-card/60 hover:bg-card"
            }`}
            aria-label={`Go to slide ${index + 1}`}
          />
        ))}
      </div>

      {/* Scroll Indicator */}
      <motion.div
        animate={{ y: [0, 10, 0] }}
        transition={{ duration: 2, repeat: Infinity }}
        className="absolute bottom-8 right-8 z-20 hidden md:flex flex-col items-center gap-2"
      >
        <span className="text-xs text-muted-foreground tracking-widest uppercase rotate-90 origin-center">
          Scroll
        </span>
        <div className="w-px h-12 bg-border" />
      </motion.div>
    </section>
  );
};

export default HeroCarousel;
