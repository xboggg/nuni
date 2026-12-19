import { useEffect, useState, memo } from "react";
import { motion } from "framer-motion";

interface Snowflake {
  id: number;
  x: number;
  delay: number;
  duration: number;
  size: number;
  opacity: number;
  drift: number;
}

const SnowflakeDot = memo(({ size, opacity }: { size: number; opacity: number }) => (
  <div
    style={{
      width: size,
      height: size,
      opacity,
      filter: "drop-shadow(0 0 3px rgba(255,255,255,0.6))",
    }}
    className="rounded-full bg-white"
  />
));

SnowflakeDot.displayName = "SnowflakeDot";

// Seasonal decorative accent for the Christmas period - same falling-particle
// technique as FallingLeaves, swapped for a calm snowfall look. Toggle off via
// XMAS_MODE in HeroCarousel once the season is over.
const FallingSnow = () => {
  const [flakes, setFlakes] = useState<Snowflake[]>([]);

  useEffect(() => {
    const initialFlakes: Snowflake[] = Array.from({ length: 22 }, (_, i) => ({
      id: i,
      x: Math.random() * 100,
      delay: Math.random() * 12,
      duration: 10 + Math.random() * 10,
      size: 3 + Math.random() * 5,
      opacity: 0.3 + Math.random() * 0.4,
      drift: (Math.random() - 0.5) * 60,
    }));
    setFlakes(initialFlakes);
  }, []);

  return (
    <div className="absolute inset-0 overflow-hidden pointer-events-none z-10">
      {flakes.map((flake) => (
        <motion.div
          key={flake.id}
          initial={{
            x: `${flake.x}vw`,
            y: "-5%",
            opacity: 0,
          }}
          animate={{
            x: [`${flake.x}vw`, `${flake.x + flake.drift / 10}vw`],
            y: "110vh",
            opacity: [0, flake.opacity, flake.opacity, 0],
          }}
          transition={{
            duration: flake.duration,
            delay: flake.delay,
            repeat: Infinity,
            ease: "linear",
          }}
          className="absolute"
          style={{ left: 0 }}
        >
          <SnowflakeDot size={flake.size} opacity={flake.opacity} />
        </motion.div>
      ))}
    </div>
  );
};

export default FallingSnow;
