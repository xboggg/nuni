import { Home, MapPin, MessageCircle, Phone } from "lucide-react";
import Navigation from "@/components/Navigation";
import Footer from "@/components/Footer";
import SEO from "@/components/SEO";
import BackToTop from "@/components/BackToTop";

const contacts = [
  { label: "054 050 1872", person: "Ask for Abok", tel: "+233540501872", wa: "233540501872" },
  { label: "055 475 3634", person: "NG Cosmetics", tel: "+233554753634", wa: "233554753634" },
];

const APPLY_MESSAGE = encodeURIComponent("Hello! I'm interested in the Warehouse Worker job at NG Cosmetics.");

const CareersPage = () => (
  <>
    <SEO
      title="We're Hiring - Warehouse Worker, Accra"
      description="NG Cosmetics is hiring a warehouse worker in Accra. Accommodation is provided. Call or WhatsApp us to apply."
      image="/og-careers.jpg"
      url="/careers"
    />
    <Navigation />
    <main className="pt-20 bg-background">
      <section className="container-custom py-12 lg:py-20">
        <div className="max-w-2xl mx-auto">
          <h1 className="text-4xl md:text-5xl font-serif font-bold text-foreground mb-8 text-center">We're hiring</h1>
          <div className="bg-card border border-border rounded-3xl p-6 sm:p-10 shadow-soft">
            <h2 className="text-2xl sm:text-3xl font-serif font-bold text-foreground mb-2">Warehouse Worker</h2>
            <p className="flex items-center gap-1.5 text-foreground font-medium mb-4">
              <MapPin size={18} className="text-primary shrink-0" /> Accra
            </p>
            <p className="text-lg text-muted-foreground leading-relaxed mb-5">
              We are looking for a hardworking, honest and dedicated person to join our warehouse team.
            </p>
            <p className="flex items-center gap-3 rounded-xl bg-primary/10 text-foreground font-medium px-4 py-3 mb-8">
              <Home size={20} className="text-primary shrink-0" /> Accommodation is provided
            </p>
            <h3 className="font-semibold text-foreground mb-3">Call or WhatsApp to apply</h3>
            <ul className="space-y-3">
              {contacts.map((c) => (
                <li key={c.tel} className="rounded-2xl border border-border p-4 sm:flex items-center justify-between gap-4">
                  <div className="mb-3 sm:mb-0">
                    <p className="text-lg font-bold text-foreground">{c.label}</p>
                    <p className="text-sm text-muted-foreground">{c.person}</p>
                  </div>
                  <div className="grid grid-cols-2 gap-2">
                    <a
                      href={`tel:${c.tel}`}
                      className="flex items-center justify-center gap-2 rounded-full bg-primary text-primary-foreground font-semibold px-4 py-3 hover:opacity-90 transition-opacity"
                    >
                      <Phone size={16} className="shrink-0" /> Call
                    </a>
                    <a
                      href={`https://wa.me/${c.wa}?text=${APPLY_MESSAGE}`}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="flex items-center justify-center gap-2 rounded-full border border-primary text-primary font-semibold px-4 py-3 hover:bg-primary/10 transition-colors"
                    >
                      <MessageCircle size={16} className="shrink-0" /> WhatsApp
                    </a>
                  </div>
                </li>
              ))}
            </ul>
          </div>
        </div>
      </section>
    </main>
    <Footer />
    <BackToTop />
  </>
);

export default CareersPage;
