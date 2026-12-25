import { Toaster } from "@/components/ui/toaster";
import { Toaster as Sonner } from "@/components/ui/sonner";
import { TooltipProvider } from "@/components/ui/tooltip";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { BrowserRouter, Routes, Route, useLocation } from "react-router-dom";
import { AnimatePresence } from "framer-motion";
import { ThemeProvider } from "@/components/ThemeProvider";
import { LanguageProvider } from "@/components/LanguageProvider";
import Index from "./pages/Index";
import Gallery from "./pages/Gallery";
import ContactPage from "./pages/ContactPage";
import NotFound from "./pages/NotFound";
import ProductDetailPage from "./pages/ProductDetailPage";
import PartnersPage from "./pages/PartnersPage";
import WhyNuniPage from "./pages/WhyNuniPage";
import ProductsPage from "./pages/ProductsPage";
import TestimonialsPage from "./pages/TestimonialsPage";
import PrivacyPolicyPage from "./pages/PrivacyPolicyPage";
import TermsOfServicePage from "./pages/TermsOfServicePage";
import CommunityImpactPage from "./pages/CommunityImpactPage";
import CareersPage from "./pages/CareersPage";
import ScrollToTop from "@/components/ScrollToTop";
import PromoBar from "@/components/PromoBar";
import NewPackagingToast from "@/components/NewPackagingToast";

// Export Section
import ExportHome from "./pages/export/ExportHome";
import ExportProducts from "./pages/export/ExportProducts";
import ExportSheaButter from "./pages/export/ExportSheaButter";
import ExportCocoa from "./pages/export/ExportCocoa";
import ExportBlackSoap from "./pages/export/ExportBlackSoap";
import ExportProcess from "./pages/export/ExportProcess";
import ExportContact from "./pages/export/ExportContact";

// Home Decor Section
import HomeDecorHome from "./pages/homedecor/HomeDecorHome";

// Admin panel
import AdminLogin from "./pages/admin/AdminLogin";
import AdminDashboard from "./pages/admin/AdminDashboard";
import RequireAdminAuth from "./pages/admin/RequireAdminAuth";

const queryClient = new QueryClient();

const AnimatedRoutes = () => {
  const location = useLocation();
  const isAdminRoute = location.pathname.startsWith("/admin");

  if (isAdminRoute) {
    return (
      <Routes location={location} key={location.pathname}>
        <Route path="/admin/login" element={<AdminLogin />} />
        <Route
          path="/admin"
          element={
            <RequireAdminAuth>
              <AdminDashboard />
            </RequireAdminAuth>
          }
        />
      </Routes>
    );
  }

  return (
    <>
      <PromoBar />
      {/* <NewPackagingToast /> */}
      <ScrollToTop />
      <AnimatePresence mode="wait">
        <Routes location={location} key={location.pathname}>
          <Route path="/" element={<Index />} />
          <Route path="/gallery" element={<Gallery />} />
          <Route path="/contact" element={<ContactPage />} />
          <Route path="/partners" element={<PartnersPage />} />
          <Route path="/about-us" element={<WhyNuniPage />} />
          <Route path="/products" element={<ProductsPage />} />
          <Route path="/products/:slug" element={<ProductDetailPage />} />
          <Route path="/testimonials" element={<TestimonialsPage />} />
          <Route path="/privacy-policy" element={<PrivacyPolicyPage />} />
          <Route path="/terms-of-service" element={<TermsOfServicePage />} />
          <Route path="/community" element={<CommunityImpactPage />} />
          <Route path="/careers" element={<CareersPage />} />

          {/* Export Section */}
          <Route path="/export" element={<ExportHome />} />
          <Route path="/export/products" element={<ExportProducts />} />
          <Route path="/export/shea-butter" element={<ExportSheaButter />} />
          <Route path="/export/cocoa" element={<ExportCocoa />} />
          <Route path="/export/black-soap" element={<ExportBlackSoap />} />
          <Route path="/export/process" element={<ExportProcess />} />
          <Route path="/export/contact" element={<ExportContact />} />

          {/* Home Decor Section Routes */}
          <Route path="/home-decor" element={<HomeDecorHome />} />

          {/* ADD ALL CUSTOM ROUTES ABOVE THE CATCH-ALL "*" ROUTE */}
          <Route path="*" element={<NotFound />} />
        </Routes>
      </AnimatePresence>
    </>
  );
};

const App = () => (
  <QueryClientProvider client={queryClient}>
    <ThemeProvider attribute="class" defaultTheme="light" enableSystem={false}>
      <LanguageProvider>
        <TooltipProvider>
          <Toaster />
          <Sonner />
          <BrowserRouter>
            <AnimatedRoutes />
          </BrowserRouter>
        </TooltipProvider>
      </LanguageProvider>
    </ThemeProvider>
  </QueryClientProvider>
);

export default App;
