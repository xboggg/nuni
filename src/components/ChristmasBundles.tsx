import { useState } from "react";
import * as Dialog from "@radix-ui/react-dialog";
import { ChevronLeft, ChevronRight, Gift, MapPin, MessageCircle, Truck, X, ZoomIn } from "lucide-react";
import { getWhatsAppLink } from "@/data/products";
import { useChristmasOffersActive } from "@/lib/christmasPromo";

import cream25 from "@/assets/bundles/cream-25ml.jpg";
import cream25Thumb from "@/assets/bundles/cream-25ml-thumb.jpg";
import cream50 from "@/assets/bundles/cream-50ml.jpg";
import cream50Thumb from "@/assets/bundles/cream-50ml-thumb.jpg";
import cream100 from "@/assets/bundles/cream-100ml.jpg";
import cream100Thumb from "@/assets/bundles/cream-100ml-thumb.jpg";
import faraway from "@/assets/bundles/faraway.jpg";
import farawayThumb from "@/assets/bundles/faraway-thumb.jpg";
import soap from "@/assets/bundles/dark-soap.jpg";
import soapThumb from "@/assets/bundles/dark-soap-thumb.jpg";
import cocoa from "@/assets/bundles/cocoa-butter.jpg";
import cocoaThumb from "@/assets/bundles/cocoa-butter-thumb.jpg";
import giftsStarter1 from "@/assets/bundles/gifts-starter1.jpg";
import giftsStarter1Thumb from "@/assets/bundles/gifts-starter1-thumb.jpg";
import giftsStarter2 from "@/assets/bundles/gifts-starter2.jpg";
import giftsStarter2Thumb from "@/assets/bundles/gifts-starter2-thumb.jpg";
import giftsDeluxe from "@/assets/bundles/gifts-deluxe.jpg";
import giftsDeluxeThumb from "@/assets/bundles/gifts-deluxe-thumb.jpg";
import giftsPremium from "@/assets/bundles/gifts-premium.jpg";
import giftsPremiumThumb from "@/assets/bundles/gifts-premium-thumb.jpg";

interface Item {
  name: string;
  size: string;
  image: string;
  thumb: string;
  /** Shown under the large photo when it pictures more than one size. */
  note?: string;
}

interface Bundle {
  id: string;
  name: string;
  shortName: string;
  price: number;
  items: Item[];
  gifts: string[];
  giftImage: string;
  giftThumb: string;
}

const CREAM_25: Item = { name: "Acne Facial Cream", size: "25ml", image: cream25, thumb: cream25Thumb };
const CREAM_50: Item = { name: "Acne Facial Cream", size: "50ml", image: cream50, thumb: cream50Thumb };
const CREAM_100: Item = { name: "Acne Facial Cream", size: "100ml", image: cream100, thumb: cream100Thumb };
const FARAWAY_SMALL: Item = {
  name: "Faraway Body Butter", size: "Small, 150ml", image: faraway, thumb: farawayThumb,
  note: "Photo shows the 250ml jar",
};
const FARAWAY_BIG: Item = { name: "Faraway Body Butter", size: "Big, 250ml", image: faraway, thumb: farawayThumb };
const SOAP_NOTE = "Photo shows both sizes: 750g (left) and 500g (right)";
const SOAP_SMALL: Item = { name: "Acne Dark Soap", size: "Small, 500g", image: soap, thumb: soapThumb, note: SOAP_NOTE };
const SOAP_BIG: Item = { name: "Acne Dark Soap", size: "Big, 750g", image: soap, thumb: soapThumb, note: SOAP_NOTE };
const COCOA_NOTE = "Photo shows both sizes: 300ml (left) and 180ml (right)";
const COCOA_SMALL: Item = { name: "Cocoa Butter", size: "Small, 180ml", image: cocoa, thumb: cocoaThumb, note: COCOA_NOTE };
const COCOA_BIG: Item = { name: "Cocoa Butter", size: "Big, 300ml", image: cocoa, thumb: cocoaThumb, note: COCOA_NOTE };

const bundles: Bundle[] = [
  {
    id: "starter-1", name: "Starter Pack 1", shortName: "Starter 1", price: 135,
    items: [CREAM_25, FARAWAY_SMALL],
    gifts: ["3 facial sheets"],
    giftImage: giftsStarter1, giftThumb: giftsStarter1Thumb,
  },
  {
    id: "starter-2", name: "Starter Pack 2", shortName: "Starter 2", price: 175,
    items: [CREAM_25, SOAP_SMALL],
    gifts: ["4 facial sheets"],
    giftImage: giftsStarter2, giftThumb: giftsStarter2Thumb,
  },
  {
    id: "deluxe", name: "Deluxe Pack", shortName: "Deluxe", price: 490,
    items: [CREAM_50, FARAWAY_BIG, COCOA_SMALL, SOAP_SMALL],
    gifts: ["Acne Facial Cream (25ml)", "5 facial sheets", "1 lip oil", "1 satin scrunchie"],
    giftImage: giftsDeluxe, giftThumb: giftsDeluxeThumb,
  },
  {
    id: "premium", name: "Premium Pack", shortName: "Premium", price: 790,
    items: [CREAM_100, CREAM_25, FARAWAY_BIG, COCOA_BIG, SOAP_BIG],
    gifts: ["Acne Facial Cream (25ml)", "8 facial sheets", "1 lip oil", "2 satin scrunchies", "1 mini skincare pouch"],
    giftImage: giftsPremium, giftThumb: giftsPremiumThumb,
  },
];

const kumasiPrices = [
  { name: "Face Cream", prices: ["25ml GH₵70", "50ml GH₵120", "100ml GH₵240"] },
  { name: "Cocoa Butter", prices: ["Small GH₵70", "Big GH₵125"] },
  { name: "Dark Soap", prices: ["Big GH₵145"] },
];

const KUMASI_MESSAGE =
  "Hello! I'd like to order from the Kumasi Mega Promo and pick up in Kumasi. Where is the pickup point?";

const orderMessage = (b: Bundle) =>
  `Hello! I would like to order a Christmas Bundle:\n\n${b.name} - GH₵${b.price}\n\nPlease confirm availability and delivery.`;

interface Photo {
  src: string;
  title: string;
  note?: string;
  /** Gift pictures come from a small flyer, so they blur if shown too large. */
  small?: boolean;
}

const photosFor = (b: Bundle): Photo[] => [
  ...b.items.map((i) => ({ src: i.image, title: `${i.name} (${i.size})`, note: i.note })),
  { src: b.giftImage, title: "Free gifts", note: b.gifts.join(" · "), small: true },
];

const ChristmasBundles = () => {
  const active = useChristmasOffersActive();
  const [selected, setSelected] = useState(bundles[0].id);
  const [viewer, setViewer] = useState<{ bundle: Bundle; index: number } | null>(null);

  if (!active) return null;

  const photos = viewer ? photosFor(viewer.bundle) : [];
  const photo = viewer ? photos[viewer.index] : null;
  const step = (by: number) =>
    setViewer((v) => {
      if (!v) return v;
      const count = photosFor(v.bundle).length;
      return { ...v, index: (v.index + by + count) % count };
    });

  return (
    <section id="christmas-bundles" className="py-12 lg:py-20 bg-background">
      <div className="container-custom">
        <div className="text-center mb-6 lg:mb-10">
          <span className="inline-flex items-center gap-2 text-xs font-medium tracking-widest text-red-700 dark:text-red-400 uppercase mb-3">
            <Gift size={14} /> Until 31 December
          </span>
          <h2 className="font-serif font-bold text-3xl lg:text-4xl text-foreground leading-tight mb-3">
            Christmas Bundles
          </h2>
          <p className="text-muted-foreground text-sm sm:text-base">Every pack comes with free gifts.</p>
          <p className="inline-flex items-center gap-2 mt-3 text-sm font-medium text-forest dark:text-lime">
            <Truck size={16} className="shrink-0" /> Free delivery across Ghana from GH₵1,000
          </p>
        </div>

        {/* Phones: pick a pack, see one card. Larger screens show all four. */}
        <div className="grid grid-cols-4 gap-1.5 mb-4 md:hidden" role="group" aria-label="Choose a pack">
          {bundles.map((b) => (
            <button
              key={b.id}
              type="button"
              aria-pressed={selected === b.id}
              onClick={() => setSelected(b.id)}
              className={`rounded-xl border px-1 py-2 text-center transition-colors ${
                selected === b.id
                  ? "bg-red-700 border-red-700 text-white"
                  : "bg-card border-border text-foreground"
              }`}
            >
              <span className="block text-xs font-medium">{b.shortName}</span>
              <span className="block text-sm font-bold">₵{b.price}</span>
            </button>
          ))}
        </div>

        <div className="grid md:grid-cols-2 gap-6 max-w-5xl mx-auto">
          {bundles.map((b) => (
            <article
              key={b.id}
              data-bundle={b.id}
              className={`${selected === b.id ? "flex" : "hidden"} md:flex flex-col rounded-2xl overflow-hidden border border-border bg-card shadow-soft`}
            >
              <header className="flex items-center justify-between gap-3 bg-red-700 text-white px-5 py-4">
                <h3 className="font-serif font-bold text-xl">{b.name}</h3>
                <span className="font-bold text-2xl whitespace-nowrap">GH₵{b.price}</span>
              </header>

              <div className="flex flex-col flex-1 p-4 sm:p-5">
                <ul className="space-y-1">
                  {b.items.map((item, i) => (
                    <li key={`${item.name}-${item.size}`}>
                      <button
                        type="button"
                        onClick={() => setViewer({ bundle: b, index: i })}
                        className="group w-full flex items-center gap-3 rounded-xl p-1.5 text-left hover:bg-muted/60 transition-colors"
                        aria-label={`See ${item.name} ${item.size} larger`}
                      >
                        <img
                          src={item.thumb}
                          alt=""
                          width={64}
                          height={64}
                          className="w-16 h-16 rounded-lg object-cover shrink-0"
                        />
                        <span className="flex-1 min-w-0">
                          <span className="block font-medium text-foreground leading-snug">{item.name}</span>
                          <span className="block text-sm text-muted-foreground">{item.size}</span>
                        </span>
                        <ZoomIn size={18} className="text-muted-foreground shrink-0" />
                      </button>
                    </li>
                  ))}
                </ul>

                <div className="mt-auto pt-4">
                  <button
                    type="button"
                    onClick={() => setViewer({ bundle: b, index: b.items.length })}
                    className="w-full flex items-center gap-4 rounded-xl bg-forest text-white p-3 text-left hover:bg-forest-dark transition-colors"
                    aria-label={`See the ${b.name} free gifts larger`}
                  >
                    <img
                      src={b.giftThumb}
                      alt=""
                      width={96}
                      height={96}
                      className="w-24 h-24 rounded-lg object-contain bg-white shrink-0"
                    />
                    <span className="flex-1 min-w-0">
                      <span className="flex items-center gap-1.5 font-semibold mb-1">
                        <Gift size={16} /> Free gifts
                      </span>
                      {b.gifts.map((g) => (
                        <span key={g} className="block text-sm text-white/90 leading-snug">{g}</span>
                      ))}
                    </span>
                    <ZoomIn size={18} className="text-white/80 shrink-0" />
                  </button>

                  <a
                    href={getWhatsAppLink(orderMessage(b))}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="mt-4 flex items-center justify-center gap-2 w-full rounded-full bg-red-700 text-white font-semibold py-3.5 hover:bg-red-800 transition-colors"
                  >
                    <MessageCircle size={18} /> Order {b.name}
                  </a>
                </div>
              </div>
            </article>
          ))}
        </div>

        {/* Kumasi promo */}
        <div className="max-w-5xl mx-auto mt-8 rounded-2xl bg-red-700 text-white p-5 sm:p-7">
          <div className="flex flex-col lg:flex-row lg:items-center gap-5 lg:gap-8">
            <div className="lg:w-56 shrink-0">
              <h3 className="font-serif font-bold text-2xl leading-tight">Kumasi Mega Promo</h3>
              <p className="flex items-center gap-1.5 mt-2 text-sm font-medium text-amber-200">
                <MapPin size={16} className="shrink-0" /> Pickup in Kumasi only
              </p>
              <p className="text-sm text-white/85 mt-1">18 to 31 December</p>
            </div>
            <dl className="flex-1 grid sm:grid-cols-3 gap-3 sm:gap-5">
              {kumasiPrices.map((p) => (
                <div key={p.name} className="flex sm:block justify-between gap-4 border-t border-white/25 pt-3 sm:border-0 sm:pt-0">
                  <dt className="font-semibold sm:mb-1">{p.name}</dt>
                  <dd className="text-right sm:text-left">
                    {p.prices.map((price) => (
                      <span key={price} className="block text-sm text-white/95">{price}</span>
                    ))}
                  </dd>
                </div>
              ))}
            </dl>
            <a
              href={getWhatsAppLink(KUMASI_MESSAGE)}
              target="_blank"
              rel="noopener noreferrer"
              className="flex items-center justify-center gap-2 rounded-full bg-white text-red-700 font-semibold px-6 py-3.5 hover:bg-red-50 transition-colors shrink-0"
            >
              <MessageCircle size={18} /> Order for pickup
            </a>
          </div>
        </div>
      </div>

      {/* Large photo viewer */}
      <Dialog.Root open={!!viewer} onOpenChange={(open) => !open && setViewer(null)}>
        <Dialog.Portal>
          <Dialog.Overlay className="fixed inset-0 z-[100] bg-black/95" />
          <Dialog.Content
            aria-describedby={undefined}
            className="fixed inset-0 z-[101] flex flex-col items-center justify-center p-4 outline-none"
            onClick={(e) => e.target === e.currentTarget && setViewer(null)}
            onKeyDown={(e) => {
              if (e.key === "ArrowRight") step(1);
              if (e.key === "ArrowLeft") step(-1);
            }}
          >
            {viewer && photo && (
              <>
                <Dialog.Close
                  className="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 text-white flex items-center justify-center hover:bg-white/25"
                  aria-label="Close"
                >
                  <X size={22} />
                </Dialog.Close>
                <img
                  src={photo.src}
                  alt={photo.title}
                  className={`w-full max-h-[68vh] object-contain rounded-2xl bg-white ${
                    photo.small ? "max-w-sm" : "max-w-[min(90vw,68vh)]"
                  }`}
                />
                <div className="flex items-center justify-between gap-4 w-full max-w-md mt-5 text-white">
                  <button
                    type="button"
                    onClick={() => step(-1)}
                    className="w-11 h-11 rounded-full bg-white/15 flex items-center justify-center hover:bg-white/25 shrink-0"
                    aria-label="Previous photo"
                  >
                    <ChevronLeft size={22} />
                  </button>
                  <div className="text-center">
                    <Dialog.Title className="font-semibold">{photo.title}</Dialog.Title>
                    {photo.note && <p className="text-sm text-white/75 mt-1">{photo.note}</p>}
                    <p className="text-xs text-white/60 mt-1">
                      {viewer.bundle.name} · {viewer.index + 1} of {photos.length}
                    </p>
                  </div>
                  <button
                    type="button"
                    onClick={() => step(1)}
                    className="w-11 h-11 rounded-full bg-white/15 flex items-center justify-center hover:bg-white/25 shrink-0"
                    aria-label="Next photo"
                  >
                    <ChevronRight size={22} />
                  </button>
                </div>
              </>
            )}
          </Dialog.Content>
        </Dialog.Portal>
      </Dialog.Root>
    </section>
  );
};

export default ChristmasBundles;
